"""Process-local sessions and bounded login throttling."""
from dataclasses import dataclass, field
from secrets import token_urlsafe
from threading import RLock
from time import monotonic
from typing import Any


@dataclass
class Session:
    username: str
    client: Any
    expires_at: float
    lock: Any = field(default_factory=RLock)


class Sessions:
    def __init__(self, limit=1024, clock=monotonic):
        self._entries: dict[str, Session] = {}
        self._lock = RLock()
        self._limit = limit
        self._clock = clock

    def _remove_expired(self):
        expired = [key for key, entry in self._entries.items() if entry.expires_at <= self._clock()]
        for key in expired:
            # Drop the registry's reference without interrupting an in-flight call.
            del self._entries[key]

    def create(self, username, client, lifetime):
        with self._lock:
            self._remove_expired()
            if len(self._entries) >= self._limit:
                return None
            token = token_urlsafe(32)
            self._entries[token] = Session(username, client, self._clock() + lifetime)
            return token

    def get(self, token):
        if not token:
            return None
        with self._lock:
            self._remove_expired()
            return self._entries.get(token)

    def revoke(self, token):
        if token:
            with self._lock:
                return self._entries.pop(token, None)
        return None


class LoginThrottle:
    def __init__(self, window=300, max_keys=4096, clock=monotonic):
        self._window = window
        self._max_keys = max_keys
        self._clock = clock
        self._counts: dict[tuple[str, str], list] = {}
        self._lock = RLock()

    def allow(self, address, username):
        keys = (("source", address, 20), ("account", username.casefold(), 8))
        with self._lock:
            now = self._clock()
            expired = [key for key, (expiry, _) in self._counts.items() if expiry <= now]
            for key in expired:
                del self._counts[key]
            if any(self._counts.get((scope, name), (0, 0))[1] >= limit for scope, name, limit in keys):
                return False
            if len(self._counts) + sum((scope, name) not in self._counts for scope, name, _ in keys) > self._max_keys:
                return False
            for scope, name, _ in keys:
                self._counts.setdefault((scope, name), [now + self._window, 0])[1] += 1
            return True

    def clear_account(self, username):
        with self._lock:
            self._counts.pop(("account", username.casefold()), None)
