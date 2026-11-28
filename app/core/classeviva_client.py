"""
Wrapper per la libreria Classeviva.py.
Gestisce la connessione, autenticazione e chiamate API in modo centralizzato.
"""
from typing import Optional, Dict, Any, List
from classeviva.main import Utente
from app.core.config import settings
from app.core.exceptions import (
    AuthenticationError,
    SessionExpiredError,
    ClasseVivaAPIError,
    DataNotAvailableError,
)


class ClasseVivaClient:
    """
    Client wrapper per ClasseViva che gestisce:
    - Login e gestione sessione
    - Chiamate API tipizzate
    - Gestione errori e retry
    """

    def __init__(self):
        self._client: Optional[Utente] = None
        self._logged_in: bool = False
        self._username: Optional[str] = None

    def login(self, username: str, password: str) -> bool:
        """
        Effettua il login a ClasseViva.
        Ritorna True se successo, altrimenti solleva AuthenticationError.
        """
        try:
            # La libreria usa Utente(username, password)
            self._client = Utente(username, password)
            # Verifica se la connessione è valida (metodo 'connesso' o simile)
            if self._client.connesso:
                self._logged_in = True
                self._username = username
                return True
            else:
                raise AuthenticationError("Login fallito: credenziali non valide")
        except Exception as e:
            raise AuthenticationError(f"Errore di connessione a ClasseViva: {str(e)}")

    def logout(self) -> None:
        """Chiude la sessione corrente."""
        if self._client:
            try:
                # Non c'è un metodo logout esplicito, basta dereferenziare
                pass
            except Exception:
                pass
        self._client = None
        self._logged_in = False
        self._username = None

    def is_logged_in(self) -> bool:
        """Verifica se c'è una sessione attiva."""
        return self._logged_in and self._client is not None

    def get_username(self) -> Optional[str]:
        """Restituisce l'username loggato."""
        return self._username

    def _ensure_logged_in(self) -> None:
        """Controlla che ci sia una sessione attiva, altrimenti solleva eccezione."""
        if not self.is_logged_in():
            raise SessionExpiredError()

    def _call_api(self, func, *args, **kwargs) -> Any:
        """
        Wrapper per chiamate API con gestione errori centralizzata.
        """
        self._ensure_logged_in()
        try:
            return func(*args, **kwargs)
        except SessionExpiredError:
            raise
        except Exception as e:
            error_msg = str(e).lower()
            if "session" in error_msg or "login" in error_msg or "auth" in error_msg or "token" in error_msg:
                self._logged_in = False
                raise SessionExpiredError()
            elif "not found" in error_msg or "404" in error_msg or "senzadati" in error_msg:
                raise DataNotAvailableError(f"Risorsa non trovata: {str(e)}")
            else:
                raise ClasseVivaAPIError(f"Errore API: {str(e)}")

    # --- Metodi per le varie sezioni (mappati ai metodi di Utente) ---

    def get_profile(self) -> Dict[str, Any]:
        """Ottiene il profilo dell'utente loggato."""
        return self._call_api(self._client.chi_sono)

    def get_grades(self) -> List[Dict[str, Any]]:
        """Ottiene la lista dei voti."""
        return self._call_api(self._client.voti)

    def get_homework(self) -> List[Dict[str, Any]]:
        """Ottiene la lista dei compiti."""
        return self._call_api(self._client.compiti)

    def get_agenda(self) -> List[Dict[str, Any]]:
        """Ottiene gli eventi in agenda/calendario."""
        return self._call_api(self._client.agenda)

    def get_noticeboard(self) -> List[Dict[str, Any]]:
        """Ottiene le circolari/bacheca."""
        return self._call_api(self._client.bacheca)

    def get_noticeboard_item(self, notice_id: str) -> Dict[str, Any]:
        """Ottiene il dettaglio di una circolare."""
        return self._call_api(self._client.bacheca_leggi, notice_id)

    def get_subjects(self) -> List[Dict[str, Any]]:
        """Ottiene l'elenco delle materie."""
        return self._call_api(self._client.materie)

    def get_absences(self) -> List[Dict[str, Any]]:
        """Ottiene assenze, ritardi, uscite."""
        return self._call_api(self._client.assenze)

    def get_lessons(self) -> List[Dict[str, Any]]:
        """Ottiene le lezioni/argomenti svolti."""
        return self._call_api(self._client.lezioni)

    def get_didactics(self) -> List[Dict[str, Any]]:
        """Ottiene i materiali didattici."""
        return self._call_api(self._client.didattica)

    def get_calendar(self) -> List[Dict[str, Any]]:
        """Ottiene il calendario eventi."""
        return self._call_api(self._client.calendario)

    def get_notes(self) -> List[Dict[str, Any]]:
        """Ottiene le note/disciplinari."""
        return self._call_api(self._client.note)

    def get_books(self) -> List[Dict[str, Any]]:
        """Ottiene i libri di testo."""
        return self._call_api(self._client.libri)

    def get_documents(self) -> List[Dict[str, Any]]:
        """Ottiene i documenti (pagelle, ecc.)."""
        return self._call_api(self._client.documenti)


# Istanza singleton globale
classeviva_client = ClasseVivaClient()