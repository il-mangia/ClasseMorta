# Architettura

ClasseMorta è un’applicazione PHP senza framework. `index.php` carica bootstrap e router; in sviluppo `router.php` supporta il server integrato PHP e blocca l’accesso diretto alle directory riservate.

```text
Browser
  └─ index.php / router.php
       ├─ src/bootstrap.php        configurazione, helper e moduli
       ├─ src/Routes.php           pagine HTML e API JSON
       ├─ src/Session.php          sessione corrente e cookie
       ├─ src/Database.php         SQLite locale e MySQL opzionale
       ├─ src/ClasseVivaClient.php richieste HTTPS a ClasseViva
       ├─ src/TimetableOcr.php     acquisizione, OCR e cache orario
       └─ templates/*.php          pagine e layout condiviso
```

## Flusso di una richiesta

1. `bootstrap.php` carica `config.php` o `config.example.php`, imposta il fuso `Europe/Rome` e inizializza il nonce CSP.
2. `Routes::run()` normalizza il percorso, applica gli header, controlla l’origine nelle richieste di scrittura e gestisce le route pubbliche.
3. Le route protette passano da `require_auth()`: le pagine senza sessione reindirizzano a `/login`, le API rispondono `401`.
4. Le pagine usano il layout `templates/base.php`; questo intercetta i `401` delle fetch verso API interne e reindirizza a `/login`.
5. Le chiamate ClasseViva passano da `ClasseVivaClient`, che conserva la sessione remota sul server. L’orario può usare un provider Vision configurato e SQLite per la cache.

## Persistenza

SQLite in `data/classemorta.db` è usato per sessioni, throttling login, preferenze, cache e orari quando il layer SQL non è configurato. La To-Do richiede MySQL, attivato quando `db_host`, `db_name`, `db_user` e `pdo_mysql` sono disponibili. Le route dell’orario supportano la tabella SQL dedicata `timetables`. Dettagli in [DATABASE.md](DATABASE.md).

Le sessioni locali contengono token, username, identificativi ClasseViva e cookie remoto cifrato. Il token è in chiaro nel database: proteggi l’archivio come una credenziale attiva.

## Frontend

I template PHP producono HTML; Alpine.js gestisce l’interattività e gli asset compilati sono inclusi in `static/`. Non è necessaria una fase di build Node. Gli script inline delle pagine ricevono il nonce CSP dal layout condiviso.

## Approfondimenti

- [API](API.md): route, metodi e parametri.
- [Client ClasseViva](classeviva-client.md): chiamate e gestione degli errori remoti.
- [Orario OCR](TIMETABLE_OCR.md): upload, URL, provider e cache.
- [Database](DATABASE.md): schema e modalità di persistenza.
- [Sicurezza](SECURITY.md): confini di fiducia e configurazione di produzione.
