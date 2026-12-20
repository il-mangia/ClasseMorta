# Installazione

## Requisiti

- PHP 8.2 o superiore.
- Estensioni PHP `curl`, `json`, `openssl` e `pdo_sqlite`.
- `mbstring` è facoltativa; il codice prevede fallback.
- `pdo_mysql` e un database MySQL/MariaDB servono per la To-Do e per usare il layer SQL.
- Per ottenere scansioni OCR serve un provider Vision configurato con una chiave valida; senza provider configurato la funzione OCR non è disponibile.

Non sono richiesti Node.js, Python o passi di build: gli asset frontend sono già in `static/`.

## Configurazione

`src/bootstrap.php` carica `config.php` se presente; altrimenti usa `config.example.php`. Crea `config.php` come copia del file di esempio e mantienilo fuori da Git. Imposta almeno in produzione:

```php
'public_origin' => 'https://registro.example.org',
'session_secure' => true,
'debug' => false,
```

Su HTTPS il cookie `Secure` si attiva automaticamente anche se `session_secure` è `false`; impostarlo a `true` lo forza anche in HTTP. Non usare HTTP in produzione. Per provider, limiti e trattamento dei documenti OCR vedi [TIMETABLE_OCR.md](TIMETABLE_OCR.md).

Per la To-Do configura `db_host`, `db_name`, `db_user` e `db_password` in `config.php`. Non committare file di configurazione o credenziali.

## Sviluppo locale

Dalla radice del repository:

```bash
php -S 127.0.0.1:5000 -t . router.php
```

Apri `http://127.0.0.1:5000/login`. Per simulare un deploy in sottocartella, avvia il server dalla directory padre indicando la cartella dell’app:

```bash
php -S 127.0.0.1:5001 -t . ClasseMorta/router.php
```

## Deploy Apache o hosting PHP

Carica i file dell’app nella document root o in una sottocartella. `.htaccess` inoltra le route al front controller e blocca l’accesso diretto alle aree riservate. La cartella `data/` deve essere scrivibile dall’utente PHP e non accessibile via web. Conserva il file SQLite nei deploy successivi se vuoi mantenere sessioni e dati memorizzati.

Verifica che il web server non esponga `config.php`, `src/`, `data/` o i log. Imposta il sito in HTTPS e configura `public_origin` con l’origine pubblica esatta. Abilita `trust_proxy` solo quando l’app è dietro un proxy fidato che inoltra correttamente gli header previsti.

## Verifica

```bash
curl http://127.0.0.1:5000/health
```

La risposta attesa include `status: ok`, nome e versione dell’app e `backend: php`. Per diagnosticare il login, controlla il codice HTTP di `POST /api/auth/login` e il log PHP; non registrare credenziali o cookie.
