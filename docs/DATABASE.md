# ClasseMorta — Database Reference

> **Documentazione del modello dati, engine e operazioni CRUD.**

## Indice

1. [Modelli SQLAlchemy](#1-modelli-sqlalchemy)
2. [Engine e Sessioni](#2-engine-e-sessioni)
3. [Operazioni CRUD](#3-operazioni-crud)
4. [Persistenza e dati locali](#4-persistenza-e-dati-locali)

---

## 1. Modelli SQLAlchemy

ClasseMorta definisce 4 modelli ORM in `app/core/database.py`. Tutti ereditano da `Base = declarative_base()`.

### 1.1 `User`

| Campo | Tipo | Vincoli | Descrizione |
|:--|:--|:--|:--|
| `id` | `Integer` | primary key | Identificativo univoco |
| `username` | `String` | unique, index | Username (obbligatorio, unico) |
| `display_name` | `String` | | Nome visualizzato |
| `created_at` | `DateTime` | default=`func.now()` | Data creazione utente |
| `updated_at` | `DateTime` | default=`func.now()`, onupdate=`func.now()` | Data ultima modifica |
| **Relationships** | | | |
| `todos` | `relationship()` | `lazy="selectin"` | Lista To-Do di questo utente |
| `preferences` | `relationship()` | `lazy="selectin"` | Preferenze utente (una sola) |

### 1.2 `TodoItem`

| Campo | Tipo | Vincoli | Descrizione |
|:--|:--|:--|:--|
| `id` | `Integer` | primary key | Identificativo univoco |
| `user_id` | `Integer` | FK → `User.id` | Proprietario dell'attività |
| `title` | `String` | | Titolo attività (obbligatorio) |
| `description` | `Text` | | Descrizione (opzionale) |
| `completed` | `Boolean` | default=`False` | Stato completamento |
| `priority` | `Integer` | default=`0` | 0=bassa, 1=media, 2=alta |
| `due_date` | `DateTime` | nullable | Data di scadenza |
| `source` | `String` | default=`"manual"` | Origine: `manual`, `classeviva_homework`, `classeviva_agenda` |
| `source_id` | `Integer` | nullable | ID sorgente esterna (es. ID evento ClasseViva) |
| `created_at` | `DateTime` | default=`func.now()` | Data creazione |
| `updated_at` | `DateTime` | default=`func.now()`, onupdate=`func.now()` | Ultima modifica |
| `completed_at` | `DateTime` | nullable | Data di completamento |
| **Indici** | | | |
| `ix_todos_user_completed` | index | `(user_id, completed)` | Filtro frequente per user + stato |

### 1.3 `UserPreference`

| Campo | Tipo | Vincoli | Descrizione |
|:--|:--|:--|:--|
| `user_id` | `Integer` | primary key, FK → `User.id` | Unica riga per utente |
| `key` | `String` | | Chiave preferenza |
| `value` | `String` | | Valore preferenza |
| `updated_at` | `DateTime` | default=`func.now()` | Ultima modifica |

### 1.4 `CacheEntry`

| Campo | Tipo | Vincoli | Descrizione |
|:--|:--|:--|:--|
| `key` | `String` | primary key, unique | Chiave cache |
| `value` | `Text` | | Contenuto JSON |
| `expires_at` | `DateTime` | | Data/scadenza |

---

## 2. Engine e Sessioni

Sono disponibili due engine:

| Engine | URL | Descrizione |
|:--|:--|:--|
| `sync_engine` | `sqlite:///./data/classemorta.db` | Engine sincrono, `check_same_thread=False` |
| `async_engine` | `sqlite+aiosqlite:///./data/classemorta.db` | Engine asincrono per operazioni non bloccanti |

### Sessioni

- `get_sync_db()` → generator che restituisce una `Session` sincrona.
- `get_async_db()` → generator che restituisce una `AsyncSession`.

#### `init_db()`

Crea tutte le tabelle definite dai modelli nel database sincrono. Va eseguito una volta all'avvio (oppure all'avvio del primo request in development).

#### `async_init_db()`

Versione asincrona di `init_db()`.

---

## 3. Operazioni CRUD

Tutte le operazioni sono definite in `app/core/database.py`. Le funzioni accettano una `Session` (sync o async, a seconda dell'uso).

### 3.1 `get_or_create_user(db, username, display_name=None)`

- **Descrizione:** Recupera o crea un utente.
- **Ritorna:** Istanza `User`.
- **Logica:** Query per `username`. Se non esiste, crea nuovo utente con `display_name=username`.

### 3.2 `create_todo(db, user_id, title, **kwargs)`

- **Descrizione:** Crea una nuova attività.
- **Parametri obbligatori:**
  - `user_id` (int): ID utente.
  - `title` (str): Titolo attività.
- **Parametri opzionali:**
  - `description` (str): Descrizione.
  - `priority` (int): 0=bassa, 1=media, 2=alta (default=0).
  - `due_date` (datetime): Data scadenza (accetta stringa `YYYY-MM-DD`, viene convertita).
  - `source` (str): Origine predefinita `"manual"`.
  - `source_id` (int): ID sorgente esterna.
- **Ritorna:** Istanza `TodoItem`.

### 3.3 `get_todos(db, user_id, completed=None)`

- **Descrizione:** Restituisce le attività di un utente.
- **Ordinamento:** `priority.desc(), due_date.asc().nullslast(), created_at.desc()`.
- **Filtro opzionale:** `completed=True|False` (se `None`, restituisce tutti).
- **Ritorna:** Lista `TodoItem`.

### 3.4 `update_todo(db, todo_id, user_id, **kwargs)`

- **Descrizione:** Aggiorna un'attività esistente.
- **Logica:** Verifica che l'attività appartenga all'utente (`user_id`). Aggiorna solo i campi presenti in `kwargs` via `setattr`.
- **Toggle `completed`:** Se `completed=True` è nel kwargs e l'attività non era completata, imposta `completed_at=datetime.utcnow()`. Se `completed=False` e l'attività era completata, azzera `completed_at`.
- **Ritorna:** Istanza `TodoItem` aggiornata.

### 3.5 `delete_todo(db, todo_id, user_id) -> bool`

- **Descrizione:** Elimina un'attività.
- **Logica:** Verifica proprietà (`user_id`). Restituisce `True` se eliminata, `False` se non trovata.

---

## 4. Persistenza e dati locali

- **Path database:** `data/classemorta.db` (cartella `data/` creata automaticamente all'avvio da `config.py`; inclusa in `.gitignore`).
- **Credenziali ClasseViva:** **Non** salvate su disco. La sessione `Utente` vive solo in memoria (`classeviva_client._client`). Riavvio server → richiede nuovo login.
- **Preferenze utente:** conservate nel database (`UserPreference`), chiave/valore liberi.
- **Cache:** tabella `CacheEntry` per entries con scadenza temporale (usata per caching dati API ClasseViva se necessario).
- **Migrazioni:** attualmente non sono configurate migrationi Alembic; il modello è statico e le tabelle vengono create via `init_db()`. Per cambiamenti strutturali, si prevede di aggiungere Alembic in futuro.