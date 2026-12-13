# Architettura

ClasseMorta è ora un'applicazione **PHP senza framework**: un front controller smista
le richieste tra pagine HTML e API JSON; i template PHP generano l'interfaccia; un client
cURL parla con le API REST di ClasseViva.

## Struttura

```text
index.php              front controller: include bootstrap e lancia Routes::run()
router.php             router per `php -S` (i file statici vengono serviti direttamente)
.htaccess              rewrite Apache, nega l'accesso a src/ e data/
config.php             configurazione da variabili d'ambiente
src/
  bootstrap.php        carica config, helper, database, client, sessioni, route
  helpers.php          e(), url(), asset(), risposte JSON, origin check, CSP, date
  Database.php         PDO SQLite: sessioni, preferenze pseudonime, consensi, orari per classe, throttling
  Session.php          cookie opaco, sessione corrente, client associato
  ClasseVivaClient.php login e chiamate REST, normalizzazione dei dati
  Routes.php           routing, rendering template, API, calendario, lezioni
templates/             base.php + una pagina PHP per ciascuna route
static/                Tailwind, Alpine, Font Awesome e immagini (già compilati)
data/                  database locale (temporaneo)
```

## Flusso di una richiesta

1. `index.php` carica `src/bootstrap.php` e chiama `Routes::run()`.
2. `Routes::run()` imposta gli header di sicurezza e un nonce per la CSP; serving
   eventuali file sotto `/static/`; verifica l'origine per i metodi che scrivono.
3. Le rotte pubbliche (`/ping`, `/health`, `/login`, `/api/auth/login`,
   `/api/auth/logout`) vengono gestite senza sessione.
4. Per tutte le altre, `require_auth()` legge il cookie `cm_session`, cerca il record
   nel database e ricostruisce il client ClasseViva associato.
5. Le pagine richiamano i template: ogni pagina cattura il proprio HTML con un buffer,
   imposta `$title`, `$showHeader`, `$content` (ed eventualmente `$scripts`) e include
   `templates/base.php`.
6. Le API restituiscono JSON con `json_response()`.

## Autenticazione e sessioni

A differenza del vecchio backend Python, in PHP non esiste uno stato in memoria
condiviso tra richieste: la sessione opportuna viene salvata sul database in
`app_sessions` (hash del token opaco, username, `uid` e cookie PHPSESSID cifrato, scadenza).
Il client PHP ricostruisce da questi dati lo stato della sessione remota.

Login: GET alla pagina di accesso Spaggiari per ottenere il `PHPSESSID`, POST a
`AuthApi4.php?a=aLoginPwd`, poi `GET /rest/w1/misc/whoami` per risolvere lo uid numerico.
La password non viene conservata oltre la chiamata di login.

## Client ClasseViva

`src/ClasseVivaClient.php` usa gli stessi endpoint, header e API key della libreria
`Classeviva.py` e implementa solo i metodi necessari a ClasseMorta:

- `whoami`, `grades`, `homeworks/index`, `agendav2/all/...`, `absences/details`,
  `noticeboard`, `noticeboard/readmulti/...`, `noticeboard/attach/...`, `subjects`,
  `lessons/<da>/<a>`, `notes/all`.

Le date dell'endpoint lezioni vengono convertite da `YYYY-MM-DD` a `YYYYMMDD`, come
richiesto dal servizio. I dati sono normalizzati nelle forme usate dai template e
dallo JavaScript Alpine. Metodi del vecchio SDK non ancora portati: documenti/pagelle,
didattica, libri, carta, calendario, medie/periodi, panoramica, biglietto, conferme note.

## Lezioni e co-docenza

`Routes::lezioni_page()` raggruppa le righe restituite da ClasseViva per coppia
**data + ora**. Più docenti nella stessa ora rappresentano la stessa lezione con
co-docenza (ad esempio docente curricolare e di sostegno): vengono mostrati uno accanto
all'altro in colonne, con un badge `Co-docenza`. La paginazione conta le lezioni, non
le singole firme.

## Differenze rispetto alla versione Python

| Aspetto | Python (vecchio) | PHP (attuale) |
|:--|:--|:--|
| Runtime | Flask + Gunicorn | PHP 8.2, server built-in o Apache |
| Template | Jinja2 | PHP |
| Sessioni | In memoria nel processo | Su database, survives al riavvio |
| ORM | SQLAlchemy | PDO |
| Asset | Build npm | Asset precompilati in `static/` |
| Test | `unittest` | Non ancora riportati |

## Persistence

La persistenza è SQLite locale per sessioni, consensi, preferenze, cache classe e throttling del login. La To-Do List usa
un database SQL esterno (MySQL) con una tabella `{uid}_todo` per utente, attivato
compilando le chiavi `db_*` in `config.php` sul server (fuori dalla repo); finché
restano null la To-Do resta disabilitata. Dettagli in [DATABASE.md](DATABASE.md).


Il modulo SchoolTimetable recupera automaticamente la pubblicazione scolastica, mostra la fonte originale e invia un PNG al solo provider OCR verificato se abilitato. Non registra utenti locali e non accetta file dagli studenti. Per i dettagli vedere [DATABASE.md](DATABASE.md) e [TIMETABLE_OCR.md](TIMETABLE_OCR.md).
