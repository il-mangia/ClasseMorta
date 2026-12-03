# ClasseMorta — Project Documentation

> **Documentazione tecnica e specifiche del progetto**

| Proprietà | Valore |
|:--|:--|
| Progetto | ClasseMorta |
| Versione | `0.3 - BTR Graphics` |
| Tipologia | Client Web non ufficiale per ClasseViva |
| Backend | Flask · Python 3.10+ |
| Frontend | Jinja2 · Tailwind CSS · Alpine.js |
| Database | SQLite · SQLAlchemy 2.0 |
| Stato | MVP implementato · Sviluppo attivo |

---

## Indice

1. [Visione e obiettivi](#1--visione-e-obiettivi)
2. [Funzionalità](#2--funzionalità)
3. [Architettura del progetto](#3--architettura-del-progetto)
4. [Stack tecnologico](#4--stack-tecnologico)
5. [API e routing](#5--api-e-routing)
6. [Database e gestione dei dati](#6--database-e-gestione-dei-dati)
7. [Sicurezza e privacy](#7--sicurezza-e-privacy)
8. [Installazione e avvio](#8--installazione-e-avvio)
9. [Criteri di sviluppo](#9--criteri-di-sviluppo)
10. [Roadmap](#10--roadmap)
11. [Stato dello sviluppo](#11--stato-dello-sviluppo)
12. [Prossimi interventi](#12--prossimi-interventi)

---

## 1. 🎯 Visione e obiettivi

ClasseMorta nasce con l'obiettivo di sviluppare un client alternativo per consultare le informazioni disponibili nel registro elettronico ClasseViva.

Il progetto punta a offrire un'esperienza d'uso più moderna, intuitiva e personalizzabile, mantenendo un'architettura modulare che consenta di aggiungere progressivamente nuove funzionalità.

### 1.1 Filosofia del progetto

Lo sviluppo si basa su alcuni principi fondamentali:

- **Esperienza utente:** interfaccia pulita, moderna e responsive.
- **Modularità:** ogni funzionalità deve essere sviluppata in modo indipendente e riutilizzabile.
- **Separazione delle responsabilità:** distinzione tra backend, frontend, accesso ai dati e logica applicativa.
- **Affidabilità:** gestione degli errori, validazione dei dati e comportamento prevedibile.
- **Privacy:** conservazione locale dei soli dati necessari.
- **Sola lettura:** nessuna modifica ai dati presenti su ClasseViva.

### 1.2 Ambito del progetto

La prima versione, denominata **MVP (Minimum Viable Product)**, è una web dashboard sviluppata con Flask.

Comprende:

- Autenticazione tramite credenziali ClasseViva.
- Dashboard principale.
- Integrazione con le API della libreria `Classeviva.py`.
- To-Do List locale con persistenza SQLite.
- Struttura predisposta per l'espansione dei moduli scolastici.

> **Nota:** ClasseMorta è un progetto indipendente, amatoriale e a scopo didattico. Non è affiliato, autorizzato o sostenuto da Spaggiari S.p.A. o ClasseViva. L'interazione con il registro avviene in sola lettura.

---

## 2. ✨ Funzionalità

Questa sezione descrive le funzionalità previste e implementate nell'MVP.

### 2.1 Autenticazione

Il sistema di autenticazione consente di accedere all'applicazione utilizzando le credenziali di ClasseViva.

Funzionalità:

- Login tramite username e password.
- Autenticazione attraverso `Classeviva.py`.
- Gestione della sessione tramite cookie `cv_username`.
- Protezione delle pagine riservate.
- Logout e pulizia della sessione.
- Reindirizzamento automatico tra login e dashboard.

### 2.2 Dashboard

La dashboard rappresenta il punto di accesso principale alle funzionalità dell'applicazione.

Componenti previsti:

- Riepilogo delle informazioni scolastiche.
- Statistiche relative ai voti.
- Compiti in scadenza.
- Informazioni sulle assenze.
- Nuove circolari.
- Voti recenti.
- To-Do List locale.

Le informazioni scolastiche devono essere recuperate direttamente da ClasseViva, evitando dati statici o duplicazioni non necessarie.

### 2.3 To-Do List locale

La To-Do List è una funzionalità indipendente dal registro elettronico, pensata per aiutare gli studenti nella gestione delle attività.

**Funzionalità implementate:**

| Operazione | Descrizione |
|:--|:--|
| Create | Creazione di un'attività |
| Read | Visualizzazione delle attività |
| Update | Modifica e completamento |
| Delete | Eliminazione di un'attività |

Ogni attività prevede:

- Titolo.
- Descrizione.
- Priorità: bassa, media o alta.
- Data di scadenza.
- Stato di completamento.
- Data di creazione.

**Filtri disponibili:**

- Tutti.
- In corso.
- Completati.

**Ordinamento delle attività:**

1. Priorità decrescente.
2. Scadenza crescente.
3. Data di creazione decrescente.

**Persistenza:** database SQLite locale gestito tramite SQLAlchemy 2.0.

---

## 3. 🏗 Architettura del progetto

ClasseMorta utilizza un'architettura basata su Flask, con separazione tra configurazione, logica applicativa, accesso ai dati e presentazione.

### 3.1 Struttura delle directory

```text
ClasseMorta/
│
├── app/
│   │
│   ├── main.py                  # Entry point Flask e routing
│   │
│   ├── core/
│   │   ├── config.py            # Configurazione applicazione
│   │   ├── database.py          # Modelli SQLAlchemy e operazioni CRUD
│   │   ├── classeviva_client.py # Wrapper della libreria Classeviva.py
│   │   └── exceptions.py        # Eccezioni personalizzate
│   │
│   ├── modules/                 # Spazio per moduli futuri
│   │
│   ├── templates/
│   │   ├── base.html            # Layout condiviso
│   │   ├── login.html           # Pagina di autenticazione
│   │   └── dashboard.html       # Dashboard e To-Do List
│   │
│   └── static/
│       └── styles.css           # Stili CSS personalizzati
│
├── docs/
│   └── project.md               # Documentazione tecnica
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

### 3.2 Responsabilità dei componenti

| Componente | Responsabilità |
|:--|:--|
| `main.py` | Inizializzazione Flask, pagine e API |
| `config.py` | Impostazioni e configurazione dell'ambiente |
| `database.py` | Modelli, connessione SQLite e operazioni CRUD |
| `classeviva_client.py` | Comunicazione con ClasseViva |
| `exceptions.py` | Gestione delle eccezioni applicative |
| `templates/` | Interfaccia HTML tramite Jinja2 |
| `static/` | Risorse statiche e CSS |
| `modules/` | Estensioni e funzionalità future |

### 3.3 Flusso di comunicazione

Il flusso generale dell'applicazione è il seguente:

```text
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

Il backend gestisce le richieste, recupera i dati necessari e restituisce le risposte al frontend.

La comunicazione con ClasseViva è demandata al wrapper `classeviva_client.py`, evitando di distribuire la logica di integrazione tra le diverse pagine dell'applicazione.

---

## 4. 🛠 Stack tecnologico

| Componente | Tecnologia | Ruolo |
|:--|:--|:--|
| Linguaggio e runtime | Python 3.10+ | Linguaggio di programmazione e interprete |
| Web framework | Flask | Server web, routing e rendering Jinja2 |
| Integrazione ClasseViva | Classeviva.py (`>=1.3.0`) | Libreria wrapper per le API del registro elettronico |
| Template engine | Jinja2 | Template HTML lato server |
| Styling | Tailwind CSS | CSS utility-first (via CDN) |
| Interattività | Alpine.js | Framework JavaScript reattivo leggero (via CDN) |
| Icone | Font Awesome 6.5.0 | Set di icone (via CDN) |
| Font | Inter | Font tipografica (Google Fonts) |
| Database | SQLite | Database relazionale file-based locale |
| ORM | SQLAlchemy 2.0 | Mapping oggetto-relazionale e sessioni sync/async |
| Server di sviluppo | Flask built-in | Avvio locale con `python -m app.main` |
| Server di produzione | Gunicorn | WSGI server per il deploy |

## 5. 🔗 API e routing

ClasseMorta espone pagine HTML (renderizzate con Jinja2) ed endpoint API JSON.

### 5.1 Pagine (routing web)

| Route | Metodo | Descrizione | Autenticazione |
|:--|:--|:--|:--|
| `/` | GET | Reindirizza a `/dashboard` se autenticato, altrimenti a `/login` | No |
| `/login` | GET | Pagina di login | No |
| `/dashboard` | GET | Dashboard principale con riepilogo | Sì (cookie `cv_username`) |
| `/voti` | GET | Pagina voti con medie e dettagli | Sì |
| `/agenda` | GET | Calendario mensile con presenze e compiti | Sì |
| `/bacheca` | GET | Bacheca circolari | Sì |
| `/valutazioni` | GET | Placeholder (da implementare) | Sì |
| `/lezioni` | GET | Placeholder (da implementare) | Sì |
| `/scrutini` | GET | Placeholder (da implementare) | Sì |
| `/ping` | GET | Restituisce `pong` (health check semplice) | No |
| `/health` | GET | Restituisce stato app, versione e backend | No |
| `/debug_dashboard` | GET | Renderizza `dashboard.html` (debug temporaneo) | No |

### 5.2 Endpoint API

Tutte le risposte API sono in JSON.

#### Autenticazione — `/api/auth/*`

**`POST /api/auth/login`**
Effettua il login su ClasseViva con username e password.
- Body: `username`, `password` (form data o JSON).
- Risposta successo: `{"success": true, "redirect": "/dashboard"}`, imposta cookie `cv_username` (durata 30 gg, `SameSite=Lax`).
- Errore credenziali: `401 {"detail": "..."}`.
- Campi mancanti: `400 {"detail": "Username e password richiesti"}`.

**`POST /api/auth/logout`**
Chiude la sessione ClasseViva e cancella il cookie.
- Risposta: `{"success": true}`.

#### To-Do List locale — `/api/todos*`

**`GET /api/todos`**
Restituisce la lista delle attività dell'utente.
- Query: `?completed=true|false` (filtro opzionale).
- Risposta: array di oggetti `{id, title, description, completed, priority, due_date, source, source_id, created_at, completed_at}`.

**`POST /api/todos`**
Crea una nuova attività.
- Body JSON: `title` (obbligatorio), `description`, `priority` (0=bassa, 1=media, 2=alta), `due_date` (`YYYY-MM-DD`).
- Errore titolo mancante: `400 {"detail": "Titolo richiesto"}`.

**`PATCH /api/todos/<int:todo_id>`**
Aggiorna un'attività esistente (solo i campi presenti nel body).
- Body JSON: campi da aggiornare.

**`DELETE /api/todos/<int:todo_id>`**
Elimina un'attività.
- Risposta: `{"success": true}` oppure `404` se non trovata.

#### Dati ClasseViva — `/api/classeviva/*`

| Endpoint | Metodo | Descrizione | Parametri |
|:--|:--|:--|:--|
| `/api/classeviva/profile` | GET | Profilo utente loggato | — |
| `/api/classeviva/grades` | GET | Voti (anno scolastico) | `?anno=YY` (opzionale, default anno corrente) |
| `/api/classeviva/homework` | GET | Compiti assegnati | — |
| `/api/classeviva/agenda` | GET | Eventi agenda/calendario | — |
| `/api/classeviva/calendar` | GET | Calendario mensile presenze/compiti | `?month=YYYY-MM` (default mese corrente) |
| `/api/classeviva/noticeboard` | GET | Circolari bacheca | — |

I dettagli dei payload restituiti dalla libreria `Classeviva.py` sono normalizzati dal wrapper `app/core/classeviva_client.py` (vedi sezione Architettura).

### 5.3 Autenticazione delle richieste

L'autenticazione si basa sul cookie `cv_username`, impostato dopo un login riuscito. Ogni pagina riservata e endpoint API verifica la presenza del cookie; in mancanza reindirizza a `/login` o risponde `401`.

## 6. 🗄 Database e gestione dei dati

ClasseMorta usa **SQLite** come database locale con **SQLAlchemy 2.0** come ORM. Sono disponibili sia un engine sincrono che uno asincrono.

### 6.1 Engine e sessioni

- `sync_engine`: engine sincrono SQLite (`check_same_thread=False`), usato per le operazioni CRUD della To-Do List.
- `async_engine`: engine asincrono SQLite (`sqlite+aiosqlite`), predisposto per operazioni async.
- `init_db()` / `async_init_db()`: creano tutte le tabelle.
- `get_sync_db()` / `get_async_db()`: generatori di sessione usati come dependency nelle route.

### 6.2 Modelli dati

| Modello | Campi principali | Descrizione |
|:--|:--|:--|
| `User` | `id`, `username` (unique), `display_name`, `created_at`, `updated_at` | Utente dell'applicazione (creato al primo login) |
| `TodoItem` | `id`, `user_id` (FK), `title`, `description`, `completed`, `priority` (0/1/2), `due_date`, `source`, `source_id`, `created_at`, `updated_at`, `completed_at` | Attività della To-Do List |
| `UserPreference` | `user_id` (unique), `key`, `value`, `updated_at` | Preferenze utente (chiave/valore) |
| `CacheEntry` | `key` (unique), `value` (JSON), `expires_at` | Entries di cache con scadenza |

### 6.3 Operazioni CRUD (To-Do List)

- `get_or_create_user(db, username, display_name=None)` — recupera o crea l'utente.
- `create_todo(db, user_id, title, **kwargs)` — crea un'attività (accetta `description`, `priority`, `due_date`, `source`, `source_id`).
- `get_todos(db, user_id, completed=None)` — restituisce le attività ordinate per priorità decrescente, scadenza crescente, creazione decrescente; filtro opzionale per stato completato.
- `update_todo(db, todo_id, user_id, **kwargs)` — aggiorna solo i campi presenti; il toggle `completed` imposta/azzera `completed_at`.
- `delete_todo(db, todo_id, user_id) -> bool` — elimina un'attività, restituisce `True` se eseguita.

### 6.4 Persistenza

Il database si trova in `data/classemorta.db` (gitignored). Le credenziali ClasseViva **non** vengono mai salvate su disco né in database: la sessione `Utente` vive solo in memoria nel wrapper `ClasseVivaClient`.

## 7. 🔐 Sicurezza e privacy

- **Sola lettura:** ClasseMorta interagisce con ClasseViva esclusivamente in lettura; non modifica alcun dato sul registro elettronico.
- **Cookie di sessione:** dopo il login, viene impostato il cookie `cv_username` (`max_age=30 giorni`, `SameSite=Lax`). Il cookie **non è firmato** (`SECRET_KEY` non usato per firmarlo nella versione attuale).
- **Sessione in memoria:** l'istanza `Utente` di Classeviva.py risiede in memoria (`classeviva_client._client`); un riavvio del server richiede un nuovo login.
- **Credenziali:** username e password non vengono mai salvati su disco né in database.
- **Dati locali:** solo i dati necessari della To-Do List e le preferenze utente sono conservati nel database SQLite locale.
- **Variabili sensibili:** `SECRET_KEY` ha un valore di default `dev-secret-change-in-production`; va cambiato in produzione.
- **HTTPS:** in produzione si consiglia di servire l'app tramite HTTPS e di impostare cookie `Secure`.
- **Progetto indipendente:** ClasseMorta non è affiliata, autorizzata o sostenuta da Spaggiari S.p.A. o ClasseViva.

## 8. 🚀 Installazione e avvio

### Requisiti

- Python 3.10+
- `pip` e `venv`

### Procedura

```bash
# 1. Clona il repository
git clone https://github.com/il-mangia/ClasseMorta.git
cd ClasseMorta

# 2. Crea e attiva l'ambiente virtuale
python -m venv venv
source venv/bin/activate      # Linux/macOS
# venv\Scripts\activate       # Windows

# 3. Installa le dipendenze
pip install -r requirements.txt

# 4. Configura le variabili d'ambiente
cp .env.example .env
# Modifica .env secondo necessità (SECRET_KEY, DATABASE_URL, DEBUG, ecc.)

# 5. Avvia l'applicazione
python -m app.main
```

L'app sarà disponibile all'indirizzo `http://127.0.0.1:5000`.

> Nota: avviare con `python -m app.main` (non `python app/main.py`), come indicato nel README.

### Variabili d'ambiente (`.env`)

| Variabile | Default | Descrizione |
|:--|:--|:--|
| `APP_NAME` | `ClasseMorta` | Nome applicazione |
| `APP_VERSION` | `0.1.0` | Versione |
| `DEBUG` | `True` | Modalità debug |
| `SECRET_KEY` | `dev-secret-change-in-production` | Chiave segreta (cambiare in produzione) |
| `ALGORITHM` | `HS256` | Algoritmo JWT |
| `ACCESS_TOKEN_EXPIRE_MINUTES` | `10080` | Scadenza token (minuti) |
| `DATABASE_URL` | `sqlite+aiosqlite:///./data/classemorta.db` | URL database |
| `CLASSEVIVA_TIMEOUT` | `30` | Timeout chiamate ClasseViva (secondi) |
| `CLASSEVIVA_BASE_URL` | `https://web.spaggiari.eu` | URL base ClasseViva |

## 9. 📐 Criteri di sviluppo

- **Separazione delle responsabilità:** distinzione chiara tra backend (`app/main.py`), configurazione (`config.py`), accesso ai dati (`database.py`), integrazione ClasseViva (`classeviva_client.py`) e presentazione (`templates/`).
- **Modularità:** ogni funzionalità è sviluppata in modo indipendente e riutilizzabile; lo spazio `app/modules/` è predisposto per estensioni future.
- **Gestione errori centralizzata:** eccezioni personalizzate in `app/core/exceptions.py` e wrapper `_call_api` per le chiamate a ClasseViva.
- **Tipizzazione:** uso di type hint (`Optional`, `Dict`, `List`, `Any`) nelle firme delle funzioni.
- **Singleton:** `classeviva_client` è un'istanza globale del wrapper ClasseViva; `settings` è un'istanza singleton della configurazione.
- **Solo lettura:** nessuna scrittura sui dati di ClasseViva.
- **Privacy by design:** conservazione locale dei soli dati strettamente necessari.

## 10. 🗺 Roadmap

- **MVP (versione attuale):** autenticazione, dashboard, voti, compiti, agenda, bacheca, To-Do List locale.
- **Prossime release:** completamento delle pagine placeholder (valutazioni, lezioni, scrutini), sincronizzazione compiti/agenda dalla ClasseViva alla To-Do List, dettaglio circolari, export dati.
- **Roadmap di lungo termine:** notifiche, tema scuro chiaro/esplicito, multi-account, API pubblica documentata.

## 11. 📊 Stato dello sviluppo

| Componente | Stato |
|:--|:--|
| Autenticazione | Implementato |
| Dashboard | Implementato |
| Voti | Implementato |
| Compiti | Implementato |
| Agenda | Implementato |
| Bacheca | Implementato (lista; dettaglio da completare) |
| To-Do List locale | Implementato (CRUD completo) |
| Valutazioni | Placeholder |
| Lezioni | Placeholder |
| Scrutini | Placeholder |
| Documentazione | In corso (questo file) |

Versione attuale: `0.3 - BTR Graphics` (come da testata del documento).

## 12. 🛠 Prossimi interventi

- Completare le pagine placeholder: `/valutazioni`, `/lezioni`, `/scrutini`.
- Implementare il dettaglio di una circolare (`get_noticeboard_item`).
- Collegare compiti e agenda della ClasseViva alla To-Do List locale (creazione automatica attività).
- Aggiungere filtri e ricerca alla pagina voti.
- Spostare la configurazione Tailwind da CDN a build locale per produzione.
- Aggiungere test automatizzati per route e CRUD.
- Hardening sicurezza: cookie `Secure` e `HttpOnly`, firma del cookie sessione.
- Completare e revisionare tutta la documentazione in `docs/`.