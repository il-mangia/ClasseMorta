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
il test locale in HTTP. Per modificare un valore, compila direttamente l'array in
`config.php` (sul server, fuori dalla repo):

```php
// In config.php, su 'session_secure' / 'public_origin' / chiavi db_*:
'session_secure' => true,
'public_origin' => 'https://registro.example.org',
// 'base_path' => '/sottocartella',  // solo se l'app NON si rileva da sola
// 'db_host' => '...', 'db_user' => '...', 'db_password' => '...',
```

`config.php` è tracciato da Git con valori sicuri (le chiavi `db_*` restano null):
compila le credenziali SQL sul server, senza committarle. Le chiavi disponibili sono
quelle dell'array in `config.php`.

## Sviluppo locale

Dalla radice del progetto:

```bash
php -S 127.0.0.1:5000 -t . router.php
```

Apri `http://127.0.0.1:5000/login`. `router.php` serve direttamente i file statici e
invia tutto il resto a `index.php`.

Per simulare un'installazione in sottocartella (come in produzione su hosting),
posiziona la cartella in una directory padre e avvia il server dal padre:

```bash
php -S 127.0.0.1:5001 -t . ClasseMorta/router.php
```

Su Windows PowerShell il comando è lo stesso; in alternativa:

```powershell
php -S 127.0.0.1:5000 -t . router.php
```

## Produzione (Apache / hosting PHP condiviso)

Carica **tutto il contenuto di questa cartella** nella root pubblica del dominio
(`public_html/`, `htdocs/`, ecc.), oppure in una **sottocartella**: nessuna modifica
di configurazione è necessaria in entrambi i casi. Il file `.htaccess` già presente:

- indirizza a `index.php` tutte le richieste che non corrispondono a file reali
  (i rewrite sono relativi al punto in cui sta il file, quindi senza `RewriteBase`
  funziona in root e in sottocartella);
- nega l'accesso diretto a `src/`, `data/` e ai file di configurazione;
- disabilita l'elenco delle cartelle.

L'app rileva la propria base path da sola (cartella di installazione), quindi gli URL
di pagine, asset e API sono corretti in root e in sottocartella senza interventi.

La cartella `data/` deve essere scrivibile dall'utente del server web
(permessi `0775` o `0755` con owner leggibile/scrivibile, secondo l'hosting).
Il database SQLite `data/classemorta.db` viene creato automaticamente alla prima
richiesta: non serve creare tabelle. Conserva il file esistente durante gli
upload successivi per non perdere i dati (to-do, sessioni).

Requisiti minimi sull'hosting: **PHP 8.2+** con estensioni `curl`, `json`,
`openssl`, `pdo_sqlite`. `mbstring` è facoltativa (c'è un fallback nel codice).
Non sono necessari processi persistenti, demoni o accessi a riga di comando:
tutto gira su richieste HTTP normali.

## HTTPS e proxy

Compila in `config.php` (sul server, fuori dalla repo) l'origine pubblica del
sito. Per l'istanza attuale:

```php
'public_origin' => 'https://classemorta.free.nf',
'session_secure' => true,
```

Per la To-Do List compila anche le chiavi `db_*` in `config.php` con le
credenziali SQL (vedi [DATABASE.md](DATABASE.md)); finché restano null, la
To-Do resta disabilitata e il backend usa SQLite per sessioni e throttling.

- Usa sempre HTTPS in produzione e imposta `'session_secure' => true` in `config.php`.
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

## Verifica privacy prima del deploy

Copiare solo i file applicativi, non config privato, DB, chiavi o test. Configurare `privacy_secret` oppure conservare il file locale `.secret`; PHP imposta Secure per richieste HTTPS. Eseguire `php src/privacy-maintenance.php` periodicamente. Configurare servizi esterni solo dopo verifica: [OCR](TIMETABLE_OCR.md), [database](DATABASE.md), [sicurezza](SECURITY.md). Verificare e pubblicare i dettagli reali dei fornitori nell’informativa prima dell’attivazione.

Prima del merge/deploy configurare `classeviva_api_key` con la chiave di integrazione autorizzata già utilizzata dal server, senza riportarla in repository o chat; se manca, il login non inoltra richieste a ClasseViva. Valutare con il legittimo gestore della chiave eventuale rotazione, poiché la versione precedente conteneva un valore hardcoded.
