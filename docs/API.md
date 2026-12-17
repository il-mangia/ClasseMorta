# API di ClasseMorta

Le route API restituiscono JSON, tranne i download e i redirect dei materiali. Gli endpoint protetti richiedono il cookie `cm_session`. Le richieste di scrittura sono soggette al controllo dell'origine; le route che lo richiedono esplicitamente verificano anche il token CSRF.

## Autenticazione

| Metodo e percorso | Descrizione |
|---|---|
| `POST /api/auth/login` | Accetta `username`, `password` e `remember` (facoltativo); imposta il cookie di sessione. |
| `POST /api/auth/logout` | Revoca la sessione; body JSON `{ "csrf": "…" }`. |

Il login restituisce `{ "success": true, "redirect": "/dashboard" }`. Errori comuni: `401` autenticazione rifiutata, `403` origine non valida o IP segnalato, `429` troppi tentativi, `502` ClasseViva non raggiungibile, `503` archivio non disponibile. Gli endpoint rispondono con `401` se la sessione manca o è scaduta; il client delle pagine reindirizza in quel caso a `/login`.

## Dati ClasseViva

| Metodo e percorso | Descrizione |
|---|---|
| `GET /api/classeviva/profile` | Profilo dello studente. |
| `GET /api/classeviva/grades?anno=YY` | Voti; `anno` è facoltativo e usa due cifre. |
| `GET /api/classeviva/homework` | Compiti assegnati. |
| `GET /api/classeviva/agenda` | Eventi agenda. |
| `GET /api/classeviva/calendar?month=YYYY-MM` | Calendario mensile con eventi, compiti e, se disponibile, presenze. Il mese predefinito è quello corrente. |
| `GET /api/classeviva/noticeboard` | Circolari. |
| `POST /api/classeviva/noticeboard/read` | Segna una circolare come letta; body `{ "notice_id": 123, "evt_code": "CF", "csrf": "…" }`. `evt_code` è facoltativo. |
| `GET /api/classeviva/noticeboard/{id}/download?evtCode=CF` | Scarica l’allegato della circolare. |
| `GET /api/classeviva/didactics` | Elenco dei materiali didattici. |
| `GET /api/classeviva/didactics/{id}/download` | Scarica il materiale o reindirizza al link fornito da ClasseViva. |
| `GET /api/classeviva/scrutini` | Elenco degli scrutini. |
| `GET /api/classeviva/scrutini/{id}/download` | Scarica la pagella dello scrutinio. |

I dati restituiti seguono i campi normalizzati dal client in `src/ClasseVivaClient.php`; il formato remoto può cambiare.

## Orario scolastico

Gli alias `/api/orario*` e `/api/timetable*` sono equivalenti.

| Metodo e percorso | Descrizione |
|---|---|
| `GET /api/timetable` | Legge l’orario salvato; se la fonte è un URL e la cache è scaduta, può aggiornarlo. `?refresh=1` forza un nuovo fetch della fonte salvata. |
| `GET /api/timetable/class` | Restituisce classe e orario salvato. |
| `POST /api/timetable/scan` | Carica o analizza una fonte e salva l’orario (eccetto la modalità di rilevamento classi). |
| `DELETE /api/timetable` | Elimina l’orario dell’utente. |
| `GET /api/school-info` | Recupera dal profilo i dati della scuola e della classe. |
| `GET /api/timetable-image?school_code=…&class=…` | Cerca l’immagine pubblica dell’orario scolastico. I parametri possono essere omessi per usare il profilo. Alias: `/api/orario-image`. |

`POST /api/timetable/scan` accetta `multipart/form-data` con `file` (massimo 10 MiB) oppure JSON con `image_base64`, o `source_url`. Campi facoltativi: `mime_type`, `target_class`, `school_code`, `mode` (`extract` o `list_classes`) e `force`. Il body JSON è limitato a 14 MiB. `source_url` deve puntare a un host pubblico; redirect e indirizzi privati vengono bloccati. La funzione OCR richiede un provider configurato; dettagli in [TIMETABLE_OCR.md](TIMETABLE_OCR.md).

Risposte di errore tipiche: `400` input non valido, `401` sessione scaduta, `403` URL remoto non consentito, `413` body o file oltre il limite, `502` provider remoto non disponibile, `503` database o estensione richiesta non disponibile.

## Preferenze e To-Do

| Metodo e percorso | Descrizione |
|---|---|
| `GET /api/preferences` | Legge le preferenze dell’utente. |
| `POST /api/preferences` | Imposta `{ "key": "theme\|clock\|media", "value": "…" }`; valori ammessi definiti in `Routes::PREFERENCE_ALLOWED`. |
| `GET /api/todos?completed=true\|false` | Elenca le attività; filtro facoltativo. |
| `POST /api/todos` | Crea una To-Do. |
| `PATCH /api/todos/{id}` | Aggiorna i campi forniti. |
| `DELETE /api/todos/{id}` | Elimina una To-Do. |

La To-Do richiede il database MySQL configurato. Senza tale configurazione, la lettura restituisce una lista vuota e le operazioni di scrittura rispondono `409`.

## Route pubbliche e pagine

`GET /ping` restituisce `pong`; `GET /health` restituisce stato, nome e versione. Le pagine riservate sono `/dashboard`, `/voti`, `/agenda`, `/orario`, `/bacheca`, `/materiali`, `/sicurezza`, `/impostazioni` e `/lezioni`. `/valutazioni` e `/scrutini` reindirizzano alla vista corrispondente in `/voti`.
