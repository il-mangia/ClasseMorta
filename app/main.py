"""
ClasseMorta - Flask Alternative Backend Implementation.
"""
import os
from collections import defaultdict
from datetime import date, timedelta
from typing import Any, Dict, List, Optional
from flask import Flask, render_template, request, redirect, url_for, jsonify, make_response
from app.core.config import settings
from app.core.database import init_db, SyncSessionLocal, get_or_create_user, get_todos, create_todo, update_todo, delete_todo, User
from app.core.classeviva_client import classeviva_client
from app.core.exceptions import AuthenticationError, SessionExpiredError
from functools import wraps

app = Flask(__name__, template_folder="templates", static_folder="static")
app.config['TEMPLATES_AUTO_RELOAD'] = True
app.jinja_env.cache = {}
app.config["SECRET_KEY"] = settings.SECRET_KEY


# Simple health ping
@app.route('/ping', methods=['GET'])
def ping():
    return 'pong'
@app.route('/debug_dashboard', methods=['GET'])
def debug_dashboard():
    return render_template('dashboard.html')


with app.app_context():
    init_db()


def get_current_username():
    return request.cookies.get("cv_username")


@app.before_request
def check_session():
    # Escludi file statici, ping, health e login
    if request.path.startswith('/static') or request.path in ('/login', '/ping', '/health', '/debug_dashboard') or request.method != 'GET':
        return

    username = get_current_username()
    # Se c'è un cookie ma il client ClasseViva in memoria non è loggato (es. server riavviato)
    if username and not classeviva_client.is_logged_in():
        # Se è una richiesta AJAX / API, ritorna 401
        if request.path.startswith('/api/'):
            return jsonify({"detail": "Sessione scaduta o server riavviato"}), 401

        # Altrimenti pulisci il cookie e reindirizza al login
        resp = redirect(url_for('login_page'))
        resp.set_cookie('cv_username', '', expires=0)
        return resp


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
    data = request.form or request.json or {}
    username = data.get("username")
    password = data.get("password")

    if not username or not password:
        return jsonify({"detail": "Username e password richiesti"}), 400

    try:
        success = classeviva_client.login(username, password)
        if not success:
            return jsonify({"detail": "Credenziali non valide"}), 401

        db = SyncSessionLocal()
        try:
            get_or_create_user(db, username)
        finally:
            db.close()

        resp = make_response(jsonify({"success": True, "redirect": "/dashboard"}))
        resp.set_cookie("cv_username", username, max_age=86400 * 30, samesite="Lax")
        return resp
    except AuthenticationError as e:
        return jsonify({"detail": str(e)}), 401
    except Exception as e:
        return jsonify({"detail": f"Errore server: {str(e)}"}), 500


@app.route("/api/auth/logout", methods=["POST"])
def api_logout():
    classeviva_client.logout()
    resp = make_response(jsonify({"success": True}))
    resp.set_cookie("cv_username", "", expires=0)
    return resp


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

    data = request.json or {}
    title = data.get("title", "").strip()
    if not title:
        return jsonify({"detail": "Titolo richiesto"}), 400

    db = SyncSessionLocal()
    try:
        user = db.query(User).filter(User.username == username).first()
        if not user:
            user = get_or_create_user(db, username)

        todo = create_todo(
            db,
            user_id=user.id,
            title=title,
            description=data.get("description", ""),
            priority=data.get("priority", 0),
            due_date=data.get("due_date"),
            source=data.get("source", "manual"),
            source_id=data.get("source_id"),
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

    data = request.json or {}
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
        return jsonify(classeviva_client.get_profile())
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception as e:
        return jsonify({"detail": str(e)}), 500


@app.route("/api/classeviva/grades", methods=["GET"])
def api_cv_grades():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        # Parametro opzionale anno (formato YY, es. '26')
        anno = request.args.get("anno")
        result = classeviva_client.get_grades(anno)
        return jsonify(result)
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception as e:
        return jsonify({"detail": str(e)}), 500


@app.route("/api/classeviva/homework", methods=["GET"])
def api_cv_homework():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        return jsonify(classeviva_client.get_homework())
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception as e:
        return jsonify({"detail": str(e)}), 500


@app.route("/api/classeviva/agenda", methods=["GET"])
def api_cv_agenda():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        return jsonify(classev_data := classeviva_client.get_agenda())
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception as e:
        return jsonify({"detail": str(e)}), 500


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
        # Assenza completa o tipo sconosciuto -> indefinito (nessun badge)
        return None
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
        agenda = _safe(lambda: classeviva_client.get_agenda_range(inizio, fine))
        absences = _safe(lambda: classeviva_client.get_absences_range(inizio, fine))
        homework_all = _safe(lambda: classeviva_client.get_homework())
    except AuthenticationError:
        return jsonify({"detail": "Sessione scaduta"}), 401

    # I compiti non hanno filtro data lato server: filtriamo per mese
    homework = [
        h for h in homework_all
        if h.get("due_date") and inizio <= h["due_date"] <= fine
    ]

    days = _build_calendar_days(year, month, agenda, homework, absences, today)
    return jsonify({"month": f"{year:04d}-{month:02d}", "days": days})


@app.route("/api/classeviva/noticeboard/read", methods=["POST"])
def api_cv_noticeboard_read():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        data = request.get_json()
        notice_id = data.get("notice_id")
        evt_code = data.get("evt_code") or "CF"
        if not notice_id:
            return jsonify({"detail": "notice_id richiesto"}), 400
        result = classeviva_client.bacheca_leggi(evt_code, int(notice_id))
        return jsonify(result)
    except Exception as e:
        return jsonify({"detail": str(e)}), 500


@app.route("/api/classeviva/noticeboard/<int:notice_id>/download", methods=["GET"])
def api_cv_noticeboard_download(notice_id):
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        evt_code = request.args.get("evtCode", "CF")
        content, filename = classeviva_client.get_noticeboard_attachment(notice_id, evt_code=evt_code)
        response = make_response(content)
        response.headers.set('Content-Type', 'application/pdf')
        response.headers.set('Content-Disposition', f'attachment; filename="{filename}"')
        return response
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception as e:
        return jsonify({"detail": str(e)}), 500


@app.route("/api/classeviva/noticeboard", methods=["GET"])
def api_cv_noticeboard():
    username = get_current_username()
    if not username:
        return jsonify({"detail": "Non autenticato"}), 401
    try:
        return jsonify(classeviva_client.get_noticeboard())
    except SessionExpiredError:
        return jsonify({"detail": "Sessione scaduta"}), 401
    except Exception as e:
        return jsonify({"detail": str(e)}), 500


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

@app.route("/lezioni")
def lezioni_page():
    username = get_current_username()
    if not username:
        return redirect(url_for("login_page"))
    return render_template("lezioni.html", username=username)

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
