# Database e persistenza

## Stato attuale (temporaneo)

Finché non sarà disponibile il database SQL esterno, ClasseMorta usa un file SQLite
locale in `data/classemorta.db`, gestito con PDO. La cartella `data/` è ignorata da Git
tranne i file esplicitamente whitelistati, quindi il database e le credenziali non
finiscono nel repository.

Tabelle create automaticamente all'avvio:

| Tabella | Contenuto |
|:--|:--|
| `users` | Utenti locali identificati dal codice fiscale/username ClasseViva |
| `todo_items` | Attività della To-Do List (titolo, priorità, scadenza, stato) |
| `user_preferences` | Preferenze utente (non ancora usate) |
| `cache_entries` | Cache generica (non ancora usata) |
| `app_sessions` | Sessioni opache: token, utente, uid/cookie ClasseViva, scadenza |
| `login_attempts` | Contatori per il throttling del login |

Le credenziali ClasseViva **non** vengono mai scritte su disco: restano in memoria solo
durante la chiamata di login; nel database va soltanto il cookie di sessione remoto.

## Migrazione al SQL esterno

La To-Do List e le sessioni devono passare a un database SQL fornito a parte. Le
credenziali andranno in `config.local.php` (già ignorato da Git), creato come array
di override letto da `config.php`:

```php
<?php
return [
    'db_driver' => 'mysql',
    'db_host' => '...',
    'db_port' => 3306,
    'db_name' => '...',
    'db_user' => '...',
    'db_password' => '...',
];
```

Stato: **in attesa delle credenziali**. Il codice attuale non legge ancora queste
chiavi; la persistenza resta locale finché la migrazione non viene completata.
Nessun segreto deve essere committato: se compare una credenziale in un file tracciato,
va rimossa prima del commit.

## Operazioni To-Do

- `validated_todo()` valida i campi ammessi: `title`, `description`, `priority`
  (0/1/2), `due_date` (`YYYY-MM-DD`), `completed`.
- `get_todos()` ordina per priorità decrescente, scadenza crescente con le nulle per
  ultime, creazione decrescente; filtro opzionale `completed`.
- `update_todo()` aggiorna solo i campi presenti e imposta/azzera `completed_at`.
- `delete_todo()` elimina solo i record appartenenti all'utente autenticato.

## Sessioni

`app_sessions` conserva il token opaco restituito al browser, lo username, lo uid
numerico di ClasseViva, il relativo cookie `PHPSESSID` e la scadenza (8 ore, 7 giorni
con «Ricordami»). Le sessioni scadute vengono eliminate in occasione delle letture.
