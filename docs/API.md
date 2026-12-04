# ClasseMorta — API Reference

> **Documentazione completa di tutti gli endpoint e i payload dell'applicazione.**

## Indice

1. [Routing web](#1-routing-web)
2. [Autenticazione — `/api/auth/*`](#2-autenticazione---api-auth)
3. [To-Do List — `/api/todos/*`](#3-todo-list---api-todos)
4. [Dati ClasseViva — `/api/classeviva/*`](#4-dati-classeviva---api-classeviva)
5. [Health Check](#5-health-check)

---

## 1. Routing web

Le seguenti route sono definite in `app/main.py` (file entry point Flask). Tutte le route HTML richiedono l'autenticazione tramite cookie `cm_session` salvo diversa indicazione.

| Route | Metodo | Descrizione | Requisito autenticazione |
|:--|:--|:--|:--|
| `/` | GET | Root: reindirizza a `/dashboard` se loggato, altrimenti a `/login` | No |
| `/login` | GET | Pagina di login | No |
| `/dashboard` | GET | Dashboard principale | Sì |
| `/voti` | GET | Pagina voti | Sì |
| `/agenda` | GET | Pagina agenda/calendario | Sì |
| `/bacheca` | GET | Pagina bacheca circolari | Sì |
| `/valutazioni` | GET | Placeholder (da implementare) | Sì |
| `/lezioni` | GET | Placeholder (da implementare) | Sì |
| `/scrutini` | GET | Placeholder (da implementare) | Sì |
| `/ping` | GET | Restituisce `pong` (health check semplice) | No |
| `/health` | GET | Stato app, versione e backend | No |
| `/debug_dashboard` | GET | Renderizza `dashboard.html` (debug) | No |

---

## 2. Autenticazione — `/api/auth/*`

Le richieste di scrittura devono includere un header `Origin` che corrisponde
all’origine pubblica dell’applicazione. I normali invii form nello stesso sito
sono accettati anche attraverso i metadati di navigazione del browser.

### 2.1 `POST /api/auth/login`

Accetta `username`, `password` e l’opzione `remember` come form data o JSON.
Per le richieste API restituisce:

```json
{"success": true, "redirect": "/dashboard"}
```

Per l’invio nativo del form del browser restituisce un redirect `303`.
Imposta il cookie `cm_session` con `HttpOnly`, `SameSite=Lax` e `Secure`
per impostazione predefinita. Con `remember=true` la durata massima è di
7 giorni. Altrimenti la sessione scade lato server dopo 8 ore.

Una richiesta non valida riceve `400`, un accesso non riuscito `401`, un’origine
non valida `403` e il superamento del limite dei tentativi `429`.

### 2.2 `POST /api/auth/logout`

Chiude sessione ClasseViva e cancella cookie.

**Request:** Nessun body richiesto (POST).

**Response:**
```json
{"success": true}
```
- Cancella cookie `cm_session` impostando `expires=0`.

---

## 3. To-Do List — `/api/todos/*`

### 3.1 `GET /api/todos`

Restituisce la lista delle attività dell'utente autenticato.

**Query opzionale:**
- `?completed=true` — filtra solo attività completate.
- `?completed=false` — filtra solo attività non completate.

**Response successo:**
```json
[
  {
    "id": 1,
    "title": "Compito casa matematica",
    "description": "Esercizi pag. 10-15",
    "completed": false,
    "priority": 1,
    "due_date": "2026-12-10T00:00:00",
    "source": "manual",
    "source_id": null,
    "created_at": "2026-11-20T14:32:10",
    "completed_at": null
  }
]
```
- Ordinate per: `priority.desc(), due_date.asc().nullslast(), created_at.desc()`.

### 3.2 `POST /api/todos`

Crea una nuova attività.

**Request body JSON:**
```json
{
  "title": "Compito nuovo",
  "description": "Descrizione facoltativa",
  "priority": 1,
  "due_date": "2026-12-15"
}
```

**Campi obbligatori:**
- `title` — se manca o vuoto → `400 {"detail": "Titolo richiesto"}`.

**Response successo:**
```json
{"success": true, "todo": { ... }}}
```
- Il field `due_date` accetta formato `YYYY-MM-DD` (convertito in datetime internamente).

### 3.3 `PATCH /api/todos/<int:todo_id>`

Aggiorna un'attività esistente.

**Request body JSON:** Qualsiasi campo tra `title`, `description`, `priority`, `completed`, `due_date`.

**Response successo:**
```json
{"success": true, "todo": { ... }}}
```
- L'aggiornamento usa `update_todo(db, todo_id, user_id, **data)` che modifica solo i campi presenti.
- Il toggle `completed` imposta/azzera `completed_at` automaticamente.

**Response errori:**
- `404` se l'attività non esiste o non appartiene all'utente.

### 3.4 `DELETE /api/todos/<int:todo_id>`

Elimina un'attività.

**Response successo:**
```json
{"success": true}
```
**Response errori:**
- `404` se l'attività non trovata o non di proprietà dell'utente.

---

## 4. Dati ClasseViva — `/api/classeviva/*`

Tutti gli endpoint interrogano la libreria `Classeviva.py` tramite il wrapper `ClasseVivaClient` (`app/core/classeviva_client.py`).

| Endpoint | Metodo | Descrizione | Parametri |
|:--|:--|:--|:--|
| `/api/classeviva/profile` | GET | Profilo utente loggato | — |
| `/api/classeviva/grades` | GET | Voti (anno scolastico) | `?anno=YY` (es. `'26'`, default anno corrente) |
| `/api/classeviva/homework` | GET | Compiti assegnati | — |
| `/api/classeviva/agenda` | GET | Eventi agenda/calendario | — |
| `/api/classeviva/calendar` | GET | Calendario mensile presenze/compiti | `?month=YYYY-MM` (default mese corrente) |
| `/api/classeviva/noticeboard` | GET | Circolari bacheca | — |

### 4.1 `GET /api/classeviva/profile`

Restituisce il profilo dell'utente loggato.

**Response:**
```json
{
  "nome": "...",
  "classe": "...",
  "ruolo": "..."
}
```
(Dati dipendono dalla risposta della API ClasseViva via libreria `Utente.chi_sono()`).

### 4.2 `GET /api/classeviva/grades`

Restituisce la lista voti normalizzata dal wrapper.

**Query opzionale:**
- `?anno=26` — anno scolastico in formato YY (es. `'26'` per 2026/2027). Default: anno scolastico corrente calcolato automaticamente.

**Response (esemplificativo):**
```json
[
  {
    "id": "evt123",
    "subject": "Matematica",
    "value": "7.5",
    "date": "2026-10-15",
    "description": "Verifica sui frattoni",
    "type": "Verifica",
    "period": "Trimestre",
    "teacher": "Rossi Mario",
    "color": "#FF5252"
  }
]
```
- I campi sono normalizzati da `ClasseVivaClient.get_grades()` (vedi `app/core/classeviva_client.py:138-172`).
- Se non ci sono voti o l'anno non ha dati → restituisce `[]`.

### 4.3 `GET /api/classeviva/homework`

Restituisce la lista compiti normalizzata.

**Response (esemplificativo):**
```json
[
  {
    "id": "evt456",
    "subject": "Fisica",
    "title": "Esercizio 4.3",
    "description": "Esercizi sui moti",
    "teacher": "Bianchi Anna",
    "date": "2026-12-01",
    "due_date": "2026-12-01",
    "completed": false
  }
]
```
- Normalizzato da `ClasseVivaClient.get_homework()` (`app/core/classeviva_client.py:174-193`).
- Se non ci sono compiti → `[]`.

### 4.4 `GET /api/classeviva/agenda`

Restituisce gli eventi agenda normalizzati.

**Response (esemplificativo):**
```json
[
  {
    "id": "evt789",
    "date": "2026-11-20",
    "title": "Riunione genitori",
    "subject": "Istituzioni",
    "description": "",
    "author": "Segreteria",
    "code": "AGNT",
    "all_day": true
  }
]
```
- Normalizzato da `ClasseVivaClient._format_agenda_event()` (`app/core/classeviva_client.py:231-249`).
- Se non ci sono eventi → `[]`.

### 4.5 `GET /api/classeviva/calendar`

Restituisce il calendario mensile con presenze e compiti filtrati per mese.

**Query opzionale:**
- `?month=2026-12` — formato `YYYY-MM`. Default: mese corrente.

**Response:**
```json
{
  "month": "2026-12",
  "days": [
    {
      "date": "2026-12-01",
      "day": 1,
      "weekday": 2,  # 0=Lun, 6=Dom
      "is_today": false,
      "attendance": null,  # "P", "R", "U" o null
      "events": [...],     # eventi agenda di quel giorno
      "homework": [...]    # compiti in scadenza/quello stesso giorno
    }
    // ... un entry per ogni giorno del mese
  ]
}
```
- Generato dalla funzione `_build_calendar_days()` in `app/main.py`.
- `attendance` indica il tipo di evento di presenza per quel giorno (assenza/ritardo/uscita) o `null` se nessun evento.

### 4.6 `GET /api/classeviva/noticeboard`

Restituisce l'elenco circolari/bacheca normalizzato.

**Response (esemplificativo):**
```json
[
  {
    "id": "pub1",
    "title": "Piano di studio",
    "date": "2026-11-25",
    "read": false
  }
]
```
- Normalizzato da `ClasseVivaClient.get_noticeboard()` (`app/core/classeviva_client.py:275-289`).
- Se non ci sono circolari → `[]`.

---

## 5. Health Check

### `GET /health`

Restituisce stato generale dell'applicazione.

**Response:**
```json
{
  "status": "ok",
  "app": "ClasseMorta",
  "version": "0.3 - BTR Graphics",
  "backend": "flask"
}
```

---