# ClasseMorta — Project Documentation

> **Documentazione tecnica e specifiche del progetto**

| Proprietà | Valore |
|:--|:--|
| Progetto | ClasseMorta |
| Versione | `0.3 - BTR Graphics` |
| Tipologia | Client Web non ufficiale per ClasseViva |
| Backend | Flask · Python 3.10+ |
| Frontend | Jinja2 · Tailwind CSS · Alpine.js |
| Database | SQLite · SQLAlchemy 2.0 |
| Stato | MVP implementato · Sviluppo attivo |

---

## Indice

1. [Visione e obiettivi](#1--visione-e-obiettivi)
2. [Funzionalità](#2--funzionalità)
3. [Architettura del progetto](#3--architettura-del-progetto)
4. [Stack tecnologico](#4--stack-tecnologico)
5. [API e routing](#5--api-e-routing)
6. [Database e gestione dei dati](#6--database-e-gestione-dei-dati)
7. [Sicurezza e privacy](#7--sicurezza-e-privacy)
8. [Installazione e avvio](#8--installazione-e-avvio)
9. [Criteri di sviluppo](#9--criteri-di-sviluppo)
10. [Roadmap](#10--roadmap)
11. [Stato dello sviluppo](#11--stato-dello-sviluppo)
12. [Prossimi interventi](#12--prossimi-interventi)

---

## 1. 🎯 Visione e obiettivi

ClasseMorta nasce con l'obiettivo di sviluppare un client alternativo per consultare le informazioni disponibili nel registro elettronico ClasseViva.

Il progetto punta a offrire un'esperienza d'uso più moderna, intuitiva e personalizzabile, mantenendo un'architettura modulare che consenta di aggiungere progressivamente nuove funzionalità.

### 1.1 Filosofia del progetto

Lo sviluppo si basa su alcuni principi fondamentali:

- **Esperienza utente:** interfaccia pulita, moderna e responsive.
- **Modularità:** ogni funzionalità deve essere sviluppata in modo indipendente e riutilizzabile.
- **Separazione delle responsabilità:** distinzione tra backend, frontend, accesso ai dati e logica applicativa.
- **Affidabilità:** gestione degli errori, validazione dei dati e comportamento prevedibile.
- **Privacy:** conservazione locale dei soli dati necessari.
- **Sola lettura:** nessuna modifica ai dati presenti su ClasseViva.

### 1.2 Ambito del progetto

La prima versione, denominata **MVP (Minimum Viable Product)**, è una web dashboard sviluppata con Flask.

Comprende:

- Autenticazione tramite credenziali ClasseViva.
- Dashboard principale.
- Integrazione con le API della libreria `Classeviva.py`.
- To-Do List locale con persistenza SQLite.
- Struttura predisposta per l'espansione dei moduli scolastici.

> **Nota:** ClasseMorta è un progetto indipendente, amatoriale e a scopo didattico. Non è affiliato, autorizzato o sostenuto da Spaggiari S.p.A. o ClasseViva. L'interazione con il registro avviene in sola lettura.

---

## 2. ✨ Funzionalità

Questa sezione descrive le funzionalità previste e implementate nell'MVP.

### 2.1 Autenticazione

Il sistema di autenticazione consente di accedere all'applicazione utilizzando le credenziali di ClasseViva.

Funzionalità:

- Login tramite username e password.
- Autenticazione attraverso `Classeviva.py`.
- Gestione della sessione tramite cookie `cv_username`.
- Protezione delle pagine riservate.
- Logout e pulizia della sessione.
- Reindirizzamento automatico tra login e dashboard.

### 2.2 Dashboard

La dashboard rappresenta il punto di accesso principale alle funzionalità dell'applicazione.

Componenti previsti:

- Riepilogo delle informazioni scolastiche.
- Statistiche relative ai voti.
- Compiti in scadenza.
- Informazioni sulle assenze.
- Nuove circolari.
- Voti recenti.
- To-Do List locale.

Le informazioni scolastiche devono essere recuperate direttamente da ClasseViva, evitando dati statici o duplicazioni non necessarie.

### 2.3 To-Do List locale

La To-Do List è una funzionalità indipendente dal registro elettronico, pensata per aiutare gli studenti nella gestione delle attività.

**Funzionalità implementate:**

| Operazione | Descrizione |
|:--|:--|
| Create | Creazione di un'attività |
| Read | Visualizzazione delle attività |
| Update | Modifica e completamento |
| Delete | Eliminazione di un'attività |

Ogni attività prevede:

- Titolo.
- Descrizione.
- Priorità: bassa, media o alta.
- Data di scadenza.
- Stato di completamento.
- Data di creazione.

**Filtri disponibili:**

- Tutti.
- In corso.
- Completati.

**Ordinamento delle attività:**

1. Priorità decrescente.
2. Scadenza crescente.
3. Data di creazione decrescente.

**Persistenza:** database SQLite locale gestito tramite SQLAlchemy 2.0.

---

## 3. 🏗 Architettura del progetto

ClasseMorta utilizza un'architettura basata su Flask, con separazione tra configurazione, logica applicativa, accesso ai dati e presentazione.

### 3.1 Struttura delle directory

```text
ClasseMorta/
│
├── app/
│   │
│   ├── main.py                  # Entry point Flask e routing
│   │
│   ├── core/
│   │   ├── config.py            # Configurazione applicazione
│   │   ├── database.py          # Modelli SQLAlchemy e operazioni CRUD
│   │   ├── classeviva_client.py # Wrapper della libreria Classeviva.py
│   │   └── exceptions.py        # Eccezioni personalizzate
│   │
│   ├── modules/                 # Spazio per moduli futuri
│   │
│   ├── templates/
│   │   ├── base.html            # Layout condiviso
│   │   ├── login.html           # Pagina di autenticazione
│   │   └── dashboard.html       # Dashboard e To-Do List
│   │
│   └── static/
│       └── styles.css           # Stili CSS personalizzati
│
├── docs/
│   └── project.md               # Documentazione tecnica
│
├── data/
│   └── classemorta.db           # Database SQLite (gitignored)
│
├── downloads/                   # Directory per allegati
│
├── requirements.txt             # Dipendenze Python
├── .env.example                 # Configurazione di esempio
├── .gitignore
├── LICENSE
├── SECURITY.md
└── README.md
```

### 3.2 Responsabilità dei componenti

| Componente | Responsabilità |
|:--|:--|
| `main.py` | Inizializzazione Flask, pagine e API |
| `config.py` | Impostazioni e configurazione dell'ambiente |
| `database.py` | Modelli, connessione SQLite e operazioni CRUD |
| `classeviva_client.py` | Comunicazione con ClasseViva |
| `exceptions.py` | Gestione delle eccezioni applicative |
| `templates/` | Interfaccia HTML tramite Jinja2 |
| `static/` | Risorse statiche e CSS |
| `modules/` | Estensioni e funzionalità future |

### 3.3 Flusso di comunicazione

Il flusso generale dell'applicazione è il seguente:

```text
           UTENTE
              │
              ▼
       Browser Web
              │
              ▼
       Flask Application
              │
       ┌──────┴──────┐
       │             │
       ▼             ▼
  Templates       API Routes
       │             │
       │       ┌─────┴─────┐
       │       │           │
       │       ▼           ▼
       │   Database    ClasseViva
       │   SQLite      Client
       │                   │
       │                   ▼
       │             ClasseViva API
       │
       └──────┬──────┘
              │
              ▼
        Risposta HTTP
              │
              ▼
         Browser Web
```

Il backend gestisce le richieste, recupera i dati necessari e restituisce le risposte al frontend.

La comunicazione con ClasseViva è demandata al wrapper `classeviva_client.py`, evitando di distribuire la logica di integrazione tra le diverse pagine dell'applicazione.

---

## 4. 🛠 Stack tecnologico

| Componente | Tecnologia | Ruolo |
|:--|:--|:--|
| Lingu