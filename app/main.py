"""
ClasseMorta - Flask Alternative Backend Implementation.
"""
import os
from flask import Flask, render_template, request, redirect, url_for, jsonify, make_response
from app.core.config import settings
from app.core.database import init_db, SyncSessionLocal, get_or_create_user, get_todos, create_todo, update_todo, delete_todo, User
from app.core.classeviva_client import classeviva_client
from app.core.exceptions import AuthenticationError, SessionExpiredError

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
