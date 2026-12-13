# ClasseMorta — Specifiche del progetto

| Proprietà | Valore |
|:--|:--|
| Progetto | ClasseMorta |
| Versione | `0.3 - PHP` |
| Tipologia | Client web non ufficiale per ClasseViva |
| Backend | PHP 8.2+ (front controller, senza framework) |
| Frontend | Template PHP · Tailwind CSS · Alpine.js |
| Persistenza | SQLite locale; SQL esterno facoltativo solo per promemoria |
| Stato | Porting PHP completo, sviluppo attivo |

---

## 1. Visione e obiettivi

Offrire un registro elettronico alternativo, moderno e piacevole da usare, mantenendo
le informazioni già disponibili su ClasseViva. I principi sono semplicità
dell'interfaccia, controllo dei propri dati, personalizzazione, trasparenza del codice
e accesso in sola lettura al registro (fatta eccezione per il segna-come-letto delle
circolari).

ClasseMorta è un progetto indipendente, amatoriale e didattico: non è affiliato né
autorizzato da Spaggiari S.p.A. o ClasseViva.

## 2. Funzionalità

### 2.1 Autenticazione
Login con credenziali ClasseViva, cookie opaco `cm_session`, sessione lato server,
logout, limitazione dei tentativi per IP e account, durata 8 ore o 7 giorni con
«Ricordami».

### 2.2 Dashboard
Statistiche (voti, compiti, eventi, circolari non lette), ultimi 5 voti in striscia
colorata, compiti con scadenza da oggi in poi in striscia scorribile, orologio analogico
e To-Do List.

### 2.3 Voti
Elenco completo ordinato per data, media complessiva e per periodo, pannello recupero
per le materie sotto 6, colori in base al voto (<5 rosso, 5–5,5 arancione, ≥6 verde),
filtri e ordinamenti.

### 2.4 Lezioni, note e assenze
Lezioni del mese con argomenti svolti; più docenti nella stessa data/ora vengono
raggruppati come co-docenza della stessa lezione e mostrati affiancati. Note
disciplinari e annotazioni filtrabili; assenze con stato di giustifica e link al
Libretto Web.

### 2.5 Agenda e bacheca
Calendario mensile con eventi, compiti e stato di presenza; circolari con stato di
lettura e download degli allegati.

### 2.6 To-Do List
Attività personali indipendenti da ClasseViva: titolo, descrizione, priorità, scadenza,
completamento e filtri. La persistenza è temporaneamente locale, in attesa del database
SQL esterno.

## 3. Architettura

```text
index.php / router.php / .htaccess   -> ingresso e rewriting
config.php + src/bootstrap.php       -> configurazione e moduli
src/Routes.php                       -> pagine, API, calendario, lezioni
src/ClasseVivaClient.php             -> REST verso web.spaggiari.eu
src/Session.php + Database.php       -> sessione e persistenza
src/helpers.php                      -> HTTP, escaping, sicurezza
templates/*.php                      -> UI (layout condiviso in base.php)
static/                              -> asset compilati
```

Il flusso: browser → front controller → verifica sessione/origine → template o API →
client ClasseViva → risposta JSON/HTML.

## 4. Stack tecnologico

| Componente | Tecnologia |
|:--|:--|
| Linguaggio | PHP 8.2+ |
| Web server | Built-in PHP (sviluppo) o Apache con `.htaccess` |
| HTTP client | cURL |
| Template | PHP |
| Stile | Tailwind CSS (precompilato) |
| Interattività | Alpine.js (precompilato) |
| Icone | Font Awesome (asset locali) |
| Database | SQLite locale, SQL esterno facoltativo per promemoria |

## 5. API e routing

Vedi [API.md](API.md) per l'elenco completo. Le pagine riservate e tutte le route
`/api/classeviva/*` e `/api/todos/*` richiedono il cookie `cm_session`.

## 6. Dati e sicurezza

Le credenziali ClasseViva non vengono salvate: vengono usate per il login e poi la
sessione remota è rappresentata dal cookie PHPSESSID cifrato lato server. `config.php`
è tracciato da Git con le chiavi `db_*` null (To-Do List disabilitata); le credenziali
SQL si compilano sul server, fuori dalla repo. Il progetto non usa file `.env`.

Le risposte dinamiche usano `Cache-Control: no-store`; le pagine HTML applicano una CSP
con nonce. Vedi [SECURITY.md](SECURITY.md).

## 7. Installazione

Vedi [INSTALL.md](INSTALL.md). In sintesi:
`php -S 127.0.0.1:5000 -t . router.php`. Per gli override compila l'array in `config.php`.

## 8. Stato dello sviluppo

| Componente | Stato |
|:--|:--|
| Porting PHP (backend, API, template) | Completato |
| Dashboard, voti, agenda, bacheca | Completati |
| Lezioni con co-docenza | Completato |
| Sessioni e login | Completati |
| To-Do List | Disponibile solo con SQL verificato e abilitato |
| Valutazioni, scrutini | Placeholder |
| Test automatici | Non ancora riportati in PHP |

## 9. Prossimi interventi

- Verificare il fornitore SQL esterno soltanto se si desidera attivare i promemoria; le sessioni restano in SQLite.
- Completare le pagine placeholder.
- Dettaglio circolari.
- Portare i test automatici in PHP.

## Privacy

Preferenze pseudonime e cancellabili; orario condiviso per scuola/classe, senza upload manuali. Accesso ai documenti limitato all’utenza, conferma delle letture su ClasseViva. Vedi [informativa](../privacy.html), [Cookie](../cookie.html) e [misure](SECURITY.md).
