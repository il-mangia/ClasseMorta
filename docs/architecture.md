# Architettura di ClasseMorta

## Panoramica

ClasseMorta è un'applicazione web PHP che fornisce un'interfaccia utente amichevole per accedere ai dati scolastici tramite l'API ufficiale di ClasseViva.

## Componenti Principali

### 1. Front Controller (`index.php`)

Il punto di ingresso unico dell'applicazione:

```php
// index.php
require __DIR__ . '/src/bootstrap.php';
Routes::run();
```

### 2. Bootstrap (`src/bootstrap.php`)

Inizializza l'ambiente:

```php
// Imposta timezone
date_default_timezone_set('Europe/Rome');

// Carica config (locale o di esempio)
$cmConfig = require is_file(__DIR__ . '/../config.php')
    ? __DIR__ . '/../config.php'
    : __DIR__ . '/../config.example.php';

// Abilita/ disabilita error reporting in base al debug
error_reporting($cmConfig['debug'] ? E_ALL : E_ALL & ~E_DEPRECATED & ~E_NOTICE);

// Carica moduli
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/ClasseVivaClient.php';
require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/Routes.php';

// Genera nonce per CSP
cm_nonce(random_token(18));
```

### 3. Router (`src/Routes.php`)

Gestisce le route HTML e API:

```
GET  /                    -> redirect a /dashboard o /login
GET  /login               -> pagina login
POST /api/auth/login      -> login API
POST /api/auth/logout     -> logout API (richiede CSRF)
...
GET  /api/classeviva/*    -> API dati ClasseViva
```

---

## Struttura a Strati

```
┌─────────────────────────────────────────────────────────┐
│                    Browser/Client                        │
└────────────────────────┬────────────────────────────────┘
                         │ HTTP Request
                         ▼
┌─────────────────────────────────────────────────────────┐
│              index.php / router.php                     │
│                (Front Controller)                       │
└────────────────────────┬────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────┐
│                 Routes.php                              │
│  - Dispatcha route HTML                                │
│  - Dispatcha route API                                 │
│  - Verifica autenticazione                             │
│  - Verifica CSRF per POST                              │
└────────────────────────┬────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────┐
│              ClasseVivaClient.php                       │
│  - Richieste API a ClasseViva                           │
│  - Gestione token di autenticazione                     │
│  - Parsing risposte JSON                                 │
└────────────────────────┬────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────┐
│               Database.php                              │
│  - Accesso SQLite locale                                 │
│  - Eventuale MySQL per To-Do List                        │
└────────────────────────┬────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────┐
│               Session.php                                 │
│  - Gestione cookie di sessione                           │
│  - Recupero dati sessione                               │
└─────────────────────────────────────────────────────────┘
```

---

## Modelli di Dati

### Sessione Utente

Dati memorizzati in cookie e database:

```
Cookie: cm_session=<token>
Token: chiave unica per la sessione

Database (sessioni):
- token (PK)
- username
- cv_uid (ClasseViva UID)
- cv_ident (ClasseViva identificatore)
- cv_cookie (Cookie di autenticazione ClasseViva)
- created_at
- expires_at
```

### To-Do List (facoltativo)

Se configurato, utilizza SQL:

```
Tabella: {uid}_todo
- id (PK)
- title
- description
- completed (boolean)
- due_date
- priority (0-2)
- created_at
- updated_at
```

---

## Template System

ClasseMorta utilizza un sistema di template basato su PHP includes:

```php
// Esempio: dashboard.php
ob_start();
?>
<div class="content">...</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/templates/base.php';
```

### Variabili Passate ai Template

```php
self::render('dashboard.php', [
    'username' => current_display_name(),
    'account' => current_username(),
    'csrf_token' => csrf_token(),
    // ... altre variabili
]);
```

### Base Template (`templates/base.php`)

Layout comune con:
- Head con CSS e meta
- Header con navbar
- Content dinamico
- Script JavaScript con nonce CSP

---

## Sicurezza CSRF - Flow Dettagliato

```
1. Utente carica pagina protetta
   ↓
2. Il server deriva il token CSRF dalla sessione autenticata
   ↓
3. Token iniettato in <script> come variabile globale
   ↓
4. Utente clicca "Esci" o segna circolare letta
   ↓
5. JavaScript legge CM_CSRF_TOKEN e lo invia nel body POST
   ↓
6. Server riceve richiesta e chiama csrf_verify(token)
   ↓
7. Se csrf_verify(token) restituisce true:
   - Elabora la richiesta
   - In caso di logout, revoca la sessione e il token associato
   Altrimenti:
   - Restituisce 403 Forbidden
```

---

## Flusso di Login

```
1. Utente visita /login
   ↓
2. Compila form con username/password
   ↓
3. JavaScript chiama /api/auth/login con credenziali
   ↓
4. Server verifica credenziali con ClasseVivaClient
   ↓
5. Se valido:
   - Crea sessione in database/SQLite
   - Genera token cookie
   - Imposta cookie HTTP-only
   - Restituisce success
   ↓
6. Redirect a /dashboard
```

---

## Gestione Errori

### Tipi di Errori

1. **AuthException** - Sessione non valida o scaduta
2. **DatabaseUnavailable** - Database locale non accessibile
3. **ApiException** - ClasseViva non raggiungibile
4. **AccessDeniedException** - IP segnalato

### Logging

Gli errori vengono registrati con `error_log()`:

```php
try {
    // operazione
} catch (AuthException $e) {
    error_log('[ClasseMorta] Login fallito: ' . $e->getMessage());
    json_error('Accesso non riuscito', 401);
}
```

---

## Performance

- **Cache**: Timetable e profile vengono cacheati in SQLite
- **Lazy Loading**: Le risorse pesanti vengono caricate su richiesta
- **CDN**: Asset statici possono essere serviti da CDN