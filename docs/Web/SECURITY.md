# Sicurezza

Questa pagina descrive le misure presenti nel codice. La sicurezza dell’installazione dipende anche da HTTPS, configurazione PHP, permessi dei file e protezione del database.

## Sessioni e credenziali

- Le credenziali ClasseViva vengono usate per il login e non vengono salvate dall’applicazione.
- Il browser riceve un token opaco `cm_session`; i dati della sessione e il cookie ClasseViva sono conservati lato server in SQLite. Il cookie remoto è cifrato con `sodium_crypto_secretbox`; il token locale nel database è in chiaro.
- Il cookie applicativo è `HttpOnly` e `SameSite=Lax`. Su HTTPS il flag `Secure` si attiva automaticamente; `session_secure => true` lo forza anche in HTTP.
- La durata predefinita è 8 ore, oppure 7 giorni con “Ricordami”. Il logout revoca la sessione e le sessioni scadute vengono ripulite.
- La chiave Secretbox si configura con `session_encryption_key`; se assente viene generata in `data/session.key`. Proteggi entrambi i file e conserva la chiave nei backup: senza di essa i cookie remoti salvati non sono recuperabili.

## Richieste e CSRF

Le richieste di modifica sono controllate confrontando `Origin` con `public_origin` o con l’origine ricavata dalla richiesta. La navigazione same-origin senza `Origin` è accettata solo con gli header Fetch Metadata attesi. Logout e “segna come letta” richiedono anche un token HMAC legato alla sessione e confrontato con `hash_equals()`.

Le API protette restituiscono `401` quando la sessione manca o non è valida. Il layout condiviso intercetta i `401` delle fetch verso API interne e porta l’utente al login; la chiamata di login è esclusa.

## Header e output

Le risposte applicative impostano `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer` e `Cache-Control: no-store`. Su HTTPS viene aggiunto HSTS. Le pagine HTML usano CSP con nonce per gli script; i valori inseriti nei template passano dall’helper `e()`.

## Accesso e risorse

- Il login è limitato per IP e account: per impostazione predefinita 20 tentativi per origine e 8 per account nella finestra di 300 secondi.
- I file OCR sono verificati tramite magic bytes e limitati a 10 MiB. Il body JSON della scansione è limitato a 14 MiB.
- Le URL sorgenti OCR ammettono HTTP/HTTPS, rifiutano IP privati e riservati, fissano gli IP risolti per prevenire DNS rebinding e rivalidano ogni redirect (massimo 3).
- I nomi dei file scaricati vengono generati dall’applicazione.

## Configurazione di produzione

- Servi il sito solo via HTTPS e imposta `public_origin` all’origine pubblica esatta, senza slash finale.
- Abilita `trust_proxy` solo dietro un proxy fidato che gestisce correttamente `X-Forwarded-For` e `X-Forwarded-Proto`.
- Tieni `debug` disattivato. Non esporre `config.php`, SQLite, `data/` o i log dal web server.
- Non committare credenziali SQL o chiavi dei provider OCR. Limita la chiave OCR e controlla i consumi del provider.
- Proteggi la directory `data/` e crea backup protetti di SQLite e della chiave di cifratura.

Per segnalare una vulnerabilità, non pubblicare cookie, credenziali o dati scolastici in issue pubbliche; contatta privatamente il manutentore.
