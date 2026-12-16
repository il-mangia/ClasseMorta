# Documentazione di ClasseMorta

Benvenuti nella documentazione di ClasseMorta, un'applicazione web per l'accesso ai dati scolastici tramite l'API di ClasseViva.

## Indice

- [Architettura dell'Applicazione](#architettura-dellapplicazione)
- [API](#api)
- [Sicurezza](#sicurezza)
- [Gestione delle Sessioni](#gestione-delle-sessioni)
- [File Principali](#file-principali)

## Architettura dell'Applicazione

ClasseMorta è un'applicazione PHP monoutente che utilizza:

- **PHP 8+** con dichiarazione delle tipologie strict
- **Template Engine custom** basato su `ob_start()` e inclusione di file
- **Alpine.js** per l'interattività cliente
- **Tailwind CSS** per lo styling

### Struttura delle Cartelle

```
/
├── index.php           # Front controller
├── router.php          # Router per ambiente di sviluppo PHP
├── config.example.php  # Configurazione di esempio
├── config.php          # Configurazione reale (non versionata)
├── src/
│   ├── bootstrap.php   # Bootstrap dell'applicazione
│   ├── Routes.php      # Gestione delle route
│   ├── Session.php     # Gestione delle sessioni
│   ├── Database.php    # Accesso al database
│   ├── ClasseVivaClient.php  # Client API ClasseViva
│   ├── helpers.php     # Helper di utilità
│   └── *.php          # Altri moduli
├── templates/          # Template HTML
├── static/           # Asset statici (CSS, JS, immagini)
└── docs/             # Questa documentazione
```

## API

### Endpoint Authentication

#### POST `/api/auth/login`
Effettua il login con credenziali ClasseViva.

**Body:**
```json
{
    "username": "string",
    "password": "string",
    "remember": "boolean"  // opzionale
}
```

**Risposta:**
```json
{
    "success": true,
    "redirect": "/dashboard"
}
```

#### POST `/api/auth/logout`
Effettua il logout e revoca la sessione corrente. Richiede token CSRF.

**Body:**
```json
{
    "csrf": "token_generato"
}
```

**Risposta:**
```json
{
    "success": true
}
```

### Endpoint ClasseViva

#### GET `/api/classeviva/profile`
Recupera il profilo dell'utente autenticato.

#### GET `/api/classeviva/grades`
Recupera i voti. Accetta parametro `anno` per l'anno scolastico (formato YY).

#### GET `/api/classeviva/homework`
Recupera i compiti.

#### GET `/api/classeviva/agenda`
Recupera l'agenda.

#### POST `/api/classeviva/noticeboard/read`
Segna una circolare come letta. Richiede token CSRF.

**Body:**
```json
{
    "notice_id": 12345,
    "evt_code": "CF",
    "csrf": "token_generato"
}
```

## Sicurezza

### Protezione CSRF

ClasseMorta utilizza un sistema di tokens CSRF per proteggere le richieste POST che modificano lo stato.

Il token CSRF è derivato dalla sessione autenticata e reso disponibile nel template come `CM_CSRF_TOKEN`. Il server lo confronta con il token ricevuto in ogni richiesta agli endpoint protetti. Quando la sessione viene revocata, il token associato non è più valido.

#### Endpoint Protetti

I seguenti endpoint richiedono verifica CSRF:

- `POST /api/auth/logout` - Esci
- `POST /api/classeviva/noticeboard/read` - Segna circolare letta

### Altri Meccanismi di Sicurezza

- **Security Headers**: X-Content-Type-Options, X-Frame-Options, Referrer-Policy
- **CSP**: Content Security Policy con nonce per script
- **Cookie Sicuri**: HttpOnly, SameSite=Lax
- **Session Encryption**: Crittografia opzionale dei dati di sessione
- **Rate Limiting**: Protezione contro brute force su login

## Gestione delle Sessioni

Le sessioni sono gestite tramite cookie opaco (`cm_session`). Supporta due modalità:

1. **Sessione temporanea**: Valida fino a quando l'utente non chiude il browser
2. **Remember Me**: Persistenza fino a 7 giorni (configurabile in `config.php`)

## File Principali

### bootstrap.php

Carica l'autoload, la configurazione e inizializza il sistema. Chiama `cm_nonce()` per generare un nonce CSP.

### helpers.php

Contiene utility per:
- Escaping HTML (`e()`)
- URL e asset (`url()`, `asset()`)
- Formattazione date
- Gestione richieste HTTP
- **CSRF tokens** (`csrf_token()`, `csrf_verify()`)

### Routes.php

Front controller che gestisce:
- Route HTML (dashboard, lezioni, agenda, ecc.)
- API JSON per operazioni client-side
- Verifica autenticazione
- Prima la route API, verifica CSRF per richieste POST

### Session.php

Funzioni per:
- Recuperare la sessione corrente
- Gestire il client ClasseViva
- Impostare/verificare cookie di sessione