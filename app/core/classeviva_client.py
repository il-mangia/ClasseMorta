"""
Wrapper per la libreria Classeviva.py.
Gestisce la connessione, autenticazione e chiamate API in modo centralizzato.
"""
import asyncio
from typing import Optional, Dict, Any, List
from classeviva.main import Utente
from classeviva import PasswordNonValida
from app.core.config import settings
from app.core.exceptions import (
    AuthenticationError,
    SessionExpiredError,
    ClasseVivaAPIError,
    DataNotAvailableError,
)
from app.core.database import SyncSessionLocal, UserPreference
from datetime import datetime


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

    def _get_loop(self) -> asyncio.AbstractEventLoop:
        """Ottiene o crea un event loop per eseguire chiamate async."""
        try:
            loop = asyncio.get_event_loop()
            if loop.is_running():
                # Se il loop è già in esecuzione (es. in un test asyncio.run()),
                # non possiamo usare run_until_complete. Creiamo un nuovo loop.
                new_loop = asyncio.new_event_loop()
                return new_loop
            return loop
        except RuntimeError:
            loop = asyncio.new_event_loop()
            asyncio.set_event_loop(loop)
            return loop

    def _run_async(self, coro):
        """Esegue una coroutine e restituisce il risultato."""
        loop = self._get_loop()
        try:
            return loop.run_until_complete(coro)
        finally:
            # Chiudiamo il loop solo se l'abbiamo creato noi (non è il loop principale)
            if loop != asyncio.get_event_loop() and not loop.is_running():
                loop.close()

    def login(self, username: str, password: str) -> bool:
        """
        Effettua il login a ClasseViva.
        Ritorna True se successo, altrimenti solleva AuthenticationError.
        """
        try:
            # La libreria usa Utente(username, password)
            self._client = Utente(username, password)
            # Esegui il login asincrono (accedi) tramite event loop
            self._run_async(self._client.accedi())

            # Verifica se la connessione è valida
            if self._client.connesso:
                self._logged_in = True
                self._username = username
                return True
            else:
                raise AuthenticationError("Login fallito: credenziali non valide")
        except PasswordNonValida as e:
            raise AuthenticationError(f"Credenziali non valide: {str(e)}")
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
        Esegue le funzioni async tramite event loop.
        """
        self._ensure_logged_in()
        try:
            return self._run_async(func(*args, **kwargs))
        except SessionExpiredError:
            raise
        except Exception as e:
            # Log l'errore per debugging
            print(f"[DEBUG] API Error: {type(e).__name__}: {e}")
            # Rimuoviamo il debug print per pulire l'output
            # print(f"[DEBUG] _call_api executing {func} with args={args} kwargs={kwargs}")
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

    def get_grades(self, anno: str = None) -> List[Dict[str, Any]]:
        """
        Ottiene la lista dei voti.
        L'anno deve essere nel formato YY (es. '26' per l'anno scolastico 2026/2027).
        Se non specificato, usa l'anno scolastico corrente.
        """
        if anno is None:
            # Calcola l'anno scolastico corrente in formato YY
            now = datetime.now()
            anno_scolastico = now.year if now.month >= 9 else now.year - 1
            anno = str(anno_scolastico)[-2:]  # Ultimi 2 cifre (es. '26')

        # Passiamo direttamente il metodo senza lambda per evitare scope issues con la chiusura del loop
        # Se il metodo richiede l'anno, lo passiamo come argomento
        return self._call_api(self._client.voti, anno)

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