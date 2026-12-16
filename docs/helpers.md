# Helper Functions (helpers.php)

Questo documento descrive tutte le funzioni helper disponibili in `src/helpers.php`.

## Utility HTML

### `e(mixed $value): string`

Escapes HTML per il output nei template.

```php
// Esempio
echo '<h1>' . e($title) . '</h1>';
echo '<span class="label">' . e($value) . '</span>';
```

### `asset(string $filename): string`

Genera il percorso di un file statico.

```php
<link rel="stylesheet" href="<?= e(asset('vendor/tailwind.css')) ?>">
<img src="<?= e(asset('logo.png')) ?>" alt="Logo">
```

### `url(string $path = '/'): string`

Genera un URL interno dell'app.

```php
<a href="<?= e(url('/dashboard')) ?>">Dashboard</a>
<a href="<?= e(url('/lezioni')) ?>">Lezioni</a>
```

## Utility URL

### `cm_base_path(): string`

Restituisce il path base dell'applicazione (utile per sottocartelle).

```php
// In root: restituisce ''
// In /ClasseMorta/: restituisce '/ClasseMorta'
$base = cm_base_path();
$assetUrl = $base . '/static/style.css';
```

### `lezioni_url(...): string`

Costruisce URL per la pagina Lezioni con filtri.

```php
$url = lezioni_url(
    section: 'lezioni',
    month: '2024-01',
    filter: 'unjustified',
    page: 2,
    docente: 'Rossi',
    materia: 'Matematica'
);
// Output: /lezioni?sezione=lezioni&mese=2024-01&filtro=unjustified&pagina=2&docente=Rossi&materia=Matematica
```

## Utility Data

### `format_record_date(mixed $value): string`

Converte una data ISO in formato italiano (dd/mm/yyyy).

```php
echo format_record_date('2024-01-15'); // "15/01/2024"
echo format_record_date(''); // "Data non disponibile"
```

### `cm_lowercase(string $value): string`

Conversione a minuscolo UTF-8 safe.

```php
echo cm_lowercase('HELLO'); // "hello"
echo cm_lowercase('ÀÉÍ'); // "àéí"
```

### `cm_text_length(string $value): int`

Conta i caratteri UTF-8.

```php
echo cm_text_length('ciao'); // 4
echo cm_text_length('àé'); // 2
```

## Utility JSON

### `json_response(mixed $data, int $status = 200, array $headers = []): void`

Invia una risposta JSON e termina l'esecuzione.

```php
json_response([
    'success' => true,
    'data' => $items
]);
```

### `json_error(string $detail, int $status = 400, array $headers = []): void`

Invia un errore JSON e termina l'esecuzione.

```php
json_error('Dati non validi', 400);
// Output: {"detail":"Dati non validi"}
```

## Utility HTTP

### `request_body(): array`

Legge il body della richiesta (JSON o form-encoded).

```php
$data = request_body();
$username = $data['username'] ?? null;
```

### `query_param(string $key, mixed $default = null): mixed`

Recupera un parametro query string.

```php
$page = query_param('page', 1);
$search = query_param('q', '');
```

## Utility Sicurezza

### `csrf_token(): string`

Genera e restituisce il token CSRF della sessione corrente.

```php
// Genera un token casuale se non esiste
$token = csrf_token();

// Iniettare in JavaScript
echo '<script>const CSRF = ' . json_encode(csrf_token()) . ';</script>';
```

### `csrf_verify(string $token): bool`

Verifica che il token CSRF sia valido. Usa `hash_equals()` per prevenire timing attacks.

```php
$token = $_POST['csrf'] ?? null;
if (!csrf_verify($token)) {
    json_error('Token CSRF non valido', 403);
}
```

### `csrf_reset(): void`

Invalida il token CSRF (usato dopo operazioni sensibili).

```php
// Dopo il logout
db_session_revoke($token);
clear_session_cookie();
csrf_reset();
```

### `origin_is_valid(): bool`

Verifica che l'origine della richiesta sia valida per prevenire attacchi CSRF a livello di richiesta.

```php
if (!origin_is_valid()) {
    json_error('Origine non valida', 403);
}
```

### `expected_origin(): string`

Restituisce l'origine attesa per le richieste.

```php
$origin = expected_origin();
// Usa public_origin da config, o genera da HTTP_HOST
```

### `security_headers(?string $nonce = null, bool $isHtml = false): void`

Imposta header di sicurezza HTTP.

```php
// Per HTML: include CSP con nonce
security_headers(cm_nonce(), true);

// Per JSON: solo header standard
security_headers(null, false);
```

Header impostati:
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: no-referrer`
- `X-Frame-Options: DENY`
- `Cache-Control: no-store`
- `Strict-Transport-Security` (solo su HTTPS)
- `Content-Security-Policy` (solo per HTML con nonce)

## Utility Sessione

### `current_session(): ?array`

Recupera la sessione corrente dal cookie.

```php
$session = current_session();
if ($session === null) {
    redirect_to('/login');
}
```

### `current_username(): ?string`

Recupera lo username dalla sessione.

```php
$username = current_username();
```

### `current_client(): ClasseVivaClient`

Recupera il client ClasseViva autenticato.

```php
try {
    $client = current_client();
    $profile = $client->getProfile();
} catch (AuthException $e) {
    // Sessione scaduta
}
```

### `require_auth(bool $api = false): void`

Verifica l'autenticazione, redirige o restituisce errore.

```php
require_auth(true); // Per API: json_error 401
require_auth(false); // Per pagina: redirect a /login
```

### `set_session_cookie(string $token, int $lifetime, bool $remember): void`

Imposta il cookie di sessione.

### `clear_session_cookie(): void`

Rimuove il cookie di sessione.

## Utility Casuale

### `random_token(int $bytes = 32): string`

Genera un token casuale in Base64 URL-safe.

```php
$token = random_token(32); // 43 caratteri
```

### `cm_nonce(?string $nonce = null): string`

Gestisce il nonce della richiesta corrente (per CSP).

```php
$nonce = cm_nonce(); // Genera se non esiste
cm_nonce($customNonce); // Imposta un nonce personalizzato
```

## Utility Tipo File

### `sniff_file_type(string $content): array`

Rileva estensione e MIME type da magic bytes.

```php
[$ext, $mime] = sniff_file_type($fileContent);
// ['ext' => 'pdf', 'mime' => 'application/pdf']
```

Formato restituito:
```php
[
    'ext' => 'pdf|png|jpg|zip|bin',
    'mime' => 'application/pdf|image/png|...'
]
```

## Utility IP

### `client_ip(): string`

Recupera l'IP del client, con supporto a proxy.

```php
$ip = client_ip();
```

Controlla `HTTP_X_FORWARDED_FOR` se `trust_proxy` è abilitato in config.

### `is_https_request(): bool`

Verifica se la richiesta è HTTPS.

```php
if (is_https_request()) {
    // Imposta HSTS header
}
```