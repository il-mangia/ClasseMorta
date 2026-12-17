<div align="center">

![ClasseMorta Banner](static/logo-light.png)

# ClasseMorta

### Il registro elettronico, finalmente come dovrebbe essere.

Client web alternativo, moderno e open source per **ClasseViva**.  
Progettato dagli studenti, per gli studenti.

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-UI-06B6D4?style=flat-square&logo=tailwindcss)](https://tailwindcss.com/)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-Frontend-8BC0D0?style=flat-square)](https://alpinejs.dev/)
[![Licenza](https://img.shields.io/badge/License-Non-Commercial-8b5cf6?style=flat-square)](LICENSE)
[![Stars](https://img.shields.io/github/stars/il-mangia/ClasseMorta?style=flat-square&color=yellow)](https://github.com/il-mangia/ClasseMorta/stargazers)
[![Watchers](https://img.shields.io/github/watchers/il-mangia/ClasseMorta?style=flat-square&label=watchers&color=informational)](https://github.com/il-mangia/ClasseMorta/watchers)

[Funzionalità](#-funzionalità) · [Dashboard live](#-live) · [Legale](#-legale) · [Installazione](#-installazione) · [Documentazione](#-documentazione) · [Licenza](#-licenza)

</div>

---

> [!WARNING]
> **Disclaimer**
>
> ClasseMorta è un progetto indipendente, amatoriale e a scopo didattico. Non è affiliato,
> associato, autorizzato, approvato o sostenuto da Spaggiari S.p.A. né da ClasseViva.
> Tutti i marchi citati appartengono ai rispettivi proprietari. L'utilizzo del software
> avviene sotto la propria responsabilità.

## 🌐 Live

**[classemorta.netsons.org/dashboard](https://classemorta.netsons.org/dashboard)**

La dashboard è disponibile online. Per accedervi ti servono le credenziali del tuo account ClasseViva.

## 📸 Screenshot

<div align="center">
  <img src="docs/assets/dashboard.png" alt="Dashboard di ClasseMorta" width="100%">
</div>

## 📖 Il progetto

ClasseMorta offre un'interfaccia moderna, veloce e intuitiva per consultare voti, compiti,
agenda, circolari, lezioni, note e assenze di ClasseViva, senza rinunciare alle informazioni
già disponibili sul registro ufficiale.

**Principi:** semplicità, controllo dei propri dati, personalizzazione, trasparenza del
codice e accesso in sola lettura al registro (l'unica eccezione è il segna-come-letto
delle circolari).

## ✨ Funzionalità

- **Dashboard**: statistiche rapide, ultimi 5 voti in striscia colorata, compiti da oggi in
  poi in striscia scorribile, orologio.
- **Voti**: elenco completo, medie per periodo, pannello recupero, filtri per materia/periodo.
- **Lezioni**: argomenti svolti per mese, con docenti della stessa ora raggruppati come
  co-autori della lezione; sezioni Note e Assenze con filtri.
- **Agenda**: calendario mensile con eventi, compiti e stato presenza.
- **Bacheca**: circolari, stato di lettura e download allegati.
- **Materiali**: consultazione, anteprima e download dei contenuti didattici.
- **Orario**: tabella settimanale con estrazione OCR da immagini e PDF, cache per utente e aggiornamento di fonti pubbliche.
- **Preferenze**: tema, orologio e visualizzazione dei media.
- **To-Do**: attività personali; richiede MySQL configurato.
- **Autenticazione**: credenziali ClasseViva, cookie di sessione opaco `cm_session`,
  logout e limitazione dei tentativi di accesso.
- **Interfaccia**: responsive, tema chiaro/scuro, Tailwind CSS + Alpine.js.

## 🛠 Tecnologie

| Livello | Tecnologia |
|:--|:--|
| Backend | PHP 8.2+ (senza framework) |
| Routing | Front controller `index.php` + `.htaccess` / `router.php` |
| Integrazione | API REST di ClasseViva via cURL |
| Template | PHP (ex Jinja2) |
| Frontend | HTML, Tailwind CSS e Alpine.js (asset precompilati in `static/`) |
| Persistenza | SQLite per sessioni, preferenze, cache e orari; MySQL opzionale per To-Do e orari |

## 📂 Struttura del progetto

```text
ClasseMorta/
├── index.php              # front controller
├── router.php             # router per il server built-in di PHP
├── .htaccess              # rewrite e bloccaggio di src/ e data/
├── config.php             # configurazione via variabili d'ambiente
├── src/
│   ├── bootstrap.php      # caricamento configurazione e moduli
│   ├── helpers.php        # risposte JSON, escape, sicurezza, URL
│   ├── Database.php       # persistenza SQLite e MySQL opzionale
│   ├── Session.php        # sessione opaca e cookie
│   ├── ClasseVivaClient.php # client REST verso ClasseViva
│   ├── Routes.php         # pagine e API
│   ├── TimetableOcr.php   # scansione, validazione URL e cache orario
│   └── SchoolTimetableImage.php # ricerca immagine orario scolastico
├── templates/             # layout e pagine PHP
├── static/                # CSS, JS e immagini compilate
├── data/                  # dati locali (gitignored, tranne i file whitelistati)
├── docs/                  # documentazione tecnica
└── README.md

`config.php` è locale e non va committato. Parti da `config.example.php`; configura
le chiavi `db_*` solo se vuoi attivare MySQL.
```

## 🚀 Installazione

Serve **PHP 8.2+** con le estensioni `curl`, `json`, `openssl` e `pdo_sqlite`
(quest'ultima solo finché la persistenza resta locale).

```bash
php -S 127.0.0.1:5000 -t . router.php
```

Non serve creare un file di configurazione per il test locale: in sua assenza viene
caricato `config.example.php`. Per HTTPS/produzione compila in `config.php` gli
override necessari (vedi [docs/INSTALL.md](docs/INSTALL.md)).

Apri `http://127.0.0.1:5000/login`.

### Deploy su hosting PHP condiviso (anydomain, root o sottocartella)

1. Carica **tutto il contenuto di questa cartella** nella root pubblica del dominio
   (`public_html/`/`htdocs/`), oppure dentro una **sottocartella**: non serve
   modificare nessuna configurazione, gli URL vengono rilevati da soli.
2. La cartella `data/` deve essere scrivibile dall'utente web (permessi standard
   dell'hosting): il database SQLite `classemorta.db` viene creato alla prima
   richiesta, senza importare tabelle.
3. Requisiti: PHP **8.2+** con `curl`, `json`, `openssl`, `pdo_sqlite`
   (`mbstring` facoltativa). Nessun processo persistente né privilegi di
   amministrazione: tutto gira su richieste HTTP normali.
4. In HTTPS, imposta in `config.php`
   `['session_secure' => true, 'public_origin' => 'https://ildominio.it']`.

Dettagli in [docs/INSTALL.md](docs/INSTALL.md).

## 🔌 API

| Endpoint | Metodo | Descrizione |
|:--|:--:|:--|
| `/` | GET | Redirect a login o dashboard |
| `/login` | GET | Pagina di accesso |
| `/dashboard`, `/voti`, `/agenda`, `/bacheca`, `/lezioni`, `/valutazioni`, `/scrutini` | GET | Pagine (sessione richiesta) |
| `/orario`, `/materiali`, `/sicurezza`, `/impostazioni` | GET | Pagine protette |
| `/api/auth/login` | POST | Autenticazione ClasseViva |
| `/api/auth/logout` | POST | Logout |
| `/api/todos` | GET/POST | Lettura/creazione attività |
| `/api/todos/<id>` | PATCH/DELETE | Aggiornamento/eliminazione attività |
| `/api/classeviva/profile` | GET | Profilo utente |
| `/api/classeviva/grades` | GET | Voti (`?anno=YY`) |
| `/api/classeviva/homework` | GET | Compiti |
| `/api/classeviva/agenda` | GET | Eventi agenda |
| `/api/classeviva/calendar` | GET | Calendario mensile (`?month=YYYY-MM`) |
| `/api/classeviva/noticeboard` | GET | Circolari |
| `/api/classeviva/noticeboard/read` | POST | Segna circolare come letta |
| `/api/classeviva/noticeboard/<id>/download` | GET | Scarica allegato |
| `/api/timetable` | GET/DELETE | Legge o elimina l’orario salvato |
| `/api/timetable/scan` | POST | Analizza immagine, PDF o URL per l’orario |
| `/ping`, `/health` | GET | Health check |

Tutte le rotte `/api/classeviva/*` e `/api/todos/*` richiedono il cookie `cm_session`.
Le API protette restituiscono `401` quando la sessione non è valida; il layout porta
il browser al login quando una fetch interna riceve questo stato. Vedi
[docs/API.md](docs/API.md) e [docs/TIMETABLE_OCR.md](docs/TIMETABLE_OCR.md).

## 🔒 Sicurezza e privacy

Sessioni lato server con cookie opaco `HttpOnly`/`SameSite=Lax` e `Secure` su HTTPS, verifica dell'origine
sulle richieste di scrittura, throttling del login, header di sicurezza e CSP con nonce.
Le credenziali ClasseViva non vengono salvate su disco. `config.php` è locale e non va
committato; parti da `config.example.php` e inserisci credenziali SQL solo nella
configurazione privata del server. La funzione OCR invia i documenti al provider
Vision configurato: verifica destinatario e condizioni prima di abilitarla.
Vedi [docs/SECURITY.md](docs/SECURITY.md).

## ⚖️ Legale

ClasseMorta **non sostituisce** il registro ufficiale ClasseViva. È un client alternativo
indipendente, creato senza scopo di lucro per facilitare la consultazione dei dati di cui
sei già titolare con il tuo account scolastico.

### Privacy

- **[Informativa privacy](https://classemorta.netsons.org/privacy.html)** — Come i dati vengono
  trattati, quali cookie tecnici vengono usati e come gestire i tuoi diritti.
- **[Informativa cookie](https://classemorta.netsons.org/cookie.html)** — Dettaglio del cookie
  di sessione e dell'opzione "Ricordami".

### Responsabilità

- L'utilizzo di ClasseMorta è **a tua esclusiva responsabilità**.
- Il software è fornito "così com'è", senza garanzie di alcun tipo.
- Non vengono raccolti dati personali oltre a quelli necessario al funzionamento del servizio.
- Le credenziali ClasseViva **non** sono memorizzate su disco.

Per ulteriori dettagli legali e tecnici, consulta:
- [docs/SECURITY.md](docs/SECURITY.md) — misure di sicurezza implementate.
- [LICENSE](LICENSE) — testo completo della licenza (ClasseMorta License).

## Stato delle funzioni

Le pagine dashboard, voti, agenda, bacheca, materiali, lezioni, orario, sicurezza e
impostazioni sono disponibili. Le route `/valutazioni` e `/scrutini` portano alle viste
degli scrutini nella pagina `/voti`. La To-Do richiede una configurazione MySQL valida.

## 📚 Documentazione

- [API](docs/API.md)
- [Architettura](docs/ARCHITECTURE.md)
- [Database](docs/DATABASE.md)
- [Installazione](docs/INSTALL.md)
- [Sicurezza](docs/SECURITY.md)
- [Specifiche del progetto](docs/Project.md)
- [Orario scolastico e OCR](docs/TIMETABLE_OCR.md)
- [Client ClasseViva](docs/classeviva-client.md)
- [Helper PHP](docs/helpers.md)

## 📄 Licenza

**ClasseMorta License (Version 1.0)** — uso esclusivamente non commerciale e non riutilizzabile. Vedi [LICENSE](LICENSE).

<!-- deploy-trigger-2026-12-16-session-fix -->
