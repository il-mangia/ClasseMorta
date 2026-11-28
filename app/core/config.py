"""
Configurazione centrale dell'applicazione.
Gestisce variabili d'ambiente, percorsi e impostazioni globali.
"""
from pathlib import Path
from pydantic_settings import BaseSettings
from functools import lru_cache


class Settings(BaseSettings):
    # App info
    APP_NAME: str = "ClasseMorta"
    APP_VERSION: str = "0.1.0"
    DEBUG: bool = True

    # Paths
    BASE_DIR: Path = Path(__file__).resolve().parent.parent.parent
    STATIC_DIR: Path = BASE_DIR / "app" / "static"
    TEMPLATES_DIR: Path = BASE_DIR / "app" / "templates"
    DATA_DIR: Path = BASE_DIR / "data"
    DOWNLOADS_DIR: Path = BASE_DIR / "downloads"

    # Database locale (SQLite per To-Do, preferenze, cache)
    DATABASE_URL: str = "sqlite+aiosqlite:///./data/classemorta.db"

    # Sicurezza
    SECRET_KEY: str = "dev-secret-change-in-production"  # TODO: da .env in produzione
    ALGORITHM: str = "HS256"
    ACCESS_TOKEN_EXPIRE_MINUTES: int = 60 * 24 * 7  # 1 settimana

    # Sessione ClasseViva (cookie, timeout, ecc.)
    CLASSEVIVA_TIMEOUT: int = 30
    CLASSEVIVA_BASE_URL: str = "https://web.spaggiari.eu"

    class Config:
        env_file = ".env"
        env_file_encoding = "utf-8"
        extra = "ignore"


@lru_cache()
def get_settings() -> Settings:
    """Restituisce l'istanza singleton delle settings (cached)."""
    return Settings()


# Istanza globale per import comodo
settings = get_settings()

# Crea le cartelle dati se non esistono
settings.DATA_DIR.mkdir(parents=True, exist_ok=True)
settings.DOWNLOADS_DIR.mkdir(parents=True, exist_ok=True)