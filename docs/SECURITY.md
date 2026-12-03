# ClasseMorta — Sicurezza e privacy

> **Documentazione sulle pratiche di sicurezza, privacy e limitazioni del progetto.**

## Indice

1. [Principi di sicurezza](#1-principi-di-sicurezza)
2. [Sola lettura](#2-sola-lettura)
3. [Autenticazione e sessione](#3-autenticazione-e-sessione)
4. [Credenziali](#4-credenziali)
5. [Dati locali](#5-dati-locali)
6. [Variabili sensibili](#6-variabili-sensibili)
7. [Raccomandazioni per la produzione](#7-raccomandazioni-per-la-produzione)
8. [Limitazioni note](#8-limitazioni-note)
9. [Disclaimer](#9-disclaimer)

---

## 1. Principi di sicurezza

ClasseMorta è sviluppata secondo i seguenti principi di sicurezza:

- **Sola lettura:** ClasseMorta interagisce con ClasseViva esclusivamente in lettura; non modifica alcun dato sul registro elettronico.
- **Minimizzazione dei dati:** sono conservati localmente solo i dati strettamente necessari al funzionamento dell'applicazione.
- **Separazione delle responsabilità:** il codice di integrazione con ClasseViva è centralizzato in un unico wrapper (`classeviva_client.py`).
- **Gestione errori centralizzata:** le eccezioni sono catturate e trasformate in risposte sicure (non vengono esposti dettagli interni all'utente).

---

## 2. Sola lettura

ClasseMorta è un client **non ufficiale e in sola lettura** per il registro elettronico ClasseViva:

- Non vengono effettuate operazioni di scrittura su ClasseViva.
- Non vengono modificate voti, assenze, compiti o altri dati sul server di ClasseViva.
- Tutte le chiamate alla API ClasseViva sono in modalità GET (sola lettura).

---

## 3. Autenticazione e sessione

### 3.1 Cookie di sessione

Dopo un login riuscito, viene impostato il cookie `cv_username`:

| Proprietà | Valore |
|:--|:--|
| Nome | `cv_username` |
| Durata | 30 giorni (`max_age=86400*30`) |
| SameSite | `Lax` |
| Secure | No (solo in sviluppo) |
| HttpOnly | No |

Il cookie contiene il nome utente e consente di mantenere la sessione attiva tra le richieste HTTP.

### 3.2 Sessione in memoria

L'istanza `Utente` di Classeviva.py viene memorizzata in memoria nel wrapper `ClasseVivaClient`:

- La sessione ClasseViva vive solo in memoria RAM del server.
- Un riavvio del server o del processo comporta la perdita della sessione: l'utente deve eseguire nuovamente il login.
- Le credenziali non vengono salvate per recuperare automaticamente la sessione.

### 3.3 Controllo autenticazione

Ogni pagina riservata e endpoint API verifica la presenza del cookie `cv_username`. In mancanza:

- Le pagine HTML reindirizzano a `/login`.
- Gli endpoint API restituiscono `401 Non autenticato`.

---

## 4. Credenziali

- Username e password vengono inviati a Classeviva.py solo al momento del login.
- **Le credenziali non vengono mai salvate su disco né nel database SQLite locale.**
- Non sono implementate funzionalità di "ricorda credenziali" o login automatico.
- La variabile `SECRET_KEY` è usata per la configurazione Flask ma non per firmare il cookie `cv_username` nella versione attuale.

---

## 5. Dati locali

I dati conservati nel database SQLite locale (`data/classemorta.db`) sono:

| Dati | Descrizione |
|:--|:--|
| `User` | Utenti dell'applicazione (creati al primo login su ClasseViva) |
| `TodoItem` | Attività della To-Do List locale (indipendente da ClasseViva) |
| `UserPreference` | Preferenze utente (chiave/valore) |
| `CacheEntry` | Entries di cache con scadenza (se utilizzati) |

Le credenziali ClasseViva **non** rientrano tra i dati locali conservati.

---

## 6. Variabili sensibili

| Variabile | Default | Nota |
|:--|:--|:--|
| `SECRET_KEY` | `dev-secret-change-in-production` | Cambiare obbligatoriamente in produzione |
| `DATABASE_URL` | `sqlite+aiosqlite:///./data/classemorta.db` | Non contiene credenziali esplicite |
| `CLASSEVIVA_BASE_URL` | `https://web.spaggiari.eu` | URL pubblico di ClasseViva |

---

## 7. Raccomandazioni per la produzione

Per un deploy in produzione sicura, si consiglia:

1. **Cambia `SECRET_KEY`**: usa una chiave segreta lunga e casuale (es. `openssl rand -hex 32`).
2. **Imposta `DEBUG=False`**: per evitare l'esposizione di dettagli interni agli utenti.
3. **Usa HTTPS**: servire l'applicazione tramite TLS per proteggere il traffico e i cookie.
4. **Aggiungi `Secure` al cookie `cv_username`**: garantisci che il cookie sia inviato solo su connessioni HTTPS.
5. **Aggiungi `HttpOnly` al cookie**: impedisci l'accesso al cookie da JavaScript lato client.
6. **Usa un database produzione**: preferisci PostgreSQL o MySQL invece di SQLite per carichi di lavoro maggiori.
7. **Proteggi il database**: il file `data/classemorta.db` è incluso in `.gitignore`; assicurati che non venga pubblicato accidentalmente.

---

## 8. Limitazioni note

- Il cookie `cv_username` non è firmato crittograficamente nella versione attuale.
- La sessione ClasseViva è persa al riavvio del server.
- Non è implementata l'autenticazione a due fattori (2FA).
- Non è implementato il recupero password.
- I dati ClasseViva non sono crittografati in transito oltre al TLS fornito da ClasseViva stessa.

---

## 9. Disclaimer

ClasseMorta è un progetto indipendente, amatoriale e a scopo didattico. **Non è affiliata, autorizzata o sostenuta da Spaggiari S.p.A. o ClasseViva.**

L'interazione con il registro avviene in sola lettura. Gli autori del progetto non sono responsabili di alcun uso improprio dell'applicazione o di conseguenze derivanti dall'accesso non autorizzato alle credenziali ClasseViva.