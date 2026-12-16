# Sicurezza e privacy

## Sessioni

Il cookie `cm_session` contiene un identificatore opaco generato dal server. È impostato
con `HttpOnly` e `SameSite=Lax`; `Secure` viene aggiunto in produzione
(`SESSION_COOKIE_SECURE=true`). Durata: 8 ore, oppure 7 giorni con «Ricordami».

L'identificatore è associato a un record in `app_sessions` che contiene lo username e lo
stato della sessione ClasseViva (uid e cookie remoto). Il logout revoca il record e
cancella il cookie. Il numero di sessioni è limitato a 1024.
Il cookie remoto viene cifrato per le nuove sessioni usando Secretbox di libsodium
(XSalsa20-Poly1305). Il token locale è un campo distinto. La chiave di cifratura è
generata nel percorso dei dati dell'installazione oppure configurata tramite `session_encryption_key`.

## Protezione delle richieste

Le richieste con metodi che modificano lo stato (`POST`, `PATCH`, `DELETE`) devono avere
un header `Origin` uguale all'origine attesa, oppure essere navigazioni same-origin con
gli header `Sec-Fetch-*` coerenti. Le richieste da altre origini ricevono `403`.

I tentativi di login sono limitati per indirizzo IP (20) e per account (8) in una
finestra di 5 minuti; oltre il limite restituisce `429` con `Retry-After: 300`.

## Header e CSP

Ogni risposta imposta `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`,
`X-Frame-Options: DENY` e `Cache-Control: no-store`. Su HTTPS viene aggiunto HSTS.
Le pagine HTML usano una Content Security Policy con nonce per gli script inline;
`unsafe-eval` è necessario al motore di espressioni di Alpine.js. La policy include
`blob:` in `img-src`, `frame-src` e `media-src` per consentire le anteprime locali
(PDF, immagini, video, audio) generate via `URL.createObjectURL` senza consentire
il framing esterno dell'applicazione (`frame-ancestors 'none'`).

## Dati

Le credenziali ClasseViva vengono usate solo per il login e non sono salvate su disco.
Voti, compiti, assenze e circolari sono letti dal registro; l'apertura di una circolare
può aggiornarne lo stato di lettura. I dati personali conservati localmente sono quelli
strettamente necessari (utente, attività, sessione).

## Configurazione e segreti

Tutti i valori sensibili (in particolare le credenziali del database SQL esterno) si
compilano nelle chiavi `db_*` di `config.php`, sul server, fuori dalla repo: il file è
tracciato da Git con le `db_*` null e nessun altro segreto. Il progetto non usa file
`.env`. Nessuna password o token deve essere committato: se accade, va rimosso dalla
history prima del push.
