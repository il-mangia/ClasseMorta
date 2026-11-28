# ClasseMorta

**Client Web non ufficiale per ClasseViva**  
**Versione del progetto:** 0.1 — MVP Web Dashboard  
**Interfaccia attuale:** Web Dashboard (Flask + Tailwind CSS + Alpine.js)  
**Obiettivo futuro:** Espansione moduli (voti, agenda, compiti, circolari, documenti, ecc.)

---

## 1. Visione del progetto

ClasseMorta nasce per offrire un client alternativo e moderno per consultare le informazioni disponibili nel registro elettronico ClasseViva.

L'MVP attuale è una **web dashboard** che include:
- Login con credenziali ClasseViva
- Dashboard con statistiche di base
- **To-Do list locale** (funzione extra per studenti: add/complete/priority/due date/filter/delete)
- Architettura pronta per espansione a voti, agenda, compiti, circolari, documenti

> ClasseMorta è un progetto indipendente, **amatoriale e a scopo didattico**: non è affiliato a Spaggiari o a ClasseViva.  
> Il client è **sola lettura** su ClasseViva — nessuna modifica ai dati del registro.

---

## 2. Funzionalità MVP (v0.1)

### 2.1 Autenticazione
- Login con username/password (credenziali ClasseViva)
- Gestione sessione via cookie (`cv_username`)
- Logout e pulizia sessione
- Reindirizzamento automatico login → dashboard

### 2.2 Dashboard
- Card statistiche (media voti, compiti, assenze, circolari - placeholder)
- Sezione voti recenti (placeholder)
- Sezione compiti in scadenza (placeholder)
- **To-Do List locale completa** (vedi sotto)

### 2.3 To-Do List Locale (Funzione Extra)
- **Creazione** task con titolo, descrizione, priorità (Bassa/Media/Alta), scadenza
- **Completamento** task con toggle checkbox
- **Filtri**: Tutti / In corso / Completati
- **Contatore** task in sospeso
- **Eliminazione** task
- **Persistenza** SQLite locale (SQLAlchemy 2.0)
- **Ordinamento**: priorità ↓, scadenza ↑, data creazione ↓

### 2.4 API Endpoints Implementati
| Endpoint | Metodo | Descrizione |
|----------|--------|-------------|
| `/` | GET | Redirect a login o dashboard |
| `/login` | GET | Pagina login |
| `/dashboard` | GET | Dashboard principale (richiede auth) |
| `/api/auth/login` | POST | Login credenziali |
| `/api/auth/logout` | POST | Logout |
| `/api/todos` | GET | Lista To-Do (filtro `?completed=true/false`) |
| `/api/todos` | POST | Crea nuovo To-Do |
| `/api/todos/<id>` | PATCH | Aggiorna To-Do |
| `/api/todos/<id>` | DELETE | Elimina To-Do |
| `/api/classeviva/profile` | GET | Profilo utente (richiede sessione CV attiva) |
| `/api/classeviva/grades` | GET | Voti (richiede sessione CV attiva) |
| `/api/classeviva/homework` | GET | Compiti (richiede sessione CV attiva) |
| `/api/classeviva/agenda` | GET | Agenda (richiede sessione CV attiva) |
| `/api/classeviva/noticeboard` | GET | Circolari (richiede sessione CV attiva) |
| `/health` | GET | Health check |

---

## 3. Funzioni future (Roadmap)

### v0.2 - Dati ClasseViva reali su Dashboard
- [ ] Integrazione voti reali nella dashboard
- [ ] Compiti da ClasseViva con sync opzionale a To-Do locale
- [ ] Agenda/calendario eventi
- [ ] Circolari/bacheca con lettura dettaglio

### v0.3 - Pagine dedicate per sezione
- [ ] `/grades` - Voti completi con filtri, medie, statistiche
- [ ] `/homework` - Compiti con filtri materia/data
- [ ] `/agenda` - Calendario eventi
- [ ] `/noticeboard` - Circolari con ricerca e download allegati
- [ ] `/didactics` - Materiali didattici
- [ ] `/absences` - Assenze, ritardi, uscite
- [ ] `/documents` - Documenti, pagelle

### v0.4 - Funzioni avanzate
- [ ] Cache locale intelligente (ridurre richieste API)
- [ ] Export dati (JSON/CSV)
- [ ] Notifiche/scadenze (Service Worker / PWA)
- [ ] Tema scuro/chiaro persistente
- [ ] Impostazioni utente

### v1.0 - Stabilizzazione
- [ ] Test end-to-end
- [ ] Gestione errori robusta
- [ ] Documentazione API completa
- [ ] Docker / deploy facilitato

---

## 4. Architettura attuale (Web)

```text
ClasseMorta/
│
├── app/
│   ├── main.py                    # Entry point Flask
│   ├── core/
│   │   ├── config.py              # Settings (Pydantic Settings)
│   │   ├── database.py            # SQLAlchemy models + CRUD (User, TodoItem, UserPreference, CacheEntry)
│   │   ├── classeviva_client.py   # Wrapper Classeviva.py (Utente class)
│   │   └── exceptions.py          # Eccezioni personalizzate
│   ├── templates/
│   │   ├── base.html              # Layout base (Tailwind, Alpine.js, dark mode)
│   │   ├── login.html             # Form login con show/hide password
│   │   └── dashboard.html         # Dashboard completa + componente To-Do (Alpine.js)
│   └── static/
│       └── styles.css             # Custom scrollbar, animazioni, print styles
│
├── docs/
│   └── project.md                 # Questo file
│
├── data/
│   └── classemorta.db             # SQLite database (gitignored)
│
├── downloads/                     # Per futuri download allegati
│
├── requirements.txt
├── LICENSE
├── README.md
├── SECURITY.md
├── .env.example
└── .gitignore
```

---

## 5. Tecnologie

| Componente | Tecnologia | Note |
|------------|------------|------|
| Backend | **Flask 3.x** | WSGI, semplice e maturo |
| Template | **Jinja2** | Built-in Flask |
| CSS Framework | **Tailwind CSS** (CDN) | Utility-first, dark mode nativo |
| JS Interattività | **Alpine.js** (CDN) | Reattività leggera, no build step |
| Database | **SQLite** + **SQLAlchemy 2.0** + **aiosqlite** | Async ready |
| Config | **Pydantic Settings** | Type-safe, .env support |
| HTTP Client | **requests** | Per Classeviva.py |
| Libreria CV | **Classeviva.py** | Wrapper non ufficiale |

---

## 6. Sicurezza e privacy

- ✅ Non inserire credenziali nel codice sorgente
- ✅ Non salvare password o token in chiaro (solo cookie sessione username)
- ✅ Non stampare password nei log
- ✅ Conservare localmente solo dati strettamente necessari (To-Do, preferenze)
- ✅ Proteggere cache e file scaricati
- ✅ Client in **sola lettura** su ClasseViva
- ✅ Non aggirare permessi o limitazioni dell'account
- ⏳ JWT tokens per produzione (MVP usa cookie semplice)
- ⏳ HTTPS obbligatorio in produzione
- ⏳ Rate limiting su endpoint auth

---

## 7. Avvio rapido

```bash
# 1. Clona la repository
git clone https://github.com/il-mangia/ClasseMorta
cd ClasseMorta

# 2. Crea un ambiente virtuale e installa le dipendenze
python -m venv .venv
source .venv/bin/activate  # Windows: .venv\Scripts\activate
pip install -r requirements.txt

# 3. Avvia il server di sviluppo
python -m flask --app app.main run --reload --port 5000

# 4. Apri nel browser
# http://localhost:5000
```

---

## 8. Criteri di completamento per moduli

Un modulo/sezione è completato quando:

1. È stato individuato l'endpoint/metodo corretto in `classeviva_client.py`
2. La risposta è stata verificata (senza esporre credenziali/dati personali)
3. I campi sono interpretati correttamente e tipizzati
4. I dati sono mostrati in modo leggibile nella dashboard/pagina dedicata
5. Errori e assenza dati sono gestiti con messaggi chiari
6. Controlli per distinguere dati mancanti da valori vuoti
7. Il codice è riutilizzabile e modulare (separazione client/UI)

---

## 9. Stato attuale

| Componente | Stato | Note |
|------------|-------|------|
| Struttura progetto Flask | ✅ Completato | `app/` con core, templates, static |
| Configurazione (Pydantic) | ✅ Completato | `app/core/config.py` |
| Database SQLAlchemy | ✅ Completato | Models + CRUD + init |
| Eccezioni personalizzate | ✅ Completato | `app/core/exceptions.py` |
| Wrapper ClasseViva | ✅ Completato | `app/core/classeviva_client.py` |
| Login page | ✅ Completato | `login.html` + Alpine.js form |
| Dashboard page | ✅ Completato | `dashboard.html` con stats + To-Do |
| To-Do CRUD API | ✅ Completato | GET/POST/PATCH/DELETE `/api/todos` |
| To-Do Frontend | ✅ Completato | Alpine.js component in dashboard |
| ClassiViva API endpoints | ✅ Completato | Profile, grades, homework, agenda, noticeboard |
| Health check | ✅ Completato | `/health` |
| Static files (CSS) | ✅ Completato | `/static/styles.css` |
| README aggiornato | ✅ Completato | Stack Flask, avvio aggiornato |
| LICENSE MIT | ✅ Completato | Con note su Classeviva.py |
| Integrazione voti reali | ⏳ In coda | v0.2 |
| Pagine dedicate sezioni | ⏳ In coda | v0.3+ |
| Cache intelligente | ⏳ In coda | v0.4 |
| PWA / Notifiche | ⏳ In coda | v0.4 |

---

## 10. Prossimi step immediati

1. **Test con credenziali reali** — Verificare login e fetch dati reali ClasseViva
2. **Integrare voti in dashboard** — Sostituire placeholder con dati reali da `/api/classeviva/grades`
3. **Aggiungere sync compiti → To-Do** — Opzione per importare compiti da ClasseViva come To-Do locali
4. **Creare pagine dedicate** — `/grades`, `/homework`, `/agenda`, `/noticeboard` con layout base
5. **Gestione sessione robusta** — Refresh token, scadenza, riconnessione automatica

---

*Fatto con ❤️ da studenti, per studenti.*