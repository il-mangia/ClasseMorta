"""
Eccezioni personalizzate per ClasseMorta.
"""


class ClasseMortaError(Exception):
    """Eccezione base per tutti gli errori dell'applicazione."""
    def __init__(self, message: str, code: str = "INTERNAL_ERROR"):
        self.message = message
        self.code = code
        super().__init__(self.message)


class AuthenticationError(ClasseMortaError):
    """Errore durante l'autenticazione a ClasseViva."""
    def __init__(self, message: str = "Credenziali non valide o sessione scaduta"):
        super().__init__(message, "AUTH_ERROR")


class SessionExpiredError(AuthenticationError):
    """La sessione ClasseViva è scaduta, serve rifare il login."""
    def __init__(self, message: str = "Sessione scaduta, effettua nuovamente il login"):
        super().__init__(message)


class ClasseVivaAPIError(ClasseMortaError):
    """Errore generico dalle API ClasseViva."""
    def __init__(self, message: str = "Errore durante la comunicazione con ClasseViva"):
        super().__init__(message, "API_ERROR")


class DataNotAvailableError(ClasseMortaError):
    """Dati non disponibili (es. sezione non attiva per la scuola)."""
    def __init__(self, message: str = "Dati non disponibili per questo account/scuola"):
        super().__init__(message, "DATA_UNAVAILABLE")


class ValidationError(ClasseMortaError):
    """Errore di validazione dati in input."""
    def __init__(self, message: str = "Dati di input non validi"):
        super().__init__(message, "VALIDATION_ERROR")


class LocalDatabaseError(ClasseMortaError):
    """Errore nel database locale (SQLite)."""
    def __init__(self, message: str = "Errore del database locale"):
        super().__init__(message, "DB_ERROR")