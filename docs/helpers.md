# Helper PHP (`src/helpers.php`)

Riferimento degli helper condivisi. Le route e le sessioni sono descritte in [ARCHITECTURE.md](ARCHITECTURE.md), [API.md](API.md) e [SECURITY.md](SECURITY.md).

## HTML e URL

- `e(mixed $value): string` — escape HTML con `htmlspecialchars()` (`ENT_QUOTES`, UTF-8).
- `cm_base_path(): string` — prefisso di installazione, rilevato da `SCRIPT_NAME` o impostato in `base_path`.
- `url(string $path = '/'): string` e `asset(string $filename): string` — generano URL interni e statici sotto il prefisso.
- `lezioni_url(...)` — compone URL della pagina lezioni con i filtri indicati.
- `format_record_date(mixed $value): string` — formatta una data valida o restituisce “Data non disponibile”.

## Richieste e risposte

- `request_body(?int $maxBytes = null): array` — legge JSON o form URL-encoded; se si passa un limite, legge al massimo `maxBytes + 1` e risponde `413` quando superato.
- `query_param(string $key, mixed $default = null): mixed` — legge un parametro query senza convertirne il tipo.
- `json_response(mixed $data, int $status = 200, array $headers = []): void` e `json_error(string $detail, int $status = 400, array $headers = []): void` — inviano JSON e terminano la richiesta.
- `redirect_to(string $path, int $status = 302): void` — reindirizza a un percorso interno.
- `internal_error(): void` — registra un riferimento alla richiesta e restituisce un errore generico `500`.

## Origine, cookie e CSRF

- `origin_is_valid(): bool` — verifica l’origine delle richieste che modificano lo stato; GET, HEAD e OPTIONS sono esclusi.
- `expected_origin(): string` — usa `public_origin` o lo schema e host della richiesta.
- `csrf_token(): ?string` / `csrf_verify(string $token): bool` — derivano e verificano un HMAC legato alla sessione usando confronto costante.
- `security_headers(?string $nonce = null, bool $isHtml = false): void` — applica gli header HTTP; su HTML aggiunge CSP nonce e su HTTPS HSTS.
- `is_https_request(): bool` — riconosce HTTPS diretto o `X-Forwarded-Proto` solo con `trust_proxy` abilitato.

## Utility

- `random_token(int $bytes = 32): string` — token casuale Base64 URL-safe.
- `cm_nonce(?string $nonce = null): string` — nonce della richiesta.
- `cm_lowercase(string $value): string` e `cm_text_length(string $value): int` — fallback UTF-8 quando manca `mbstring`.
- `sniff_file_type(string $content): array` — restituisce una mappa `{ext, mime}` basata sui magic bytes, con `bin`/`application/octet-stream` come fallback.
- `client_ip(): string` — usa `X-Forwarded-For` solo con `trust_proxy`; altrimenti `REMOTE_ADDR`.
