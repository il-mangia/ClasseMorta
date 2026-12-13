# Persistenza e conservazione

SQLite locale è necessario anche senza MySQL. La password del registro non viene registrata.

| Tabella | Contenuto e durata |
|---|---|
| app_sessions | Username, identificativi ClasseViva, hash token locale, cookie remoto cifrato AES-256-GCM, durata massima 8 ore/7 giorni. Logout revoca il record. |
| cache_entries | Cache nome/cognome e identificativo utenza: 24 h, rimossa dopo scadenza alla pulizia. |
| account_preferences | HMAC sull'utenza e preferenze ammesse, senza profilo nominativo. Scadenza 365 giorni dal salvataggio, cancellazione nelle Impostazioni. |
| absence_consents | Codice pseudonimo, grant/versione e date. Validità di 365 giorni, evidenza minima fino a 365 giorni dopo revoca/scadenza. |
| login_attempts | IP/username normalizzato, contatore e scadenza, finestra predefinita 300 secondi. |
| class_timetables | Orario per scuola/classe/anno, fonte, hash e timestamp, aggiornamento entro 7 giorni. Nessuna chiave account. |
| class_timetable_attempts | Lease a breve durata per evitare scansioni duplicate. |
| users, user_preferences, todo_items, timetables | Tabelle legacy. Migrazione delle preferenze nel nuovo schema, pulizia di orari scaduti e vecchi promemoria dopo 365 giorni. Rimozione profili orfani. Nessun nuovo profilo dal login, dalle preferenze o dall'orario. |

Chiave di cifratura e HMAC separata dal DB: `privacy_secret` in config privata (64 cifre hex) oppure file `<db_path>.secret`, creato con permessi restrittivi. Non copiare in Git o nel webroot accessibile. Non ruotare o eliminare la chiave senza pianificare l'impatto su sessioni/preferenze. Le sessioni legacy vengono convertite al primo recupero valido, altrimenti scadono.

Pulizia: `php src/privacy-maintenance.php` in CLI, e alle operazioni di sessione. Pianificare il job periodico se disponibile; i record scaduti non devono essere riutilizzati. Verificare i backup e i residui del sistema di storage. `secure_delete=ON` non equivale a cancellazione fisica garantita del disco.

## MySQL facoltativo (solo promemoria)

`todo_sql_privacy_verified` deve essere true esclusivamente dopo aver verificato fornitore, accordi, trasferimenti, log e conservazione. Impostare `db_host`, `db_name`, `db_user`, `db_password` e `db_ssl_ca` (CA locale leggibile) nel config privato. Connessione con verifica TLS. Nessuna tabella viene creata al login; una tabella per utenza viene creata quando l'utente crea un compito. I campi sono titolo, eventuale descrizione, stato, priorità, scadenza, tipo e timestamps. Scadenza di 365 giorni per singolo compito, pulizia alla consultazione. L'utente può cancellare singoli compiti o tutti i promemoria. Configurare manutenzione/cancellazione anche per utenti inattivi sul server MySQL, senza accedere a dati altrui per finalità diverse dalla manutenzione. I residui delle vecchie tabelle SQL dell'orario devono essere verificati e rimossi dal gestore, senza usare credenziali reali nei test.
