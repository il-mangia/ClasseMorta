import os
import tempfile
import unittest
from unittest.mock import patch

from app.core.session_security import LoginThrottle, Sessions


class FakeClasseViva:
    def login(self, username, _password):
        self.username = username

    def is_logged_in(self):
        return bool(self.username)

    def get_grades(self, _year):
        return [{"subject": self.username}]

    def logout(self):
        self.username = None


class AuthenticationTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        directory = tempfile.TemporaryDirectory()
        cls.addClassCleanup(directory.cleanup)
        env = {
            "DATABASE_URL": f"sqlite+aiosqlite:///{directory.name}/tests.db",
            "PUBLIC_ORIGIN": "https://localhost",
            "SESSION_COOKIE_SECURE": "true",
        }
        with patch.dict(os.environ, env):
            from app import main
        cls.main = main
        cls.url = "https://localhost"
        cls.headers = {"Origin": cls.url}

    def setUp(self):
        for name, value in {
            "ClasseVivaClient": FakeClasseViva,
            "sessions": Sessions(),
            "login_throttle": LoginThrottle(),
        }.items():
            patcher = patch.object(self.main, name, value)
            patcher.start()
            self.addCleanup(patcher.stop)

    def login(self, client, username):
        response = client.post(
            "/api/auth/login", base_url=self.url, headers=self.headers,
            data={"username": username, "password": "simulated-password"},
        )
        self.assertEqual(response.status_code, 200)
        cookie = response.headers.getlist("Set-Cookie")[0]
        for attribute in ("HttpOnly", "Secure", "SameSite=Lax"):
            self.assertIn(attribute, cookie)
        self.assertNotEqual(username, cookie.split(";", 1)[0].split("=", 1)[1])
        return response

    def test_sessions_and_logout_are_isolated(self):
        alice, bob, visitor = [self.main.app.test_client() for _ in range(3)]
        self.login(alice, "alice")
        self.login(bob, "bob")
        for client, username in ((alice, "alice"), (bob, "bob")):
            response = client.get("/api/classeviva/grades", base_url=self.url)
            self.assertEqual(response.json, [{"subject": username}])
            self.assertEqual(response.headers["Cache-Control"], "no-store")
        self.assertEqual(visitor.post("/api/auth/logout", base_url=self.url, headers=self.headers).status_code, 401)
        self.assertEqual(alice.post("/api/auth/logout", base_url=self.url, headers=self.headers).status_code, 200)
        self.assertEqual(alice.get("/api/classeviva/grades", base_url=self.url).status_code, 401)
        self.assertEqual(bob.get("/api/classeviva/grades", base_url=self.url).status_code, 200)

    def test_todo_owner_and_editable_fields(self):
        alice, bob = [self.main.app.test_client() for _ in range(2)]
        self.login(alice, "alice")
        self.login(bob, "bob")
        response = alice.post(
            "/api/todos", base_url=self.url, headers=self.headers,
            json={"title": "Attività", "due_date": "2026-12-10"},
        )
        self.assertEqual(response.status_code, 200)
        path = f"/api/todos/{response.json['id']}"
        self.assertEqual(alice.patch(path, base_url=self.url, headers=self.headers, json={"user_id": 1}).status_code, 400)
        self.assertEqual(bob.patch(path, base_url=self.url, headers=self.headers, json={"completed": True}).status_code, 404)
        self.assertEqual(alice.patch(path, base_url=self.url, headers=self.headers, json={"completed": True}).status_code, 200)

    def test_origin_and_native_login_form(self):
        visitor = self.main.app.test_client()
        response = visitor.post("/api/auth/login", base_url=self.url, headers={"Origin": "https://example.org"})
        self.assertEqual(response.status_code, 403)
        response = visitor.get("/login", base_url=self.url)
        self.assertIn(b'method="post" action="/api/auth/login"', response.data)
        self.assertIn("frame-ancestors 'none'", response.headers["Content-Security-Policy"])
