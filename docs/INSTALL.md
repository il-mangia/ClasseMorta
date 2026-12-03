# ClasseMorta — Installazione e avvio

> **Documentazione completa per l'installazione locale del progetto.**

## Requisiti

- Python 3.10+
- pip
- virtualenv (opzionale ma raccomandato)

## Procedura di installazione

### 1. Clona il repository

```bash
git clone https://github.com/il-mangia/ClasseMorta.git
cd ClasseMorta
```

### 2. Crea e attiva l'ambiente virtuale

```bash
# Crea l'ambiente virtuale
python -m venv venv

# Attivalo (Linux/macOS)
source venv/bin/activate

# Attivalo (Windows)
venv\Scripts\activate
```

### 3. Installa le dipendenze

```bash
pip install -r requirements.txt
```

### 4. Configura le variabili d'ambiente

Copia il file di esempio e modifica le variabili necessarie:

```bash
cp .env.example .env
```

**Variabili principali da configurare:**

| Variabile | Descrizione | Default |
|:--|:--|:--|
| `APP_NAME` | Nome dell'applicazione | `ClasseMorta` |
| `APP_VERSION` | Versione | `0.1.0` |
| `DEBUG` | Modalità debug | `True` (per sviluppo) |
| `SECRET_KEY` | Chiave segreta (usata per cookie) | `dev-secret-change-in-production` (cambiare in produzione) |
| `DATABASE_URL` | URL database SQLite | `sqlite+aiosqlite:///./data/classemorta.db` |
| `CLASSEVIVA_TIMEOUT` | Timeout chiamate ClasseViva (secondi) | `30` |
| `CLASSEVIVA_BASE_URL` | URL base ClasseViva | `https://web.spaggiari.eu` |

> **Nota:** Non modificare `SECRET_KEY` se non hai compreso le implicazioni. Il valore di default è solo per sviluppo.

### 5. Avvia l'applicazione

```bash
python -m app.main
```

L'applicazione sarà disponibile all'indirizzo `http://127.0.0.1:5000`.

## Avvio in produzione (consigliato)

Per un deploy in produzione, segui questi passaggi:

1. **Usa Gunicorn** come server WSGI:
   ```bash
   gunicorn -w 4 -b 0.0.0.0:8000 app.main:app
   ```

2. **Configura un proxy inverso** (Nginx, Apache) per gestire HTTPS e il bilanciamento del carico.

3. **Imposta le variabili d'ambiente in modo sicuro**:
   - `DEBUG=False`
   - `SECRET_KEY` generata casualmente (es. con `openssl rand -hex 32`)
   - `DATABASE_URL` punta a un database persistente (es. PostgreSQL invece di SQLite)

4. **Gestisci il ciclo di vita** con un processo manager (systemd, supervisor, ecc.).

## Verifica dell'installazione

1. Visita `http://127.0.0.1:5000` nel browser.
2. Dovresti vedere la pagina di login.
3. Prova a loggare con credenziali ClasseViva valide.
4. Dopo il login, dovresti vedere la dashboard principale.

## Debug

- Per abilitare il debug, imposta `DEBUG=True` nel file `.env`.
- I log di Flask vengono stampati sulla console.
- Per risolvere problemi di connessione a ClasseViva, controlla:
  - Connessione a internet
  - Credenziali ClasseViva valide
  - Timeout impostato correttamente (`CLASSEVIVA_TIMEOUT`)

## Estensione del progetto

Il progetto è strutturato per essere facilmente estensibile:
- Aggiungi nuovi moduli nella cartella `app/modules/`.
- Estendi le API in `app/core/` se necessario.
- Usa le cartelle `templates/` per nuove pagine HTML.
- Personalizza gli stili in `app/static/styles.css`.

---