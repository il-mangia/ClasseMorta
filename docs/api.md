# API Reference

## Autenticazione

### Login

**Endpoint:** `POST /api/auth/login`

**Descrizione:** Autentica l'utente con le credenziali ClasseViva.

**Richiesta:**
```http
POST /api/auth/login HTTP/1.1
Content-Type: application/json

{
    "username": "tuo_username",
    "password": "tua_password",
    "remember": true
}
```

**Parametri:**
| Nome | Tipo | Obbligatorio | Descrizione |
|------|------|--------------|-------------|
| username | string | Sì | Username ClasseViva |
| password | string | Sì | Password ClasseViva |
| remember | boolean | No | Riporta l'utente confermo (cookie persistente) |

**Risposte:**
- `200 OK` - Login riuscito
- `401 Unauthorized` - Credenziali errate
- `403 Forbidden` - IP segnalato come sospetto
- `429 Too Many Requests` - Troppi tentativi

### Logout

**Endpoint:** `POST /api/auth/logout`

**Descrizione:** Termina la sessione corrente e revoca il cookie. Richiede token CSRF.

**Richiesta:**
```http
POST /api/auth/logout HTTP/1.1
Content-Type: application/json
Cookie: cm_session=<token>

{
    "csrf": "token_csrf_generato"
}
```

**Parametri:**
| Nome | Tipo | Obbligatorio | Descrizione |
|------|------|--------------|-------------|
| csrf | string | Sì | Token CSRF ottenuto da `Csrf_token()` |

**Risposte:**
- `200 OK` - Logout riuscito
- `403 Forbidden` - Token CSRF non valido
- `401 Unauthorized` - Sessione scaduta

---

## ClasseViva Integration

### Profilo

**Endpoint:** `GET /api/classeviva/profile`

**Descrizione:** Recupera il profilo completo dell'utente.

**Richiesta:**
```http
GET /api/classeviva/profile HTTP/1.1
Cookie: cm_session=<token>
```

**Risposta:**
```json
{
    "id": "S11160298X",
    "uid": 123456789,
    "nome": "Mario",
    "cognome": "Rossi",
    "classe_desc": "4A Informatica",
    "data_nascita": "2008-05-15",
    "sede_codice": "040",
    "an_nascita": 2023
}
```

### Voti

**Endpoint:** `GET /api/classeviva/grades`

**Descrizione:** Recupera i voti dello studente. Accetta parametro opzionale per anno scolastico.

**Richiesta:**
```http
GET /api/classeviva/grades?anno=24 HTTP/1.1
Cookie: cm_session=<token>
```

**Parametri Query:**
| Nome | Tipo | Obbligatorio | Descrizione |
|------|------|--------------|-------------|
| anno | string | No | Anno scolastico (formato YY, es. "24" per 2024-2025) |

### Compiti

**Endpoint:** `GET /api/classeviva/homework`

**Descrizione:** Recupera l'elenco dei compiti in scadenza.

**Richiesta:**
```http
GET /api/classeviva/homework HTTP/1.1
Cookie: cm_session=<token>
```

### Agenda

**Endpoint:** `GET /api/classeviva/agenda`

**Descrizione:** Recupera gli eventi dell'agenda.

**Richiesta:**
```http
GET /api/classeviva/agenda HTTP/1.1
Cookie: cm_session=<token>
```

---

## Bacheca (Noticeboard)

### Elenco Circolari

**Endpoint:** `GET /api/classeviva/noticeboard`

**Descrizione:** Recupera le circolari della bacheca.

**Richiesta:**
```http
GET /api/classeviva/noticeboard HTTP/1.1
Cookie: cm_session=<token>
```

**Risposta:**
```json
[
    {
        "id": 12345,
        "title": "Titolo circolare",
        "date": "2024-01-15",
        "evtCode": "CF",
        "read": false,
        "has_attachment": true,
        "message": "Testo della circolare..."
    }
]
```

### Segna come Letta

**Endpoint:** `POST /api/classeviva/noticeboard/read`

**Descrizione:** Segna una circolare come letta. Richiede token CSRF.

**Richiesta:**
```http
POST /api/classeviva/noticeboard/read HTTP/1.1
Content-Type: application/json
Cookie: cm_session=<token>

{
    "notice_id": 12345,
    "evt_code": "CF",
    "csrf": "token_csrf"
}
```

**Parametri:**
| Nome | Tipo | Obbligatorio | Descrizione |
|------|------|--------------|-------------|
| notice_id | number | Sì | ID della circolare |
| evt_code | string | No | Codice evento (default: "CF") |
| csrf | string | Sì | Token CSRF |

**Risposta:**
```json
{
    "success": true
}
```

### Download Allegato

**Endpoint:** `GET /api/classeviva/noticeboard/{id}/download`

**Descrizione:** Scarica l'allegato di una circolare. Richiede che la circolare sia letta prima.

**Richiesta:**
```http
GET /api/classeviva/noticeboard/12345/download?evtCode=CF HTTP/1.1
Cookie: cm_session=<token>
```

---

## Errori Comuni

| Codice | Descrizione | Soluzione |
|--------|-------------|-----------|
| 401 | Sessione scaduta | Effettua nuovo login |
| 403 | Token CSRF non valido | Ricarica la pagina per generare un nuovo token |
| 404 | Risorsa non trovata | Verifica l'ID richiesto |
| 429 | Troppi tentativi | Attendi qualche minuto |
| 500 | Errore interno | Controlla i log dell'applicazione |