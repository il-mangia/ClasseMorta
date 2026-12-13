# ClasseMorta — API Reference

Tutte le risposte sono JSON, salvo le pagine HTML e il download degli allegati.
Le route protette richiedono il cookie `cm_session`; senza sessione le API rispondono
`401 {"detail": "..."}` e le pagine reindirizzano a `/login`.

## 1. Routing web

| Route | Metodo | Descrizione | Auth |
|:--|:--:|:--|:--:|
| `/` | GET | Redirect a `/dashboard` o `/login` | No |
| `/login` | GET | Pagina di accesso | No |
| `/dashboard` | GET | Dashboard | Sì |
| `/voti` | GET | Voti, medie e recupero | Sì |
| `/agenda` | GET | Calendario mensile | Sì |
| `/orario` | GET | Orario scolastico OCR e cache settimanale | Sì |
| `/bacheca` | GET | Circolari | Sì |
| `/materiali` | GET | Materiali di didattica (file dei docenti) | Sì |
| `/lezioni` | GET | Lezioni, note, assenze (`?sezione=`, `?mese=`, `?filtro=`, `?pagina=`) | Sì |
| `/valutazioni`, `/scrutini` | GET | Pagine placeholder | Sì |
| `/ping` | GET | `pong` | No |
| `/health` | GET | Stato app e backend `php` | No |

## 2. Autenticazione

### `POST /api/auth/login`
Body: `username`, `password`, opzionale `remember` (form o JSON).

- Successo: `{"success": true, "redirect": "/dashboard"}` e cookie `cm_session`
  (`HttpOnly`, `SameSite=Lax`, `Secure` se configurato). Con `remember` la durata è
  7 giorni, altrimenti 8 ore.
- Con header `Sec-Fetch-Mode: navigate` restituisce un redirect `303` a `/dashboard`.
- Errori: `400` campi mancanti/non validi, `401` credenziali errate, `403` origine non
  valida, `429` troppi tentativi (`Retry-After: 300`), `503` troppe sessioni attive.

### `POST /api/auth/logout`
Revoca la sessione lato server e cancella il cookie.

```json
{"success": true}
```

## 3. To-Do List

> Questi endpoint To-Do usano MySQL soltanto se verificato e abilitato; sono disabilitati per impostazione predefinita.
> Vedi [DATABASE.md](DATABASE.md) per la migrazione al SQL esterno.

### `GET /api/todos`
Query opzionale `?completed=true|false`. Restituisce array ordinato per priorità
decrescente, scadenza crescente (nulle per ultime), creazione decrescente.

```json
[{"id": 1, "title": "Compito", "description": null, "completed": false,
  "priority": 1, "due_date": "2026-12-10T00:00:00", "source": "manual",
  "source_id": null, "created_at": "2026-12-01T10:00:00", "completed_at": null}]
```

### `POST /api/todos`
Body JSON: `title` (obbligatorio, max 500), `description` (max 5000),
`priority` (0/1/2), `due_date` (`YYYY-MM-DD`). Campi non ammessi → `400`.

### `PATCH /api/todos/<id>`
Body JSON con i soli campi da aggiornare: `title`, `description`, `priority`,
`due_date`, `completed`. `404` se il To-Do non esiste.

### `DELETE /api/todos`
Elimina tutti i To-Do completati. Response:
```json
{"success": true, "deleted": N}
```
dove N è il numero di To-Do eliminati.

### `DELETE /api/todos/<id>`
Elimina un singolo To-Do. Response:
```json
{"success": true, "deleted": true}
```
oppure `404` se il To-Do non esiste.

## 4. Dati ClasseViva

| Endpoint | Metodo | Parametri | Descrizione |
|:--|:--:|:--|:--|
| `/api/classeviva/profile` | GET | — | Solo descrizione della classe e anno scolastico |
| `/api/classeviva/grades` | GET | `?anno=YY` | Voti, dal più recente |
| `/api/classeviva/homework` | GET | — | Compiti |
| `/api/classeviva/agenda` | GET | — | Eventi agenda dell'anno scolastico |
| `/api/classeviva/calendar` | GET | `?month=YYYY-MM` | Giorni del mese con eventi, compiti e presenze |
| `/api/classeviva/noticeboard` | GET | — | Circolari |
| `/api/classeviva/noticeboard/read` | POST | JSON `notice_id`, `evt_code` | Segna come letta |
| `/api/classeviva/noticeboard/<id>/download` | GET | `?evtCode=CF` | Allegato PDF |
| `/api/classeviva/didactics` | GET | — | Materiali di didattica, ordinati per docente e cartella |
| `/api/classeviva/didactics/<id>/download` | GET | — | Download di un file della didattica (`<id>` = `contentId`) |

Formati normalizzati dal client PHP:

- **Voti**: `id`, `subject`, `value`, `date`, `description`, `type`, `period`,
  `teacher`, `color`.
- **Compiti**: `id`, `subject`, `title`, `description`, `teacher`, `date`,
  `due_date`, `completed`.
- **Assenze**: `id`, `date`, `type` (`A`/`R`/`U`), `code`, `description`, `hour`,
  `justified`, `status`.
- **Circolari**: `id`, `title`, `date`, `read`, `category`, `number`, `evtCode`,
  `has_attachment`, `attachments`.
- **Calendario**: `{"month": "YYYY-MM", "days": [...]}` con `attendance` (`P`, `A`,
  `R`, `U` o `null`), `events` e `homework` per giorno.
- **Materiali di didattica**: array di docenti, ognuno con `teacher_name` e `folders`
  (`name`, `contents`); ogni contenuto ha `id` (`contentId`, da usare nel download),
  `object_id`, `name`, `type` (`file` o `link`), `url` (solo per i collegamenti,
  `null` se assente) e `share_dt`. Array vuoto se non ci sono
  materiali. Il download rileva il tipo di file dai byte (magic bytes) e risponde con
  il `Content-Type` e il nome file corretti (es. `materiale_12.pdf`); file sconosciuti
  restano `application/octet-stream` con estensione `.bin`. `Content-Disposition:
  attachment` (404 se il file non è più disponibile). La pagina `/materiali` usa
  questi dati per l'anteprima (PDF, immagini, video, audio, testo) e l'apertura
  dei collegamenti in una nuova scheda.

Una sessione ClasseViva scaduta restituisce `401 {"detail": "Sessione scaduta"}`;
errori di comunicazione restituiscono `500`.

## 5. Orario scolastico

Le API utilizzano la classe e la scuola ricavate dalla sessione autenticata, mai parametri arbitrari. Vedere [TIMETABLE_OCR.md](TIMETABLE_OCR.md).

| Endpoint | Metodo | Risposta |
|---|---|---|
| `/api/timetable` | GET | Orario condiviso della classe, URL originale o nessun orario. |
| `/api/timetable/class` | GET | Equivalente al precedente. |
| `/api/school-info`, `/api/timetable-image` | GET | Scuola, classe, URL pubblico; nessun dato identificativo dello studente. |
| `/api/timetable/scan` | POST | 410, caricamento manuale rimosso. |
| `/api/timetable` | DELETE | 410, orario condiviso. |

## 6. Preferenze e cancellazione

`GET /api/preferences` legge le preferenze senza creare profili; `POST /api/preferences` salva una preferenza tra i valori ammessi; `DELETE /api/preferences` cancella le preferenze dell'utenza. Scadenza di 365 giorni per singola preferenza. `DELETE /api/todos` cancella i promemoria dell'utenza se SQL abilitato.

Le route di download didattica, circolari e scrutini verificano che l'identificativo compaia nell'elenco della sessione autenticata. Le operazioni di lettura circolari modificano lo stato sul registro; l'interfaccia chiede conferma.
