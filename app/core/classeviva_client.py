"""
Wrapper per la libreria Classeviva.py.
Gestisce la connessione, autenticazione e chiamate API in modo centralizzato.
"""
import asyncio
from typing import Optional, Dict, Any, List
from classeviva.main import Utente
from classeviva import PasswordNonValida
from classeviva.eccezioni.eccezioni import sollevaErroreHTTP
from app.core.config import settings
from app.core.exceptions import (
    AuthenticationError,
    SessionExpiredError,
    ClasseVivaAPIError,
    DataNotAvailableError,
)
from app.core.database import SyncSessionLocal, UserPreference
from classeviva.collegamenti.collegamenti import Collegamenti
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
        if not self.is_logged_in():
            # In a real app we might want to try to re-login if we have credentials saved,
            # but for now we just raise the session expired error.
            raise SessionExpiredError()
        try:
            return self._run_async(func(*args, **kwargs))
        except SessionExpiredError:
            raise
        except Exception as e:
            # Log l'errore per debugging
            print(f"[DEBUG] API Error: {type(e).__name__}: {e}")
            error_msg = str(e).lower()
            if "session" in error_msg or "login" in error_msg or "auth" in error_msg or "token" in error_msg:
                self._logged_in = False
                raise SessionExpiredError()
            elif "not found" in error_msg or "404" in error_msg or "senzadati" in error_msg:
                # Return empty list for missing data instead of raising to avoid breaking the UI
                return []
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
            # Anno scolastico inizia a Settembre
            anno_scolastico = now.year if now.month >= 9 else now.year - 1
            anno = str(anno_scolastico)[-2:]  # Ultimi 2 cifre (es. '26')

        # Map to common structure for the UI
        raw_grades = self._call_api(self._client.voti, anno)
        if not raw_grades:
            return []

        formatted_grades = []
        for g in raw_grades:
            formatted_grades.append({
                "id": g.get("evtId"),
                "subject": g.get("subjectDesc"),
                "value": g.get("displayValue"),
                "date": g.get("evtDate"),
                "description": g.get("notesForFamily") or g.get("componentDesc") or g.get("evtDesc"),
                "type": g.get("componentDesc") or g.get("tipo") or "Verifica",
                "period": g.get("periodDesc") or g.get("periodo") or "Trimestre",
                "teacher": g.get("teacherName") or g.get("docente") or "—",
                "color": g.get("color")
            })

        # Ordina per data decrescente (più recenti prima)
        formatted_grades.sort(key=lambda x: x['date'] if x['date'] else '', reverse=True)
        return formatted_grades

    def get_homework(self) -> List[Dict[str, Any]]:
        """Ottiene la lista dei compiti."""
        self._ensure_logged_in()
        raw_homework = self._call_api(self._client.compiti)
        if not raw_homework:
            return []

        formatted_hw = []
        for h in raw_homework:
            formatted_hw.append({
                "id": h.get("evtId"),
                "subject": h.get("subjectDesc"),
                "title": h.get("homeworkDesc") or "Compito",
                "description": h.get("homeworkDesc"),
                "teacher": h.get("teacherName"),
                "date": h.get("assignmentDate"),
                "due_date": h.get("expiryDate") or h.get("assignmentDate"),
                "completed": bool(h.get("homeworkDone")),
            })
        return formatted_hw

    def get_agenda(self) -> List[Dict[str, Any]]:
        """Ottiene gli eventi in agenda/calendario."""
        raw_agenda = self._call_api(self._client.agenda)
        if not raw_agenda:
            return []

        # Simple mapping if needed, but for now we just return raw for stats
        return raw_agenda

    def get_agenda_range(self, inizio: str, fine: str) -> List[Dict[str, Any]]:
        """
        Ottiene gli eventi agenda nel rango di date (YYYY-MM-DD).
        Usa l'endpoint annuale e filtra in locale: l'endpoint con rango
        viene rifiutato da ClasseViva (DataFuoriGamma) per alcuni intervalli.
        """
        self._ensure_logged_in()
        raw_agenda = self._call_api(self._client.agenda)
        if not raw_agenda:
            return []
        events = [self._format_agenda_event(e) for e in raw_agenda]
        return [e for e in events if e["date"] and inizio <= e["date"] <= fine]

    def get_absences_range(self, inizio: str, fine: str) -> List[Dict[str, Any]]:
        """
        Ottiene assenze, ritardi e uscite nel rango di date (YYYY-MM-DD).
        Usa l'endpoint senza data e filtra in locale: l'endpoint con rango
        viene rifiutato da ClasseViva (DataFuoriGamma) per alcuni intervalli.
        """
        self._ensure_logged_in()
        raw_absences = self._call_api(self._client.assenze)
        if not raw_absences:
            return []
        absences = [self._format_absence(a) for a in raw_absences]
        return [a for a in absences if a["date"] and inizio <= a["date"] <= fine]

    @staticmethod
    def _format_agenda_event(event: Dict[str, Any]) -> Dict[str, Any]:
        """
        Normalizza un evento agenda ClasseViva nel formato dell'app.
        L'API agendav2 usa evtDatetimeBegin (ISO 8601) e notes, non evtDate/evtDesc.
        """
        dt = event.get("evtDatetimeBegin") or ""
        date = dt[:10] if len(dt) >= 10 else None
        notes = (event.get("notes") or "").strip()
        title = notes.splitlines()[0].strip() if notes else None
        return {
            "id": event.get("evtId"),
            "date": date,
            "title": title or event.get("subjectDesc") or "Evento",
            "subject": event.get("subjectDesc"),
            "description": notes or None,
            "author": event.get("authorName"),
            "code": event.get("evtCode"),  # AGNT=annotazione, AGHW=compito, AGCR=aula
            "all_day": bool(event.get("isFullDay", True)),
        }

    @staticmethod
    def _format_absence(absence: Dict[str, Any]) -> Dict[str, Any]:
        """
        Normalizza un evento assenza ClasseViva (A=assenza, R=ritardo, U=uscita).
        L'API absences/details usa evtCode: ABA0=assenza, ABR0/ABR1=ritardo, ABU0=uscita.
        """
        code = str(absence.get("evtCode") or "").upper()
        if code.startswith("ABR"):
            kind = "R"
        elif code.startswith("ABU"):
            kind = "U"
        elif code.startswith("ABA"):
            kind = "A"
        else:
            kind = None
        return {
            "id": absence.get("evtId"),
            "date": absence.get("evtDate"),
            "type": kind,
            "code": code,
            "description": absence.get("justifReasonDesc"),
            "justified": bool(absence.get("isJustified")),
        }

    def get_noticeboard(self) -> List[Dict[str, Any]]:
        """Ottiene le circolari/bacheca."""
        raw_notices = self._call_api(self._client.bacheca)
        if not raw_notices:
            return []

        formatted_notices = []
        for n in raw_notices:
            # Data: pubDT è ISO 8601 (es. "2026-12-03T11:38:31+01:00")
            pub_dt = n.get("pubDT") or n.get("dinsert_allegato") or ""
            formatted_notices.append({
                "id": n.get("pubId") or n.get("id"),
                "title": n.get("cntTitle") or n.get("pubDesc") or n.get("title"),
                "date": pub_dt[:10] if len(pub_dt) >= 10 else None,
                "read": n.get("readStatus", False),
                "category": n.get("cntCategory"),
                "number": n.get("cntNum"),
                "evtCode": n.get("evtCode"),
                "has_attachment": bool(n.get("cntHasAttach")),
                "attachments": [a.get("fileName") for a in (n.get("attachments") or []) if a.get("fileName")],
            })
        return formatted_notices

    def get_noticeboard_attachment(self, notice_id: int, evt_code: str = "CF", allegato: int = 1) -> tuple[bytes, str]:
        """Scarica l'allegato della circolare.

        Args:
            notice_id: Il pubId della circolare
            evt_code: Il codice evento (es. 'CF' per circolari), default 'CF'
            allegato: Numero allegato (default 1)
        """
        # Usa bacheca_allega_ che usa l'endpoint REST corretto:
        # /rest/w1/students/{uid}/noticeboard/attach/{evtCode}/{pubId}/{allegato}
        content = self._call_api(self._client.bacheca_allega_, evt_code, int(notice_id), allegato)
        return content, f"circolare_{notice_id}.pdf"

    async def _bacheca_leggi_async(self, codice: str, id_: int) -> dict[str, dict[str, Any]]:
        """Marca una circolare come letta nell'interfaccia bacheca/noticeboard."""
        if not self._client.connesso:
            await self._client.accedi()
        response = await self._client._sessione.post(
            Collegamenti.bacheca_leggi.format(self._client._id, codice, id_)
        )
        if response.status_code == 200:
            return response.json()
        else:
            sollevaErroreHTTP(response=response)

    def bacheca_leggi(self, codice: str, id_: int) -> dict[str, dict[str, Any]]:
        """Marca una circolare come letta nell'interfaccia bacheca/noticeboard."""
        return self._run_async(self._bacheca_leggi_async(codice, id_))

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