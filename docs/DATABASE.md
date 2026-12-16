# Database e persistenza

## Due layer di persistenza

- **SQLite locale** (`data/classemorta.db`, gestito con PDO): sessioni opache
  (`app_sessions`) e throttling del login (`login_attempts`). Sempre attivo.
- **Database SQL esterno (MySQL)**: To-Do List. Attivato solo quando le chiavi
  `db_*` di `config.php` sono compilate con credenziali valide; finché restano
  null la To-Do resta disabilitata (l'API restituisce `[]` e le scritture
  danno 409) e il resto dell'app funziona normalmente.

La cartella `data/` è ignorata da Git tranne i file esplicitamente whitelistati,
quindi il database SQLite non finisce nel repository.

Tabelle SQLite create automaticamente all'avvio:

| Tabella | Contenuto |
|:--|:--|
| `users` | Utenti locali identificati dal codice fiscale/username ClasseViva |
| `app_sessions` | Sessioni opache: token, utente, uid/cookie ClasseViva crittografato, scadenza |
| `login_attempts` | Contatori per il throttling del login |
| `todo_items`, `user_preferences`, `cache_entries` | Ereditate dallo schema originale; la To-Do ora usa il layer SQL (vedi sotto) |

Le credenziali ClasseViva **non** vengono mai scritte su disco: restano in memoria solo
durante la chiamata di login; nel database va soltanto il cookie di sessione remoto.

## To-Do List sul database SQL

Ogni utente che effettua il login con `config.php` configurato si vede creare la
tabella `{uid}_todo` (uid numerico di ClasseViva, validato), con:

| Colonna | Tipo |
|:--|:--|
| `id` | INT UNSIGNED PK autoincrement |
| `title` | VARCHAR(500) |
| `description` | TEXT |
| `completed` | TINYINT(1), `completed_at` DATETIME |
| `priority` | TINYINT (0/1/2) |
| `due_date` | DATE |
| `source`, `source_id` | VARCHAR, 'manual' di default |
| `created_at`, `updated_at` | DATETIME |

I criteri di ordinamento (priorità decrescente, scadenze nulle per ultime, creazione
decrescente) e la validazione dei campi (`validated_todo()`) restano invariati.

Le credenziali SQL si compilano direttamente nelle chiavi `db_*` di `config.php`
sul server, fuori dalla repo: il file è tracciato con `db_*` null.

```php
// In config.php, sul server:
'db_driver' => 'mysql',
'db_host' => '...',
'db_port' => 3306,
'db_name' => '...',
'db_user' => '...',
'db_password' => '...',
```

Nessun segreto deve essere committato: se compare una credenziale in un file tracciato,
va rimossa prima del commit.

## Operazioni To-Do (layer SQL)

- `validated_todo()` valida i campi ammessi: `title`, `description`, `priority`
  (0/1/2), `due_date` (`YYYY-MM-DD`), `completed`.
- `sql_get_todos()` ordina per priorità decrescente, scadenza crescente con le nulle
  per ultime, creazione decrescente; filtro opzionale `completed`.
- `sql_update_todo()` aggiorna solo i campi presenti e imposta/azzera `completed_at`.
- `sql_delete_todo()` elimina solo i record della tabella dell'utente autenticato
  (ogni tabella è per-utente, quindi l'accesso è già isolato).

## Sessioni

`app_sessions` conserva il token opaco restituito al browser, il nome utente, gli
identificativi di ClasseViva, il cookie remoto e la scadenza (8 ore o 7 giorni con
«Ricordami» nella configurazione standard). Le nuove sessioni cifrano il cookie
remoto tramite Secretbox (XSalsa20-Poly1305). Il token locale è conservato in
chiaro. La chiave di cifratura è configurabile o viene generata nel percorso dati
dell'installazione. Le sessioni scadute vengono rimosse durante le operazioni di
pulizia in corrispondenza delle letture o creazioni di sessione.
