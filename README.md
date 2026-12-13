<div align="center">

![ClasseMorta Banner](static/logo-light.png)

# ClasseMorta

### Il registro elettronico, finalmente come dovrebbe essere.

Client web alternativo, moderno e open source per **ClasseViva**.  
Progettato dagli studenti, per gli studenti.

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-UI-06B6D4?style=flat-square&logo=tailwindcss)](https://tailwindcss.com/)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-Frontend-8BC0D0?style=flat-square)](https://alpinejs.dev/)
[![Licenza MIT](https://img.shields.io/badge/License-MIT-8b5cf6?style=flat-square)](LICENSE)

[Funzionalità](#-funzionalità) · [Tecnologie](#-tecnologie) · [Installazione](#-installazione) · [API](#-api) · [Documentazione](#-documentazione)

</div>

---

> [!WARNING]
> **Disclaimer**
>
> ClasseMorta è un progetto indipendente, amatoriale e a scopo didattico. Non è affiliato,
> associato, autorizzato, approvato o sostenuto da Spaggiari S.p.A. né da ClasseViva.
> Tutti i marchi citati appartengono ai rispettivi proprietari. L'utilizzo del software
> avviene sotto la propria responsabilità.

## Il progetto

ClasseMorta offre un'interfaccia moderna, veloce e intuitiva per consultare voti, compiti,
agenda, circolari, lezioni, note e assenze di ClasseViva, senza rinunciare alle informazioni
già disponibili sul registro ufficiale.

**Principi:** semplicità, controllo dei propri dati, personalizzazione, trasparenza del
codice e accesso in sola lettura al registro (l'unica eccezione è il segna-come-letto
delle circolari).

## ✨ Funzionalità

- **Dashboard**: statistiche rapide, ultimi 5 voti in striscia colorata, compiti da oggi in
  poi in striscia scorribile, orologio e To-Do List.
- **Voti**: elenco completo, medie per periodo, pannello recupero, filtri per materia/periodo.
- **Lezioni**: argomenti svolti per mese, con docenti della stessa ora raggruppati come
  co-autori della lezione; sezioni Note e Assenze con filtri.
- **Agenda**: calendario mensile con eventi, compiti e stato presenza.
- **Bacheca**: circolari, stato di lettura e download allegati.
- **Autenticazione**: credenziali ClasseViva, cookie di sessione opaco `cm_session`,
  logout e limitazione dei tentativi di accesso.
- **Interfaccia**: responsive, tema chiaro/scuro, Tailwind CSS + Alpine.js.

> Nota: la To-Do List è la funzionalità locale in attesa di essere collegata al database
> SQL esterno. Vedi [DATABASE.md](docs/DATABASE.md).

## 🛠 Tecnologie

| Livello | Tecnologia |
|:--|:--|
| Backend | PHP 8.2+ (senza framework) |
| Routing | Front controller `index.php` + `.htaccess` / `router.php` |
| Integrazione | API REST di ClasseViva via cURL |
| Template | PHP (ex Jinja2) |
| Frontend | HTML, Tailwind CSS e Alpine.js (asset precompilati in `static/`) |
| Persistenza | SQLite locale; SQL esterno facoltativo per i promemoria |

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
│   ├── Database.php       # persistenza locale (temporanea)
│   ├── Session.php        # sessione opaca e cookie
│   ├── ClasseVivaClient.php # client REST verso ClasseViva
│   └── Routes.php         # pagine e API
├── templates/             # layout e pagine PHP
├── static/                # CSS, JS e immagini compilate
├── data/                  # dati locali (gitignored, tranne i file whitelistati)
├── docs/                  # documentazione tecnica
└── README.md

Le chiavi `db_*` di `config.php` (nulle di default) vanno compilate sul server con le
credenziali SQL soltanto se il relativo fornitore è verificato e la verifica TLS è configurata; `config.example.php` è tracciato senza segreti. Prima del deploy configurare in privato `classeviva_api_key` autorizzata; il login non funziona senza questa impostazione.
```

## 🚀 Installazione

Serve **PHP 8.2+** con le estensioni `curl`, `json`, `openssl` e `pdo_sqlite`
(quest'ultima solo finché la persistenza resta locale).

```bash
php -S 127.0.0.1:5000 -t . router.php
```

Non serve creare file di configurazione per il test locale: i valori predefiniti di
`config.php` funzionano in HTTP. Per HTTPS/produzione compila in `config.php` gli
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

Dettagli in [docs/INSTALL.md](docs/INSTALL.md).

## 🔌 API

| Endpoint | Metodo | Descrizione |
|:--|:--:|:--|
| `/` | GET | Redirect a login o dashboard |
| `/login` | GET | Pagina di accesso |
| `/dashboard`, `/voti`, `/agenda`, `/bacheca`, `/lezioni`, `/valutazioni`, `/scrutini` | GET | Pagine (sessione richiesta) |
| `/api/auth/login` | POST | Autenticazione ClasseViva |
| `/api/auth/logout` | POST | Logout |
| `/api/todos` | GET/POST | Lettura/creazione attività |
| `/api/todos/<id>` | PATCH/DELETE | Aggiornamento/eliminazione attività |
| `/api/classeviva/profile` | GET | Classe e anno scolastico |
| `/api/classeviva/grades` | GET | Voti (`?anno=YY`) |
| `/api/classeviva/homework` | GET | Compiti |
| `/api/classeviva/agenda` | GET | Eventi agenda |
| `/api/classeviva/calendar` | GET | Calendario mensile (`?month=YYYY-MM`) |
| `/api/classeviva/noticeboard` | GET | Circolari |
| `/api/classeviva/noticeboard/read` | POST | Segna circolare come letta |
| `/api/classeviva/noticeboard/<id>/download` | GET | Scarica allegato |
| `/ping`, `/health` | GET | Health check |

Tutte le rotte `/api/classeviva/*` e `/api/todos/*` richiedono il cookie `cm_session`.
Vedi [docs/API.md](docs/API.md).

## 🔒 Sicurezza e privacy

[Informativa Privacy](privacy.html) · [Informativa Cookie](cookie.html) · [Sicurezza e manutenzione](docs/SECURITY.md) · [Controlli di rilascio](docs/PRIVACY_OPERATIONS.md)

L’OCR è automatico da pubblicazioni scolastiche e subordinato alla verifica del provider; nessun upload manuale né Gemini. Leggi [configurazione orario](docs/TIMETABLE_OCR.md). Le preferenze sono pseudonime e cancellabili. Il database SQL dei promemoria è facoltativo.

Sessioni lato server con cookie opaco `HttpOnly`/`SameSite=Lax`, verifica dell'origine
sulle richieste di scrittura, throttling del login, header di sicurezza e CSP con nonce.
Le credenziali ClasseViva non vengono salvate su disco. `config.php` è tracciato con
valori sicuri; le credenziali SQL si compilano su `db_*` sul server, fuori dalla repo.
Vedi [docs/SECURITY.md](docs/SECURITY.md).

## 🗺 Roadmap

- [x] Porting completo a PHP di backend, API e template
- [x] Dashboard, voti, agenda, bacheca, lezioni con co-docenza
- [ ] Verifica del fornitore SQL prima dell’attivazione facoltativa dei promemoria
- [ ] Completamento pagine placeholder (`valutazioni`, `scrutini`)
- [x] Anteprima, download (tipo esteso) e collegamenti dei materiali didattici
- [ ] Dettaglio circolari

## 📚 Documentazione

- [API](docs/API.md)
- [Architettura](docs/ARCHITECTURE.md)
- [Database](docs/DATABASE.md)
- [Installazione](docs/INSTALL.md)
- [Sicurezza](docs/SECURITY.md)
- [Specifiche del progetto](docs/Project.md)

## 📄 Licenza

MIT — vedi [LICENSE](LICENSE).
