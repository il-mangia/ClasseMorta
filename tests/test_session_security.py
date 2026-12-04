import unittest

from app.core.session_security import LoginThrottle, Sessions


class SessionSecurityTests(unittest.TestCase):
    def test_isolation_revocation_and_expiry(self):
        time = [0]
        sessions = Sessions(limit=2, clock=lambda: time[0])
        alice, bob = object(), object()
        token_a = sessions.create("alice", alice, 10)
        token_b = sessions.create("bob", bob, 20)
        self.assertNotEqual(token_a, token_b)
        self.assertIs(sessions.get(token_a).client, alice)
        self.assertIs(sessions.get(token_b).client, bob)
        self.assertIsNone(sessions.get("alice"))
        self.assertIsNone(sessions.create("charlie", object(), 20))
        self.assertIsNotNone(sessions.revoke(token_a))
        self.assertIsNone(sessions.get(token_a))
        self.assertIs(sessions.get(token_b).client, bob)
        time[0] = 20
        self.assertIsNone(sessions.get(token_b))
        self.assertIsNotNone(sessions.create("charlie", object(), 20))

    def test_throttle_uses_both_source_and_account(self):
        time = [0]
        throttle = LoginThrottle(clock=lambda: time[0])
        for number in range(8):
            self.assertTrue(throttle.allow(f"source-{number}", "Alice"))
        self.assertFalse(throttle.allow("new-source", "alice"))
        self.assertTrue(throttle.allow("new-source", "bob"))
        time[0] = 300
        self.assertTrue(throttle.allow("new-source", "alice"))
        for number in range(19):
            self.assertTrue(throttle.allow("new-source", f"user-{number}"))
        self.assertFalse(throttle.allow("new-source", "another-user"))
