# Installazione e avvio

## Requisiti

- PHP **8.2 o superiore**
- Estensioni: `curl`, `json`, `openssl`, `pdo_sqlite` (finché la persistenza è locale)
- `mbstring` è facoltativa. Il codice usa un fallback se manca.
- Per il database SQL esterno sarà necessario il driver PDO corrispondente (per esempio `pdo_mysql`)

Non servono Python, Node.js o passi di build: CSS, JavaScript e font sono già compilati
in `static/`.

## Configurazione

Il progetto **non usa file `.env`**. I valori predefiniti in `config.php` bastano per
il test locale in HTTP. Per modificare un valore, crea `config.local.php` nella radice:

```php
<?php
return [
    'session_secure' => true,
    'public_origin' => 'https://registro.example.org',
    // 'db_host' => '...', 'db_user' => '...', 'db_password' => '...',
];
```

`config.local.php` è ignorato da Git: è qui che andranno anche le credenziali SQL,
senza mai committarle. Le chiavi disponibili sono quelle dell'array in `config.php`.

## Sviluppo locale

Dalla radice del progetto:

```bash
php -S 127.0.0.1:5000 -t . router.php
```

Apri `http://127.0.0.1:5000/login`. `router.php` serve direttamente i file statici e
invia tutto il resto a `index.php`.

Su Windows PowerShell il comando è lo stesso; in alternativa:

```powershell
php -S 127.0.0.1:5000 -t . router.php
```

## Produzione (Apache / hosting PHP)

Carica il contenuto di questa cartella nella **root pubblica** del dominio. Il file
`.htaccess` già presente:

- indirizza a `index.php` tutte le richieste che non corrispondono a file reali;
- nega l'accesso diretto a `src/` e `data/`;
- disabilita l'elenco delle cartelle.

La cartella `data/` e l’eventuale database esistente devono essere scrivibili
dall'utente del server web. Il backend crea la cartella se manca e se la
directory superiore lo consente. Conserva il database già presente durante gli upload. Se l'app viene
messa in una sottocartella anziché nella root, adatta `RewriteBase` in `.htaccess` e gli
URL assoluti nei template.

## HTTPS e proxy

Crea `config.local.php` sul server con l'origine pubblica del sito. Per
l'istanza attuale:

```php
<?php
return [
    'public_origin' => 'https://classemorta.free.nf',
    'session_secure' => true,
];
```

Conserva il file sul server tra un caricamento e l’altro. Il backend attuale
usa SQLite tramite `db_path`; le chiavi MySQL non attivano una connessione
MySQL in questa versione.

- Usa sempre HTTPS in produzione e imposta `'session_secure' => true` in `config.local.php`.
- `public_origin` deve essere l'origine esatta, senza barra finale; se non è impostata,
  viene derivata da `Host` e dallo schema della richiesta.
- Imposta `'trust_proxy' => true` solo se il backend è raggiungibile esclusivamente da
  un proxy fidato che riscrive `X-Forwarded-For` e `X-Forwarded-Proto`.

## Verifica rapida

```bash
curl http://127.0.0.1:5000/health
# {"status":"ok","app":"ClasseMorta","version":"0.3.0","backend":"php"}
```

Per controllare la sintassi di tutti i file PHP:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

## Diagnosi del login sul server

`GET /health` verifica il routing e l’avvio di PHP. Per un login che fallisce,
controlla la risposta di `POST /api/auth/login` nella scheda Rete del browser e
il log PHP del sito, escludendo credenziali e cookie.

| Risposta | Controllo |
| --- | --- |
| `403` con origine non valida | Schema HTTPS e valore di `public_origin`. |
| `503` con archivio locale non disponibile | Estensione `pdo_sqlite` nel PHP del sito e permessi di directory e file SQLite. Il log riporta anche lo SQLSTATE. |
| `502` | Estensione `curl` e connettività del server verso ClasseViva. Il log indica la fase e il codice HTTP o cURL disponibile. |
| `401` | Autenticazione o sessione rifiutata da ClasseViva. |
