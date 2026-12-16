# Guida alla Sicurezza

## Protezione CSRF

### Concetto

Cross-Site Request Forgery (CSRF) è un attacco che costringe l'utente autenticato a eseguire azioni non desiderate su un'applicazione web. ClasseMorta implementa la protezione CSRF per prevenire questo tipo di attacchi.

### Implementazione

#### Generazione del token e inserimento nella pagina

Il server deriva il token CSRF dall'identificativo della sessione autenticata con HMAC-SHA256. Le pagine lo includono in `CM_CSRF_TOKEN` senza esporre l'identificativo della sessione. Le pagine pubbliche ricevono `null`.

#### Invio nella richiesta

Le richieste POST sensibili devono includere il token nel body JSON:

```javascript
// logout
await fetch(CM_BASE + '/api/auth/logout', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf: CM_CSRF_TOKEN })
});

// markAsRead
await fetch(CM_BASE + '/api/classeviva/noticeboard/read', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ 
        notice_id: id, 
        evt_code: 'CF', 
        csrf: CM_CSRF_TOKEN 
    })
});
```

#### Verifica lato server

Il server ricalcola il token dalla sessione corrente e lo confronta con il valore ricevuto usando `hash_equals()`. Il logout revoca la sessione, rendendo inutilizzabile anche il token associato.

## Endpoint Protetti

I seguenti endpoint richiedono verifica CSRF:

| Endpoint | Metodo | Descrizione |
|----------|--------|-------------|
| `/api/auth/logout` | POST | Esci dall'applicazione |
| `/api/classeviva/noticeboard/read` | POST | Segna circolare letta |

---

## Altri Meccanismi di Sicurezza

### Security Headers

ClasseMorta imposta diversi header di sicurezza:

```php
function security_headers(?string $nonce = null, bool $isHtml = false): void {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header('Cache-Control: no-store');
    if (is_https_request()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    // CSP con nonce per script
    if ($isHtml && $nonce !== null && $nonce !== '') {
        header("Content-Security-Policy: default-src 'self'; ... script-src 'self' 'nonce-{$nonce}' ...");
    }
}
```

| Header | Scopo |
|--------|-------|
| `X-Content-Type-Options: nosniff` | Previene sniffing MIME |
| `X-Frame-Options: DENY` | Previene clickjacking |
| `Referrer-Policy: no-referrer` | Non invia referrer esterno |
| `Strict-Transport-Security` | Forza HTTPS (solo su HTTPS) |
| `Content-Security-Policy` | Controlla risorse caricate |

### Cookie Sicuri

I cookie di sessione utilizzano protezioni:

```php
function set_session_cookie(string $token, int $lifetime, bool $remember): void {
    $params = [
        'expires' => $remember ? time() + $lifetime : 0,
        'path' => $base === '' ? '/' : $base,
        'httponly' => true,           // Non accessibile da JavaScript
        'secure' => (bool) cm_config('session_secure', false),  // Solo HTTPS
        'samesite' => 'Lax',          // Previene CSRF su redirect esterni
    ];
    setcookie(session_cookie_name(), $token, $params);
}
```

### Controllo Origin

Per richieste che modificano lo stato, viene verificata l'origine:

```php
function origin_is_valid(): bool {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    // GET/HEAD/OPTIONS sono considerati sicuri
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
        return true;
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
    $fetchSite = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    $fetchMode = $_SERVER['HTTP_SEC_FETCH_MODE'] ?? '';
    
    $sameOriginNavigation = ($origin === null || $origin === 'null')
        && $fetchSite === 'same-origin'
        && $fetchMode === 'navigate';
    
    return $origin === expected_origin() || $sameOriginNavigation;
}
```

---

## Best Practices

1. **Mai inviare API keys in chiaro**: Usa file di configurazione fuori dalla web root
2. **Cookie HttpOnly**: Mai toccare il cookie con JavaScript
3. **Nonce CSP**: Genera un nonce unico per ogni richiesta HTML
4. **Session regeneration**: Reginera il session ID dopo il login
5. **Rate limiting**: Limita i tentativi di login per IP

---

## Configurazione Sicurezza

Aggiungi queste impostazioni in `config.php` per una produzione sicura:

```php
$config = [
    // ... altre impostazioni ...
    
    // Chiave di crittografia sessione (GENERARE con random_bytes(32))
    'session_encryption_key' => '32_byte_hex_string_here',
    
    // Solo HTTPS in produzione
    'session_secure' => true,
    
    // Origin pubblica per verifica CORS
    'public_origin' => 'https://classemorta.netsons.org',
    
    // Trust proxy se dietro un CDN/load balancer
    'trust_proxy' => true,
];
```