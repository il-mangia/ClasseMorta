"""
ClasseMorta - Flask Alternative Backend Implementation.
"""
from calendar import monthrange
from collections import defaultdict
from datetime import date, timedelta
from secrets import token_urlsafe
from urllib.parse import urlsplit
from typing import Any, Dict, List, Optional
from flask import Flask, g, render_template, request, redirect, url_for, jsonify, make_response
from werkzeug.middleware.proxy_fix import ProxyFix
from app.core.config import settings
from app.core.database import init_db, SyncSessionLocal, get_or_create_user, get_todos, create_todo, update_todo, delete_todo, validated_todo, User
from app.core.classeviva_client import ClasseVivaClient
from app.core.session_security import LoginThrottle, Sessions
from app.core.exceptions import AuthenticationError, SessionExpiredError

app = Flask(__name__, template_folder="templates", static_folder="static")
app.config.update(
    TEMPLATES_AUTO_RELOAD=settings.DEBUG,
    MAX_CONTENT_LENGTH=64 * 1024,
    TRUSTED_HOSTS=[urlsplit(settings.PUBLIC_ORIGIN).hostname]
    if settings.PUBLIC_ORIGIN else ["localhost", "127.0.0.1", "::1"],
)
if settings.TRUST_PROXY:
    app.wsgi_app = ProxyFix(app.wsgi_app, x_proto=1, x_for=1)

sessions = Sessions()
login_throttle = LoginThrottle()
SESSION_COOKIE = "cm_session"

with app.app_context():
    init_db()


def get_current_username():
    return g.current_session.username if g.current_session else None


def get_client():
    return g.current_session.client


@app.context_processor
def template_security():
    return {"script_nonce": g.script_nonce}


@app.before_request
def check_session():
    g.script_nonce = token_urlsafe(18)
    g.current_session = None
    if request.method not in {"GET", "HEAD", "OPTIONS"}:
        expected_origin = settings.PUBLIC_ORIGIN or request.host_url.rstrip("/")
        origin = request.headers.get("Origin")
        same_origin_navigation = (
            origin in (None, "null")
            and request.headers.get("Sec-Fetch-Site") == "same-origin"
            and request.headers.get("Sec-Fetch-Mode") == "navigate"
        )
        if origin != expected_origin and not same_origin_navigation:
            return jsonify({"detail": "Origine della richiesta non valida"}), 403

    if request.endpoint in {"static", "login_page", "api_login", "health_check", "ping", None}:
        return

    token = request.cookies.get(SESSION_COOKIE)
    entry = sessions.get(token)
    if entry:
        entry.lock.acquire()
        g.session_lock = entry.lock
        if sessions.get(token) is entry and entry.client.is_logged_in():
            g.current_session = entry
            return
        sessions.revoke(token)

    if request.path.startswith("/api/"):
        return jsonify({"detail": "Non autenticato o sessione scaduta"}), 401
    if request.endpoint != "root":
        return redirect(url_for("login_page"))


@app.teardown_request
def release_session(_error):
    lock = g.pop("session_lock", None)
    if lock is not None:
        lock.release()


@app.after_request
def security_headers(response):
    response.headers["X-Content-Type-Options"] = "nosniff"
    response.headers["Referrer-Policy"] = "no-referrer"
    response.headers["X-Frame-Options"] = "DENY"
    if request.is_secure:
        response.headers["Strict-Transport-Security"] = "max-age=31536000"
    if request.endpoint != "static":
        response.headers["Cache-Control"] = "no-store"
    nonce = g.get("script_nonce")
    if response.mimetype == "text/html" and nonce:
        response.headers["Content-Security-Policy"] = (
            "default-src 'self'; base-uri 'none'; frame-ancestors 'none'; "
            "form-action 'self'; object-src 'none'; img-src 'self' data:; "
            "style-src 'self' 'unsafe-inline'; "
            f"script-src 'self' 'nonce-{nonce}' 'unsafe-eval'"
        )
    return response


@app.get("/ping")
def ping():
    return "pong"


@app.route("/")
def root():
    username = get_current_username()
    if username:
        return redirect(url_for("dashboard_page"))
    return redirect(url_for("login_page"))


@app.route("/login", methods=["GET"])
def login_page():
    return render_template("login.html")


@app.route("/dashboard", methods=["GET"])
def dashboard_page():
    username = get_current_username()
    if not username:
        return redirect(url_for("login_page"))
    return render_template("dashboard.html", username=username)


@app.route("/voti", methods=["GET"])
def voti_page():
    username = get_current_username()
    if not username:
        return redirect(url_for("login_page"))
    return render_template("voti.html", username=username)


@app.route("/api/auth/login", methods=["POST"])
def api_login():
    data = request.form or request.get_json(silent=True) or {}
    username = data.get("username") if hasattr(data, "get") else None
    password = data.get("password") if hasattr(data, "get") else None

    if not isinstance(username, str) or not isinstance(password, str):
        return jsonify({"detail": "Username e password richiesti"}), 400
    username = username.strip()
    if not username or len(username) > 100 or not password or len(password) > 1024:
        return jsonify({"detail": "Username o password non validi"}), 400
    if not login_throttle.allow(request.remote_addr or "", username):
        response = jsonify({"detail": "Troppi tentativi. Riprova tra qualche minuto."})
        response.headers["Retry-After"] = "300"
        return response, 429

    client = ClasseVivaClient()
    try:
        client.login(username, password)
        with SyncSessionLocal() as db:
            get_or_create_user(db, username)
    except AuthenticationError:
        client.logout()
        return jsonify({"detail": "Accesso a ClasseViva non riuscito"}), 401
    except Exception:
        client.logout()
        return internal_error()

    previous = sessions.revoke(request.cookies.get(SESSION_COOKIE))
    if previous:
        with previous.lock:
            previous.client.logout()
    remember = data.get("remember") in (True, "true", "on", "1")
    lifetime = 7 * 86400 if remember else 8 * 3600
    token = sessions.create(username, client, lifetime)
    if token is None:
        client.logout()
        return jsonify({"detail": "Troppe sessioni attive. Riprova più tardi."}), 503

    login_throttle.clear_account(username)
    if request.headers.get("Sec-Fetch-Mode") == "navigate":
        resp = redirect(url_for("dashboard_page"), code=303)
    else:
        resp = make_response(jsonify({"success": True, "redirect": "/dashboard"}))
    resp.set_cookie(
        SESSION_COOKIE, token, max_age=lifetime if remember else None,
        httponly=True, secure=settings.SESSION_COOKIE_SECURE, samesite="Lax",
    )
    resp.delete_cookie("cv_username")
    return resp


@app.route("/api/auth/logout", methods=["POST"])
def api_logout():
    entry = sessions.revoke(request.cookies.get(SESSION_COOKIE))
    if entry:
        entry.client.logout()
    resp = make_response(jsonify({"success": True}))
    resp.delete_cookie(
        SESSION_COOKIE, httponly=True, secure=settings.SESSION_COOKIE_SECURE, samesite="Lax"
    )
    resp.delete_cookie("cv_username")
    return resp


def internal_error():
    app.logger.warning("Richiesta non riuscita: %s", request.endpoint)
    return jsonify({"detail": "Impossibile completare la richiesta"}), 500


@app.route("/api/todos", methods=["GET"])
def api_get_todos():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401

    completed_str = request.args.get("completed")
    completed = None
    if completed_str is not None:
        completed = completed_str.lower() == "true"

    db = SyncSessionLocal()
    try:
        user = db.query(User).filter(User.username == username).first()
        if not user:
            return jsonify([])
        todos = get_todos(db, user.id, completed)
        return jsonify([
            {
                "id": t.id,
                "title": t.title,
                "description": t.description,
                "completed": t.completed,
                "priority": t.priority,
                "due_date": t.due_date.isoformat() if t.due_date else None,
                "source": t.source,
                "source_id": t.source_id,
                "created_at": t.created_at.isoformat(),
                "completed_at": t.completed_at.isoformat() if t.completed_at else None,
            }
            for t in todos
        ])
    finally:
        db.close()


@app.route("/api/todos", methods=["POST"])
def api_create_todo():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401

    data = validated_todo(request.get_json(silent=True), creating=True)
    if data is None:
        return jsonify({"detail": "Dati To-Do non validi"}), 400

    db = SyncSessionLocal()
    try:
        user = db.query(User).filter(User.username == username).first()
        if not user:
            user = get_or_create_user(db, username)

        todo = create_todo(
            db,
            user_id=user.id,
            **data,
        )
        return jsonify({
            "id": todo.id,
            "title": todo.title,
            "description": todo.description,
            "completed": todo.completed,
            "priority": todo.priority,
            "due_date": todo.due_date.isoformat() if todo.due_date else None,
            "source": todo.source,
            "source_id": todo.source_id,
            "created_at": todo.created_at.isoformat(),
        })
    finally:
        db.close()


@app.route("/api/todos/<int:todo_id>", methods=["PATCH"])
def api_update_todo(todo_id):
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401

    data = validated_todo(request.get_json(silent=True))
    if data is None:
        return jsonify({"detail": "Dati To-Do non validi"}), 400
    db = SyncSessionLocal()
    try:
        user = db.query(User).filter(User.username == username).first()
        if not user:
            return jsonify({"detail": "Utente non trovato"}), 404

        todo = update_todo(db, todo_id, user.id, **data)
        if not todo:
            return jsonify({"detail": "To-Do non trovato"}), 404

        return jsonify({
            "id": todo.id,
            "title": todo.title,
            "description": todo.description,
            "completed": todo.completed,
            "priority": todo.priority,
            "due_date": todo.due_date.isoformat() if todo.due_date else None,
            "source": todo.source,
            "source_id": todo.source_id,
            "created_at": todo.created_at.isoformat(),
            "completed_at": todo.completed_at.isoformat() if todo.completed_at else None,
        })
    finally:
        db.close()


@app.route("/api/todos/<int:todo_id>", methods=["DELETE"])
def api_delete_todo(todo_id):
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401

    db = SyncSessionLocal()
    try:
        user = db.query(User).filter(User.username == username).first()
        if not user:
            return jsonify({"detail": "Utente non trovato"}), 404

        success = delete_todo(db, todo_id, user.id)
        if not success:
            return jsonify({"detail": "To-Do non trovato"}), 404

        return jsonify({"success": True})
    finally:
        db.close()


@app.route("/api/classeviva/profile", methods=["GET"])
def api_cv_profile():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        return jsonify(get_client().get_profile())
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception:
        return internal_error()


@app.route("/api/classeviva/grades", methods=["GET"])
def api_cv_grades():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        # Parametro opzionale anno (formato YY, es. '26')
        anno = request.args.get("anno")
        if anno is not None and (len(anno) != 2 or not anno.isascii() or not anno.isdigit()):
            return jsonify({"detail": "Anno scolastico non valido"}), 400
        result = get_client().get_grades(anno)
        return jsonify(result)
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception:
        return internal_error()


@app.route("/api/classeviva/homework", methods=["GET"])
def api_cv_homework():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        return jsonify(get_client().get_homework())
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception:
        return internal_error()


@app.route("/api/classeviva/agenda", methods=["GET"])
def api_cv_agenda():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        return jsonify(get_client().get_agenda())
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception:
        return internal_error()


def _absence_kind(absence: Dict[str, Any]) -> str:
    """Classifica un evento assenza: 'R' ritardo, 'U' uscita, 'A' assenza, '?' ignoto."""
    t = str(absence.get("type") or "").upper().strip()
    if t in ("R", "U", "A"):
        return t
    d = str(absence.get("description") or "").lower()
    if "ritardo" in d:
        return "R"
    if "uscita" in d:
        return "U"
    if "assenza" in d:
        return "A"
    return t or "?"


def _attendance_for_day(day_absences: List[Dict[str, Any]], is_past_weekday: bool) -> Optional[str]:
    """
    Stato presenza per un giorno:
    'R' ritardo, 'U' uscita, 'P' presente, None indefinito (nessun badge).
    """
    if day_absences:
        kinds = {_absence_kind(a) for a in day_absences}
        if "R" in kinds:
            return "R"
        if "U" in kinds:
            return "U"
        # Assenza completa o tipo sconosciuto -> assenza
        return "A"
    # Nessun evento: presente solo se giorno feriale passato
    return "P" if is_past_weekday else None


def _build_calendar_days(
    year: int,
    month: int,
    agenda: List[Dict[str, Any]],
    homework: List[Dict[str, Any]],
    absences: List[Dict[str, Any]],
    today: Optional[date] = None,
) -> List[Dict[str, Any]]:
    """Costruisce la lista dei giorni del mese con eventi, compiti e stato presenza."""
    if today is None:
        today = date.today()

    first_day = date(year, month, 1)
    if month == 12:
        last_day = date(year, 12, 31)
    else:
        last_day = date(year, month + 1, 1) - timedelta(days=1)

    events_by_day: Dict[str, List[Dict[str, Any]]] = defaultdict(list)
    for e in agenda or []:
        d = e.get("date")
        if d:
            events_by_day[d].append(e)

    homework_by_day: Dict[str, List[Dict[str, Any]]] = defaultdict(list)
    for h in homework or []:
        d = h.get("due_date") or h.get("date")
        if d:
            homework_by_day[d].append(h)

    absences_by_day: Dict[str, List[Dict[str, Any]]] = defaultdict(list)
    for a in absences or []:
        d = a.get("date")
        if d:
            absences_by_day[d].append(a)

    days: List[Dict[str, Any]] = []
    current = first_day
    while current <= last_day:
        ds = current.isoformat()
        wd = current.weekday()  # 0=Lun .. 6=Dom
        is_past_weekday = wd < 5 and current < today
        days.append({
            "date": ds,
            "day": current.day,
            "weekday": wd,
            "is_today": current == today,
            "attendance": _attendance_for_day(absences_by_day.get(ds, []), is_past_weekday),
            "events": events_by_day.get(ds, []),
            "homework": homework_by_day.get(ds, []),
        })
        current += timedelta(days=1)
    return days


@app.route("/api/classeviva/calendar", methods=["GET"])
def api_cv_calendar():
    """Calendario mensile aggregato: eventi agenda + compiti + stato presenza."""
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401

    # Mese richiesto (YYYY-MM), default: mese corrente
    today = date.today()
    year, month = today.year, today.month
    month_str = request.args.get("month")
    if month_str:
        try:
            y_str, m_str = month_str.split("-")
            y, m = int(y_str), int(m_str)
            if 1 <= m <= 12 and 2000 <= y <= 2100:
                year, month = y, m
        except (ValueError, AttributeError):
            pass

    first_day = date(year, month, 1)
    if month == 12:
        last_day = date(year, 12, 31)
    else:
        last_day = date(year, month + 1, 1) - timedelta(days=1)
    inizio, fine = first_day.isoformat(), last_day.isoformat()

    # Ogni chiamata è indipendente: mesi fuori anno scolastico -> lista vuota
    def _safe(fn):
        try:
            return fn()
        except AuthenticationError:
            # Sessione ClasseViva assente/scaduta: propagata come 401
            raise
        except Exception:
            return []

    try:
        agenda = _safe(lambda: get_client().get_agenda_range(inizio, fine))
        absences = _safe(lambda: get_client().get_absences_range(inizio, fine))
        homework_all = _safe(lambda: get_client().get_homework())
    except AuthenticationError:
        return jsonify({"detail": "Sessione scaduta"}), 401

    # I compiti non hanno filtro data lato server: filtriamo per mese
    homework = [
        h for h in homework_all
        if h.get("due_date") and inizio <= h["due_date"] <= fine
    ]

    days = _build_calendar_days(year, month, agenda, homework, absences, today)
    return jsonify({"month": f"{year:04d}-{month:02d}", "days": days})


def valid_notice_code(value):
    return isinstance(value, str) and 1 <= len(value) <= 12 and value.isascii() and value.isalnum()


@app.route("/api/classeviva/noticeboard/read", methods=["POST"])
def api_cv_noticeboard_read():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        data = request.get_json(silent=True)
        if not isinstance(data, dict):
            return jsonify({"detail": "Dati circolare non validi"}), 400
        notice_id = data.get("notice_id")
        if isinstance(notice_id, str) and notice_id.isascii() and notice_id.isdecimal() and len(notice_id) <= 19:
            notice_id = int(notice_id)
        evt_code = data.get("evt_code", "CF")
        if type(notice_id) is not int or notice_id <= 0 or not valid_notice_code(evt_code):
            return jsonify({"detail": "Dati circolare non validi"}), 400
        result = get_client().bacheca_leggi(evt_code, notice_id)
        return jsonify(result)
    except Exception:
        return internal_error()


@app.route("/api/classeviva/noticeboard/<int:notice_id>/download", methods=["GET"])
def api_cv_noticeboard_download(notice_id):
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        evt_code = request.args.get("evtCode", "CF")
        if notice_id <= 0 or not valid_notice_code(evt_code):
            return jsonify({"detail": "Dati circolare non validi"}), 400
        content, filename = get_client().get_noticeboard_attachment(notice_id, evt_code=evt_code)
        if not isinstance(content, bytes):
            return jsonify({"detail": "Allegato non disponibile"}), 404
        response = make_response(content)
        response.headers.set('Content-Type', 'application/octet-stream')
        response.headers.set('Content-Disposition', f'attachment; filename="{filename}"')
        return response
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception:
        return internal_error()


@app.route("/api/classeviva/noticeboard", methods=["GET"])
def api_cv_noticeboard():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        return jsonify(get_client().get_noticeboard())
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception:
        return internal_error()


@app.route("/health", methods=["GET"])
def health_check():
    return jsonify({"status": "ok", "app": settings.APP_NAME, "version": settings.APP_VERSION, "backend": "flask"})

# View routes for navigation pages
@app.route("/agenda")
def agenda_page():
    username = get_current_username()
    if not username:
        return redirect(url_for("login_page"))
    return render_template("agenda.html", username=username)

@app.route("/valutazioni")
def valutazioni_page():
    username = get_current_username()
    if not username:
        return redirect(url_for("login_page"))
    return render_template("valutazioni.html", username=username)

LESSON_SECTIONS = {
    "lezioni": ("Lezioni", "fa-book-open", "Argomenti svolti"),
    "note": ("Note", "fa-clipboard", "Annotazioni e disciplinari"),
    "assenze": ("Assenze", "fa-calendar-xmark", "Ritardi, uscite e giustifiche"),
}
SCHOOL_MONTH_NAMES = (
    "Gennaio", "Febbraio", "Marzo", "Aprile", "Maggio", "Giugno",
    "Luglio", "Agosto", "Settembre", "Ottobre", "Novembre", "Dicembre",
)
ABSENCE_TYPES = {"A": "Assenza", "R": "Ritardo", "U": "Uscita anticipata"}


def lesson_months(today):
    start_year = today.year if today.month >= 9 else today.year - 1
    months = {}
    for year, month in [(start_year, m) for m in range(9, 13)] + [(start_year + 1, m) for m in range(1, 7)]:
        first_day = date(year, month, 1)
        if first_day <= today:
            last_day = date(year, month, monthrange(year, month)[1])
            months[first_day.isoformat()[:7]] = (first_day, min(last_day, today), f"{SCHOOL_MONTH_NAMES[month - 1]} {year}")
    return months


def school_record_date(value):
    try:
        return date.fromisoformat(value).strftime("%d/%m/%Y")
    except (TypeError, ValueError):
        return "Data non disponibile"


@app.route("/lezioni")
def lezioni_page():
    section = request.args.get("sezione", "lezioni")
    if section not in LESSON_SECTIONS:
        return redirect(url_for("lezioni_page"))

    today = date.today()
    months = lesson_months(today) if section == "lezioni" else {}
    month = request.args.get("mese")
    if months and month not in months:
        month = next(reversed(months))
    filters = {
        "note": {"annotation": "Annotazioni", "disciplinary": "Note disciplinari e richiami"},
        "assenze": {"unjustified": "Da giustificare", "pending": "In attesa", "justified": "Giustificate"},
    }.get(section, {})
    selected_filter = request.args.get("filtro")
    if selected_filter not in filters:
        selected_filter = None

    error = False
    rows = []
    try:
        client = get_client()
        if section == "lezioni":
            start, end, _ = months[month]
            rows = client.get_lessons(start.isoformat(), end.isoformat())
            rows.sort(key=lambda row: row["hour"] if type(row["hour"]) is int else 99)
        elif section == "note":
            rows = client.get_notes()
            if selected_filter:
                rows = [row for row in rows if row["kind"] == selected_filter]
        else:
            rows = client.get_absences()
            if selected_filter:
                rows = [row for row in rows if row["status"] == selected_filter]
        rows.sort(key=lambda row: row["date"] or "", reverse=True)
    except AuthenticationError:
        return redirect(url_for("login_page"))
    except Exception:
        app.logger.warning("Errore di caricamento nella sezione lezioni: %s", section)
        error = True
        rows = []

    libretto_url = "https://web.spaggiari.eu/"
    libretto_direct = False
    if section == "assenze":
        try:
            libretto = urlsplit(settings.LIBRETTO_WEB_URL)
            if libretto.scheme == "https" and libretto.netloc == "web.spaggiari.eu":
                libretto_url = settings.LIBRETTO_WEB_URL
                libretto_direct = libretto.path not in ("", "/")
        except ValueError:
            pass
    page_size = 12
    page_count = max(1, (len(rows) + page_size - 1) // page_size)
    page = min(page_count, max(1, request.args.get("pagina", 1, type=int)))
    offset = (page - 1) * page_size
    return render_template(
        "lezioni.html", username=get_current_username(), sections=LESSON_SECTIONS,
        section=section, rows=rows[offset:offset + page_size], total=len(rows), error=error,
        months=months, month=month, filters=filters, selected_filter=selected_filter,
        page=page, page_count=page_count, format_record_date=school_record_date,
        absence_types=ABSENCE_TYPES, libretto_url=libretto_url,
        libretto_direct=libretto_direct,
    )


@app.route("/scrutini")
def scrutini_page():
    username = get_current_username()
    if not username:
        return redirect(url_for("login_page"))
    return render_template("scrutini.html", username=username)

@app.route("/bacheca")
def bacheca_page():
    username = get_current_username()
    if not username:
        return redirect(url_for("login_page"))
    return render_template("bacheca.html", username=username)


if __name__ == "__main__":
    print(f"[START] {settings.APP_NAME} v{settings.APP_VERSION} con Flask su http://127.0.0.1:5000")
    app.run(host="127.0.0.1", port=5000, debug=settings.DEBUG)
