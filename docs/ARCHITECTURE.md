# ClasseMorta — Architettura

> **Documentazione tecnica dell'architettura, componenti e flussi di dati.**

## Indice

1. [Struttura delle directory](#1-struttura-delle-directory)
2. [Responsabilità dei componenti](#2-responsabilità-dei-componenti)
3. [Flusso di comunicazione](#3-flusso-di-comunicazione)
4. [Moduli core](#4-moduli-core)
5. [Frontend e template](#5-frontend-e-template)
6. [Wrapper ClasseViva](#6-wrapper-classeviva)

---

## 1. Struttura delle directory

```text
ClasseMorta/
│
├── app/
│   │
│   ├── main.py                  # Entry point Flask e routing
│   │
│   ├── core/
│   │   ├── config.py            # Configurazione applicazione (pydantic-settings)
│   │   ├── database.py          # Modelli SQLAlchemy e operazioni CRUD
│   │   ├── classeviva_client.py # Wrapper della libreria Classeviva.py
│   │   └── exceptions.py        # Eccezioni personalizzate
│   │
│   ├── modules/                 # Spazio per moduli futuri
│   │
│   ├── templates/
│   │   ├── base.html            # Layout condiviso
│   │   ├── login.html           # Pagina di autenticazione
│   │   ├── dashboard.html       # Dashboard e To-Do List
│   │   ├── voti.html            # Pagina voti
│   │   ├── agenda.html          # Pagina agenda/calendario
│   │   ├── bacheca.html         # Pagina bacheca circolari
│   │   ├── lezioni.html         # Placeholder
│   │   ├── scrutini.html        # Placeholder
│   │   └── valutazioni.html     # Placeholder
│   │
│   └── static/
│       └── styles.css           # Stili CSS personalizzati
│
├── docs/
│   ├── Project.md               # Documentazione principale
│   ├── API.md                   # Reference API
│   ├── DATABASE.md              # Reference Database
│   ├── INSTALL.md               # Guida installazione
│   ├── SECURITY.md              # Sicurezza e privacy
│   └── ARCHITECTURE.md          # Questo file
│
├── data/
│   └── classemorta.db           # Database SQLite (gitignored)
│
├── downloads/                   # Directory per allegati
│
├── requirements.txt             # Dipendenze Python
├── .env.example                 # Configurazione di esempio
├── .gitignore
├── LICENSE
├── SECURITY.md
└── README.md
```

---

## 2. Responsabilità dei componenti

| Componente | Responsabilità |
|:--|:--|
| `app/main.py` | Inizializzazione Flask, definizione route (pagine e API), logica di business per dashboard/calendario |
| `app/core/config.py` | Configurazione tramite pydantic-settings, gestione variabili d'ambiente |
| `app/core/database.py` | Modelli ORM, engine sync/async, sessioni, funzioni CRUD To-Do List |
| `app/core/classeviva_client.py` | Wrapper sincrono per la libreria async `Classeviva.py`, gestione login/sessione, normalizzazione dati |
| `app/core/exceptions.py` | Gerarchia eccezioni personalizzate per error handling centralizzato |
| `app/templates/` | Template Jinja2 per rendering HTML |
| `app/static/` | Risorse statiche (CSS, favicon, logo) |
| `app/modules/` | Estensioni future (plugin, feature modulari) |

---

## 3. Flusso di comunicazione

```
           UTENTE
              │
              ▼
       Browser Web
              │
              ▼
       Flask Application
              │
       ┌──────┴──────┐
       │             │
       ▼             ▼
  Templates       API Routes
       │             │
       │       ┌─────┴─────┐
       │       │           │
       │       ▼           ▼
       │   Database    ClasseViva
       │   SQLite      Client
       │                   │
       │                   ▼
       │             ClasseViva API
       │
       └──────┬──────┘
              │
              ▼
        Risposta HTTP
              │
              ▼
         Browser Web
```

### 3.1 Request-Response per pagine HTML

1. Browser richiede una pagina (es. `/dashboard`).
2. Flask verifica il cookie `cm_session`.
3. Se assente → redirect a `/login`.
4. Se presente → recupera dati necessari:
   - To-Do List da database locale (`app/core/database.py`).
   - Dati ClasseViva via `classeviva_client` wrapper.
5. Rende il template Jinja2 con i dati.
6. Restituisce HTML al browser.

### 3.2 Request-Response per API JSON

1. Browser/JS richiede endpoint API (es. `/api/classeviva/grades`).
2. Flask verifica cookie `cm_session` (o `401`).
3. Chiama il wrapper `classeviva_client`.
4. Il wrapper esegue la chiamata async su event loop interno.
5. Normalizza i dati grezzi in struttura definita.
6. Restituisce JSON al browser.

---

## 4. Moduli core

### 4.1 `app/core/config.py`

- Usa `pydantic-settings.BaseSettings` per leggere variabili d'ambiente.
- Singleton `settings = get_settings()` (con `@lru_cache`).
- Crea automaticamente le directory `DATA_DIR` e `DOWNLOADS_DIR`.
- Valori di default per sviluppo; override via `.env`.

### 4.2 `app/core/database.py`

- **Modelli:** `User`, `TodoItem`, `UserPreference`, `CacheEntry`.
- **Engine:**
  - `sync_engine` (sqlite) — per CRUD To-Do List sincroni.
  - `async_engine` (sqlite+aiosqlite) — predisposto per uso futuro.
- **Sessioni:** `get_sync_db()`, `get_async_db()` generatori.
- **Init:** `init_db()`, `async_init_db()` creano tabelle.
- **CRUD To-Do:** `get_or_create_user`, `create_todo`, `get_todos`, `update_todo`, `delete_todo`.

### 4.3 `app/core/classeviva_client.py`

Wrapper sincrono per la libreria async `Classeviva.py`:

- **Stato interno:** `_client: Optional[Utente]`, `_logged_in: bool`, `_username: str`.
- **Event loop management:** `_get_loop()`, `_run_async(coro)` gestiscono l'esecuzione delle coroutine.
- **Login:** `login(username, password)` → `Utente(username, password).accedi()`.
- **Error handling centralizzato:** `_call_api(func, *args, **kwargs)`:
  - Controlla sessione attiva.
  - Esegue coroutine.
  - Mappa errori: sessione scaduta → `SessionExpiredError`, dati non trovati → `[]`, altro → `ClasseVivaAPIError`.
- **Metodi dati normalizzati:**
  - `get_profile()` — profilo utente.
  - `get_grades(anno)` — voti con struttura uniforme.
  - `get_homework()` — compiti.
  - `get_agenda()` / `get_agenda_range()` — eventi agenda.
  - `get_absences_range()` — assenze/ritardi/uscite.
  - `get_noticeboard()` / `get_noticeboard_item()` — circolari.
  - Altri: `get_subjects`, `get_lessons`, `get_didactics`, `get_calendar`, `get_notes`, `get_books`, `get_documents`.

### 4.4 `app/core/exceptions.py`

Gerarchia eccezioni:
- `ClasseMortaError` (base)
  - `AuthenticationError` — errori login/credenziali.
  - `SessionExpiredError` — sessione ClasseViva scaduta.
  - `ClasseVivaAPIError` — errori generici API.
  - `DataNotAvailableError` — dati non disponibili.
  - `ValidationError` — validazione input.
  - `LocalDatabaseError` — errori database locale.

---

## 5. Frontend e template

### 5.1 `base.html`

Layout condiviso con:
- **Tailwind CSS**, **Font Awesome** e **Alpine.js** sono compilati o copiati localmente con `npm run build`.
- **Font Inter** da Google Fonts.
- Config Tailwind inline con palette personalizzata (`primary`, `blush`) e dark mode `media`.
- Navbar con link a tutte le pagine e menu utente.

### 5.2 Template principali

| Template | Descrizione |
|:--|:--|
| `login.html` | Form login con Alpine.js `loginForm()`, invio `FormData` a `/api/auth/login` |
| `dashboard.html` | Statistiche (orologio analogico, card voti/compiti/agenda/bacheca), ultimi voti, compiti in scadenza, To-Do List con Alpine.js |
| `voti.html` | Anno scolastico selezionabile, medie generali/per periodo, materie da recuperare (media < 6), tabella voti colorata (rosso/arancio/verde) |
| `agenda.html` | Navigazione mese, griglia calendario, badge presenze (P/R/U), chip eventi e compiti |
| `bacheca.html` | Elenco circolari (placeholder per dettaglio) |
| `lezioni.html`, `scrutini.html`, `valutazioni.html` | Placeholder ("Pagina placeholder per...") |

### 5.3 Stili personalizzati (`app/static/styles.css`)

- Scrollbar personalizzata.
- `:focus-visible` per accessibilità.
- Animazione `fadeIn`.
- Utility `line-clamp-2`, `line-clamp-3`.
- Stili per stampa (nasconde header/footer).

---

## 6. Wrapper ClasseViva

Il wrapper `ClasseVivaClient` incapsula tutta la logica di integrazione con la libreria `Classeviva.py`.

### 6.1 Problemi risolti

| Problema | Soluzione nel wrapper |
|:--|:--|
| Libreria async, app Flask sync | `_run_async()` esegue coroutine su event loop dedicato |
| Event loop già in esecuzione (test) | `_get_loop()` crea nuovo loop se il loop principale è running |
| Errori API non uniformi | `_call_api()` centralizza e mappa eccezioni |
| Formati dati inconsistenti | Metodi specifici normalizzano in strutture uniformi |
| Endpoint con range rifiutati (DataFuoriGamma) | `get_agenda_range()` e `get_absences_range()` scaricano tutto e filtrano in locale |

### 6.2 Normalizzazione dati

I metodi `get_*()` restituiscono strutture dati uniformi per il frontend:

**Voti:**
```python
{
    "id": "evtId",
    "subject": "subjectDesc",
    "value": "displayValue",
    "date": "evtDate",
    "description": "notesForFamily | componentDesc | evtDesc",
    "type": "componentDesc | tipo | Verifica",
    "period": "periodDesc | periodo | Trimestre",
    "teacher": "teacherName | docente | —",
    "color": "color"
}
```

**Compiti:**
```python
{
    "id": "evtId",
    "subject": "subjectDesc",
    "title": "homeworkDesc | Compito",
    "description": "homeworkDesc",
    "teacher": "teacherName",
    "date": "assignmentDate",
    "due_date": "expiryDate | assignmentDate",
    "completed": bool("homeworkDone")
}
```

**Agenda (evento):**
```python
{
    "id": "evtId",
    "date": "evtDatetimeBegin[:10]",
    "title": "notes.splitlines()[0] | subjectDesc | Evento",
    "subject": "subjectDesc",
    "description": "notes",
    "author": "authorName",
    "code": "evtCode",  # AGNT, AGHW, AGCR
    "all_day": bool("isFullDay")
}
```

**Assenze:**
```python
{
    "id": "evtId",
    "date": "evtDate",
    "type": "A|R|U",  # da evtCode ABA*, ABR*, ABU*
    "code": "evtCode",
    "description": "justifReasonDesc",
    "justified": bool("isJustified")
}
```

### 6.3 Client per sessione

Ogni sessione applicativa ha il proprio client ClasseViva. Il wrapper esegue le coroutine
dell’SDK nella richiesta Flask. Le richieste dello stesso browser
sono serializzate per evitare che un logout interrompa una richiesta in corso.

## 7. Dipendenze principali

| Pacchetto | Versione | Ruolo |
|:--|:--|:--|
| `flask` | `>=3.0.0` | Web framework |
| `jinja2` | `>=3.1.0` | Template engine |
| `Classeviva.py` | `>=1.3.0` | Libreria API ClasseViva |
| `requests` | `>=2.31.0` | HTTP client (dipendenza Classeviva.py) |
| `python-dotenv` | `>=1.0.0` | Caricamento `.env` |
| `pydantic` | `>=2.5.0` | Validazione dati |
| `pydantic-settings` | `>=2.1.0` | Configurazione da env |
| `sqlalchemy` | `>=2.0.0` | ORM |
| `aiosqlite` | `>=0.19.0` | Driver SQLite async |
| `python-multipart` | `>=0.0.6` | Parsing form data |
| `greenlet` | `>=3.0.0` | Supporto async SQLAlchemy |