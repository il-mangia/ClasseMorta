# Database e persistenza

## SQLite locale

La connessione PDO SQLite usa `data/classemorta.db`, configurabile con `db_path`. Lo schema viene creato automaticamente. SQLite conserva:

| Tabella | Contenuto |
|---|---|
| `app_sessions` | Token sessione, username, identificativi ClasseViva, cookie remoto cifrato, scadenze. |
| `login_attempts` | Tentativi di login per account e origine. |
| `users` | Identità locali usate per preferenze e orari. |
| `user_preferences` | Preferenze visuali ammesse dall’app. |
| `cache_entries` | Cache del nome visualizzato e dati temporanei. |
| `timetables` | Orario OCR per utente, metadati della fonte e JSON normalizzato. |
| `todo_items` | Tabella storica SQLite; le API To-Do correnti usano MySQL. |

Le directory e i backup che contengono il database devono essere protetti. `data/` è ignorata da Git, salvo i file esplicitamente ammessi.

## MySQL/MariaDB opzionale

`db_sql_enabled()` abilita il layer SQL quando `db_host`, `db_name`, `db_user` sono configurati e `pdo_mysql` è caricato. `db_driver` non è il criterio di abilitazione. MySQL conserva:

- una tabella To-Do per identificativo ClasseViva, con nome validato prima di usarlo come identificatore SQL;
- una tabella `timetables` condivisa, con una riga per utente.

Se MySQL non è attivo, la To-Do restituisce lista vuota in lettura e `409` nelle scritture; la scansione orario usa la tabella SQLite.

Esempio da inserire nel file locale `config.php` (mai committare credenziali):

```php
'db_host' => 'db.example.org',
'db_port' => 3306,
'db_name' => 'classemorta',
'db_user' => 'app_user',
'db_password' => '…',
```

La connessione MySQL usa PDO e il CA configurato (`db_ssl_ca` o `openssl.cafile`) quando disponibile. Verifica le opzioni TLS effettive del provider database prima del deploy.

## Sessioni e cifratura

Il token applicativo è conservato in chiaro nella colonna `app_sessions.token` e viene inviato al browser come cookie `HttpOnly`, `SameSite=Lax`. Il cookie ClasseViva persistito è cifrato con `sodium_crypto_secretbox`; `session_encryption_key` consente di fornire la chiave. Se non è impostata, l’app crea `data/session.key`. La chiave deve restare disponibile tra riavvii ed essere inclusa in un backup protetto.

Le sessioni standard durano 8 ore; con “Ricordami” durano 7 giorni. Le righe scadute e gli elementi di cache scaduti vengono eliminati nelle operazioni di pulizia.

## To-Do

Le operazioni MySQL sono isolate per account; i valori dei campi sono parametri PDO e l’ID è legato alla tabella dell’utente autenticato. Campi ammessi: titolo, descrizione, priorità `0/1/2`, scadenza, completamento. Le date devono essere `YYYY-MM-DD`. L’ordinamento è per priorità decrescente, scadenza crescente (valori null in fondo) e creazione recente.

## Orario OCR

La tabella `timetables` memorizza `source_type`, URL facoltativo, hash SHA-256, classe, scuola, JSON orario, modello usato e finestre di aggiornamento. La ricerca cache può riusare un’estrazione per hash e classe nella finestra attiva. Le righe sono separate per account, anche quando si riusa il risultato OCR condiviso. Vedi [TIMETABLE_OCR.md](TIMETABLE_OCR.md).
