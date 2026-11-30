<div align="center">

![ClasseMorta Banner](https://raw.githubusercontent.com/il-mangia/ClasseMorta/main/Banner.png)

# 💀 ClasseMorta

**Un client alternativo, moderno e open source per il registro elettronico ClasseViva.**

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg?style=for-the-badge)](LICENSE)
[![Python](https://img.shields.io/badge/Python-3.10%2B-3776AB?style=for-the-badge&logo=python&logoColor=white)](https://www.python.org/)
[![Flask](https://img.shields.io/badge/Flask-Backend-000000?style=for-the-badge&logo=flask&logoColor=white)](https://flask.palletsprojects.com/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-UI-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-Interattività-8BC0D0?style=for-the-badge&logo=alpinedotjs&logoColor=white)](https://alpinejs.dev/)

[Obiettivo](#-obiettivo) • [Funzionalità](#-funzionalità) • [Stack Tecnologico](#-stack-tecnologico) • [Struttura](#-struttura-del-progetto) • [Avvio Rapido](#-avvio-rapido) • [API](#-api) • [Contribuire](#-contribuire)

</div>

---

> ## ⚠️ Disclaimer importante
> ClasseMorta è un progetto **amatoriale, non ufficiale e a scopo didattico**.
> **Non è affiliato, associato, autorizzato, approvato o sostenuto in alcun modo da Spaggiari S.p.A. (Gruppo Spaggiari Parma S.p.A.) o da ClasseViva.**
> Tutti i marchi citati appartengono ai rispettivi proprietari.
> L'uso di questo software è a proprio rischio e pericolo. Non ci assumiamo responsabilità per eventuali malfunzionamenti, perdita di dati o violazioni dei termini di servizio di ClasseViva.

---

## 🎯 Obiettivo

Creare un client web migliore di quello ufficiale, che dopo gli ultimi aggiornamenti ha smesso di funzionare come desiderano gli studenti.
ClasseMorta nasce per offrire:

- Un'interfaccia **veloce, pulita e moderna** (web dashboard)
- Accesso ai dati tramite le **API non ufficiali** della libreria [`Classeviva.py`](https://pypi.org/project/Classeviva.py/)
- **Funzioni extra** pensate dagli studenti per gli studenti (es. To-Do list locale)
- Nessuna modifica ai dati del registro: il client è **sola lettura** su ClasseViva

---

## ✨ Funzionalità

### 🔐 Autenticazione
- Login con le credenziali di ClasseViva (username e password)
- Sessione gestita lato server tramite la libreria `Classeviva.py`
- Cookie `cv_username` per mantenere l'accesso alle pagine protette
- Logout con pulizia della sessione

### 🏠 Dashboard (`/dashboard`)
- Riepilogo giornaliero con data e ora correnti
- Statistiche rapide: **voti questo mese**, **compiti in scadenza**, **eventi in agenda**, **circolari nuove**
- Sezione **Ultimi Voti** con accesso rapido alla pagina completa
- Sezione **Compiti in Scadenza**
- **To-Do List locale** integrata

### 📊 Pagina Voti (`/voti`)
- Elenco completo dei voti, ordinato dal più recente
- Selettore **anno scolastico** (ultimi 5 anni)
- Statistiche: numero voti, media, voto massimo e minimo
- **Media generale** con anello di progresso
- **Medie per periodo** (trimestre/quadrimestre/pentamestre, in base ai dati ClasseViva)
- **Pannello recupero**: materie con media inferiore a 6, con i punti mancanti per raggiungere il 7
- Colori dei voti in base al valore (< 5 rosso, 5–5.5 arancione, ≥ 6 verde)
- Layout responsive e **tema chiaro/scuro** persistente

### ✅ To-Do List locale
- Creazione task con titolo, descrizione, priorità (Bassa/Media/Alta) e scadenza
- Completamento task con toggle
- Filtri: Tutti / In corso / Completati
- Contatore task in sospeso ed eliminazione
- Persistenza su **SQLite** locale tramite SQLAlchemy 2.0

### 🎨 Interfaccia
- **Tailwind CSS** (via CDN) + **Alpine.js** per l'interattività
- Font **Inter**, design responsive mobile-first
- Tema chiaro/scuro con preferenza salvata in `localStorage`

---

## 🛠 Stack tecnologico

| Componente | Tecnologia |
|------------|------------|
| Backend API | **Flask** (Python 3.10+) |
| Libreria ClasseViva | [`Classeviva.py`](https://pypi.org/project/Classeviva.py/) |
| Frontend | HTML + **Tailwind CSS** + **Alpine.js** |
| Database locale | **SQLite** (To-Do list e preferenze) — **SQLAlchemy 2.0** |
| Server WSGI | Flask development server (**Gunicorn** per produzione) |

---

## 📁 Struttura del progetto

```text
ClasseMorta/
├── app/
│   ├── main.py                  # Entry point Flask e route API
│   ├── core/
│   │   ├── config.py            # Settings (pydantic-settings) e percorsi
│   │   ├── database.py          # Modelli SQLAlchemy e CRUD To-Do
│   │   ├── classeviva_client.py # Wrapper per Classeviva.py
│   │   └── exceptions.py        # Eccezioni applicative
│   ├── modules/                 # Spazio per moduli futuri
│   ├── static/                  # CSS, favicon, logo, banner
│   └── templates/
│       ├── base.html            # Layout comune (Tailwind, Alpine.js)
│       ├── login.html           # Pagina di login
│       ├── dashboard.html       # Dashboard principale
│       └── voti.html            # Pagina voti con medie e recupero
├── data/                        # Database SQLite locale (ignorato da git)
├── downloads/                   # File scaricati da ClasseViva (ignorato da git)
├── docs/
│   └── project.md               # Specifica completa del progetto
├── .env.example                 # Esempio di configurazione
├── requirements.txt
├── LICENSE
└── README.md
```

---

## 🚀 Avvio rapido

### Requisiti
- **Python 3.10+**
- `pip`

### Installazione

```bash
# 1. Clona il repository
git clone https://github.com/il-mangia/ClasseMorta.git
cd ClasseMorta

# 2. Crea e attiva un ambiente virtuale
python -m venv .venv

# Windows (PowerShell)
.venv\Scripts\Activate.ps1
# macOS / Linux
source .venv/bin/activate

# 3. Installa le dipendenze
pip install -r requirements.txt

# 4. Configura l'ambiente (opzionale in locale)
copy .env.example .env        # Windows
# cp .env.example .env        # macOS / Linux
```

### Avvio

```bash
python -m app.main
```

Il server sarà disponibile su **http://127.0.0.1:5000**.

> ⚠️ **Importante:** avvia l'app come modulo (`python -m app.main`), **non** con `python app/main.py`.
> Il secondo comando fallisce con `ModuleNotFoundError: No module named 'app'` perché rompe gli import del package.

Per fermare il server: `Ctrl+C`.

### Configurazione (`.env`)

Tutte le variabili sono opzionali: in assenza di `.env` vengono usati i valori di default in `app/core/config.py`.

| Variabile | Default | Descrizione |
|-----------|---------|-------------|
| `APP_NAME` | `ClasseMorta` | Nome dell'app |
| `APP_VERSION` | `0.1.0` | Versione mostrata da `/health` |
| `DEBUG` | `true` | Modalità debug di Flask |
| `SECRET_KEY` | `dev-secret-change-in-production` | Chiave segreta Flask (**da cambiare in produzione**) |
| `ACCESS_TOKEN_EXPIRE_MINUTES` | `10080` | Durata sessione (7 giorni) |
| `DATABASE_URL` | `sqlite+aiosqlite:///./data/classemorta.db` | Database locale |
| `CLASSEVIVA_TIMEOUT` | `30` | Timeout chiamate a ClasseViva (secondi) |
| `CLASSEVIVA_BASE_URL` | `https://web.spaggiari.eu` | Endpoint base ClasseViva |

---

## 🔌 API

| Endpoint | Metodo | Descrizione |
|----------|--------|-------------|
| `/` | GET | Redirect a login o dashboard |
| `/login` | GET | Pagina di login |
| `/dashboard` | GET | Dashboard principale (richiede login) |
| `/voti` | GET | Pagina voti completa (richiede login) |
| `/api/auth/login` | POST | Login con credenziali ClasseViva |
| `/api/auth/logout` | POST | Logout e pulizia sessione |
| `/api/todos` | GET | Lista To-Do (`?completed=true/false`) |
| `/api/todos` | POST | Crea un To-Do |
| `/api/todos/<id>` | PATCH | Aggiorna un To-Do |
| `/api/todos/<id>` | DELETE | Elimina un To-Do |
| `/api/classeviva/profile` | GET | Profilo utente |
| `/api/classeviva/grades` | GET | Voti (`?anno=YY`, es. `26`) |
| `/api/classeviva/homework` | GET | Compiti |
| `/api/classeviva/agenda` | GET | Agenda/eventi |
| `/api/classeviva/noticeboard` | GET | Circolari/bacheca |
| `/health` | GET | Health check (`status`, `app`, `version`, `backend`) |

Tutte le route `/api/classeviva/*` e `/api/todos/*` richiedono una sessione attiva (cookie `cv_username`).

---

## ⚠️ Note e limitazioni

- **Sessione ClasseViva in memoria:** la sessione della libreria `Classeviva.py` vive nel processo Python. Riavviando il server è necessario effettuare di nuovo il login.
- **Credenziali:** non vengono salvate su disco; sono usate solo per l'autenticazione verso ClasseViva.
- **Cookie `cv_username`:** non è firmato e serve solo a identificare l'utente nel database locale. Non usarlo in un ambiente pubblico senza adeguata protezione.
- **Client sola lettura:** ClasseMorta non modifica voti, compiti, assenze o altri dati del registro.
- **Progetto didattico:** non destinato alla produzione così com'è; per il deploy usa un server WSGI (es. Gunicorn) e cambia `SECRET_KEY`.

---

## 🗺 Roadmap

- [x] Dashboard con dati ClasseViva reali
- [x] Pagina voti con medie, periodi e pannello recupero
- [x] To-Do List locale
- [ ] Pagina compiti dedicata con filtri
- [ ] Pagina agenda/calendario
- [ ] Circolari con lettura del dettaglio
- [ ] Assenze, note e materiali didattici
- [ ] Sync opzionale dei compiti nella To-Do List

---

## 🤝 Contribuire

I contributi sono benvenuti! Per proporre una modifica:

1. Fai un **fork** del repository
2. Crea un branch descrittivo: `git checkout -b feature/nome-feature`
3. Committa le modifiche: `git commit -m "feat: descrizione"`
4. Pusha il branch: `git push origin feature/nome-feature`
5. Apri una **Pull Request**

Per bug o idee apri una **Issue** descrivendo passi per riprodurre il problema e comportamento atteso.

---

## 📄 Licenza

Distribuito sotto licenza **MIT**. Vedi il file [LICENSE](LICENSE) per i dettagli.
