 <div align="center">

![ClasseMorta Banner](https://raw.githubusercontent.com/il-mangia/ClasseMorta/main/Banner.png)

# ClasseMorta

### Il registro elettronico, finalmente come dovrebbe essere.

Un client web alternativo, moderno e open source per **ClasseViva**.  
Progettato dagli studenti, per gli studenti.

<br>

[![License](https://img.shields.io/badge/License-MIT-8b5cf6?style=flat-square)](LICENSE)
[![Python](https://img.shields.io/badge/Python-3.10%2B-3776AB?style=flat-square&logo=python&logoColor=white)](https://www.python.org/)
[![Flask](https://img.shields.io/badge/Flask-Backend-000000?style=flat-square&logo=flask)](https://flask.palletsprojects.com/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-UI-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-Frontend-8BC0D0?style=flat-square&logo=alpinedotjs)](https://alpinejs.dev/)

<br>

[Funzionalità](#-funzionalità) · [Tecnologie](#-tecnologie) · [Installazione](#-installazione) · [API](#-api) · [Roadmap](#-roadmap) · [Contribuire](#-contribuire)

</div>

---

> [!WARNING]
> **Disclaimer**
>
> ClasseMorta è un progetto indipendente, amatoriale e a scopo didattico. Non è affiliato, associato, autorizzato, approvato o sostenuto da Spaggiari S.p.A. (Gruppo Spaggiari Parma S.p.A.) né da ClasseViva.
>
> Tutti i marchi citati appartengono ai rispettivi proprietari.
>
> L'utilizzo del software avviene sotto la propria responsabilità. Gli sviluppatori non si assumono responsabilità per eventuali malfunzionamenti, perdite di dati o violazioni dei termini di servizio di ClasseViva.

## Il progetto

ClasseMorta nasce da un'esigenza semplice: avere un registro elettronico più piacevole da utilizzare.

Dopo gli ultimi aggiornamenti della piattaforma ufficiale, è nata l'idea di sviluppare un client alternativo che mettesse al centro l'esperienza degli studenti.

L'obiettivo è offrire un'interfaccia moderna, veloce e intuitiva, senza rinunciare alle informazioni già disponibili su ClasseViva.

**I principi del progetto:**

- **Semplicità:** un'interfaccia pulita, senza elementi superflui.
- **Controllo:** voti, compiti, agenda e circolari in un unico ambiente.
- **Personalizzazione:** funzionalità aggiuntive pensate per le esigenze quotidiane degli studenti.
- **Trasparenza:** codice open source e funzionamento verificabile.
- **Sola lettura:** nessuna modifica ai dati presenti sul registro ufficiale.

## ✨ Funzionalità

### 🏠 Dashboard

Una panoramica delle informazioni scolastiche più importanti, direttamente dalla schermata principale.

- Riepilogo giornaliero con data e ora correnti.
- Statistiche rapide su voti del mese, compiti in scadenza, eventi e nuove circolari.
- Sezione dedicata agli ultimi voti.
- Compiti in scadenza.
- To-Do List integrata.

### 📊 Gestione dei voti

Tieni sotto controllo il tuo andamento scolastico attraverso una pagina dedicata.

- Elenco completo dei voti, dal più recente.
- Selezione dell'anno scolastico (ultimi 5 anni).
- Statistiche generali: numero di voti, media, voto massimo e minimo.
- Media complessiva con indicatore grafico.
- Medie suddivise per periodo scolastico.
- Pannello recupero per individuare le materie con media inferiore a 6 e calcolare i punti mancanti per raggiungere il 7.
- Colori dinamici per distinguere i voti:
  - 🔴 Inferiori a 5
  - 🟠 Da 5 a 5,5
  - 🟢 Da 6 in su

### ✅ To-Do List

Non perdere di vista i tuoi impegni scolastici.

La lista delle attività è indipendente da ClasseViva e viene salvata localmente nel database dell'applicazione.

- Creazione di attività con titolo e descrizione.
- Gestione delle priorità: bassa, media e alta.
- Scadenze personalizzate.
- Completamento delle attività.
- Filtri per attività totali, in corso e completate.
- Contatore delle attività ancora da svolgere.
- Eliminazione delle attività.

### 🔐 Autenticazione

- Accesso tramite le credenziali ClasseViva.
- Gestione della sessione lato server attraverso `Classeviva.py`.
- Cookie `cv_username` per identificare l'utente nelle pagine protette.
- Logout con pulizia della sessione.

### 🎨 Interfaccia

Un'esperienza progettata per essere utilizzata su qualsiasi dispositivo.

- Design responsive e mobile-first.
- Tailwind CSS per lo stile.
- Alpine.js per l'interattività.
- Font Inter.
- Tema chiaro e scuro.
- Preferenza del tema salvata in `localStorage`.

---

## 🛠 Tecnologie

ClasseMorta utilizza uno stack leggero e moderno, separando la gestione dei dati dalla presentazione dell'interfaccia.

| Livello | Tecnologia | Utilizzo |
|:--|:--|:--|
| Backend | Python 3.10+ | Linguaggio principale |
| Web framework | Flask | Routing e API |
| Integrazione | Classeviva.py | Comunicazione con ClasseViva |
| Frontend | HTML | Struttura delle pagine |
| CSS | Tailwind CSS | Interfaccia grafica |
| JavaScript | Alpine.js | Interattività |
| Database | SQLite | Archiviazione locale |
| ORM | SQLAlchemy 2.0 | Gestione del database |
| Server | Flask / Gunicorn | Esecuzione dell'applicazione |

## 📂 Struttura del progetto

```text
ClasseMorta/
│
├── app/
│   ├── main.py
│   │
│   ├── core/
│   │   ├── config.py
│   │   ├── database.py
│   │   ├── classeviva_client.py
│   │   └── exceptions.py
│   │
│   ├── modules/
│   │
│   ├── static/
│   │
│   └── templates/
│       ├── base.html
│       ├── login.html
│       ├── dashboard.html
│       └── voti.html
│
├── data/                 # Database SQLite (ignorato da Git)
├── downloads/            # File scaricati (ignorato da Git)
├── docs/
│   └── project.md        # Specifica del progetto
│
├── .env.example
├── requirements.txt
├── LICENSE
└── README.md
```

## 🚀 Installazione

### Requisiti

Prima di iniziare, assicurati di avere installato:

- Python **3.10 o superiore**
- `pip`

### 1. Clona il repository

```bash
git clone https://github.com/il-mangia/ClasseMorta.git
cd ClasseMorta
```

### 2. Crea un ambiente virtuale

```bash
python -m venv .venv
```

Attivalo in base al tuo sistema operativo:

**Windows (PowerShell)**

```powershell
.venv\Scripts\Activate.ps1
```

**Linux / macOS**

```bash
source .venv/bin/activate
```

### 3. Installa le dipendenze

```bash
pip install -r requirements.txt
```

### 4. Configura l'ambiente

Crea il file `.env` partendo dal modello fornito:

**Windows**

```powershell
copy .env.example .env
```

**Linux / macOS**

```bash
cp .env.example .env
```

La configurazione è facoltativa per l'esecuzione locale: in assenza del file `.env` vengono utilizzati i valori predefiniti definiti in `app/core/config.py`.

### 5. Avvia ClasseMorta

```bash
python -m app.main
```

<details>
<summary><strong>⚠️ Nota importante sull'avvio</strong></summary>

L'applicazione deve essere avviata come modulo Python:

```bash
python -m app.main
```

Non utilizzare:

```bash
python app/main.py
```

Il secondo comando può generare `ModuleNotFoundError: No module named 'app'`, a causa della risoluzione degli import del package.

</details>

Una volta avviato il server, apri il browser all'indirizzo:

**http://127.0.0.1:5000**

Per arrestare l'applicazione, premi `Ctrl+C` nel terminale.

## ⚙️ Configurazione

Le impostazioni dell'applicazione possono essere personalizzate tramite il file `.env`.

| Variabile | Valore predefinito | Descrizione |
|:--|:--|:--|
| `APP_NAME` | `ClasseMorta` | Nome dell'applicazione |
| `APP_VERSION` | `0.1.0` | Versione mostrata da `/health` |
| `DEBUG` | `true` | Modalità debug di Flask |
| `SECRET_KEY` | `dev-secret-change-in-production` | Chiave segreta Flask |
| `ACCESS_TOKEN_EXPIRE_MINUTES` | `10080` | Durata della sessione (7 giorni) |
| `DATABASE_URL` | `sqlite+aiosqlite:///./data/classemorta.db` | Percorso del database |
| `CLASSEVIVA_TIMEOUT` | `30` | Timeout delle richieste (secondi) |
| `CLASSEVIVA_BASE_URL` | `https://web.spaggiari.eu` | Endpoint base ClasseViva |

> [!IMPORTANT]
> Prima di utilizzare ClasseMorta in un ambiente di produzione, modifica `SECRET_KEY` con una chiave sicura e non utilizzare la modalità debug.

## 🔌 API

ClasseMorta espone una serie di endpoint REST per gestire l'autenticazione, i dati scolastici e le attività personali.

| Endpoint | Metodo | Descrizione |
|:--|:--:|:--|
| `/` | GET | Redirect a login o dashboard |
| `/login` | GET | Pagina di accesso |
| `/dashboard` | GET | Dashboard principale |
| `/voti` | GET | Pagina dei voti |
| `/api/auth/login` | POST | Autenticazione |
| `/api/auth/logout` | POST | Logout |
| `/api/todos` | GET | Recupera le attività (`?completed=true/false`) |
| `/api/todos` | POST | Crea un'attività |
| `/api/todos/<id>` | PATCH | Aggiorna un'attività |
| `/api/todos/<id>` | DELETE | Elimina un'attività |
| `/api/classeviva/profile` | GET | Profilo utente |
| `/api/classeviva/grades` | GET | Voti (`?anno=YY`, es. `26`) |
| `/api/classeviva/homework` | GET | Compiti |
| `/api/classeviva/agenda` | GET | Agenda ed eventi |
| `/api/classeviva/noticeboard` | GET | Circolari e bacheca |
| `/health` | GET | Stato dell'applicazione |

Gli endpoint `/dashboard`, `/voti` e tutte le route `/api/classeviva/*` e `/api/todos/*` richiedono una sessione attiva.

L'autenticazione viene identificata attraverso il cookie `cv_username`.

## 🔒 Sicurezza e limitazioni

Alcuni aspetti del funzionamento attuale sono importanti da conoscere.

| Aspetto | Comportamento |
|:--|:--|
| Sessione ClasseViva | Conservata in memoria nel processo Python |
| Riavvio del server | Richiede un nuovo login |
| Credenziali | Non vengono salvate su disco |
| Cookie `cv_username` | Non firmato; utilizzato per identificare l'utente nel database locale |
| Dati ClasseViva | Accesso in sola lettura |
| Database locale | SQLite per le funzionalità dell'applicazione |

**Attenzione:** il cookie `cv_username` non è firmato. L'applicazione, nello stato attuale, non deve essere esposta pubblicamente senza un'adeguata revisione delle misure di sicurezza.

Per un eventuale deploy è necessario utilizzare un server WSGI, ad esempio Gunicorn, e configurare correttamente le impostazioni di sicurezza.

## 🗺 Roadmap

Il progetto è in continua evoluzione. Ecco le funzionalità già implementate e quelle previste.

### Implementato

- [x] Dashboard con dati reali di ClasseViva
- [x] Pagina voti con statistiche e medie
- [x] Suddivisione delle medie per periodo
- [x] Pannello recupero
- [x] To-Do List locale
- [x] Tema chiaro e scuro

### In sviluppo / Pianificato

- [ ] Pagina compiti dedicata con filtri
- [ ] Pagina agenda e calendario
- [ ] Visualizzazione dettagliata delle circolari
- [ ] Gestione di assenze e note
- [ ] Accesso ai materiali didattici
- [ ] Sincronizzazione opzionale dei compiti con la To-Do List

## 🤝 Contribuire

ClasseMorta è un progetto open source e i contributi sono benvenuti!

Se hai un'idea, hai individuato un bug o vuoi migliorare il progetto, puoi contribuire attraverso una Pull Request.

1. Effettua un fork del repository.
2. Crea un branch dedicato:

   ```bash
   git checkout -b feature/nome-feature
   ```

3. Registra le modifiche:

   ```bash
   git commit -m "feat: descrizione"
   ```

4. Pubblica il branch:

   ```bash
   git push origin feature/nome-feature
   ```

5. Apri una Pull Request.

Per segnalare problemi o proporre nuove funzionalità, puoi aprire una Issue descrivendo il problema, i passaggi per riprodurlo e il comportamento atteso.

## 📄 Licenza

ClasseMorta è distribuito sotto licenza **MIT**.

Consulta il file [LICENSE](LICENSE) per conoscere i termini di utilizzo e distribuzione.

---

<div align="center">

**💀 ClasseMorta**

*Il registro elettronico, senza il peso del registro elettronico.*

Open source · Made for students

</div>