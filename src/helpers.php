<?php
/**
 * Helper HTTP e di formattazione condivisi tra router e template.
 */
declare(strict_types=1);

/** Escaping HTML per ogni valore stampato nei template. */
function e(mixed $value): string
{
    if ($value === null) {
        return '';
    }
    if (is_bool($value)) {
        return $value ? 'true' : 'false';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Base path dell'app (es. '' in root, '/classemorta' in sottocartella).
 * Derivato da SCRIPT_NAME: su Apache con rewrite SCRIPT_NAME è il file fisico
 * (es. /classemorta/index.php), quindi la cartella di installazione si ricava da solo.
 * Override: 'base_path' in config.php (es. '/classemorta').
 */
function cm_base_path(): string
{
    static $base = null;
    if ($base === null) {
        $base = (string) cm_config('base_path', '');
        if ($base === '') {
            // La cartella di installazione = la directory dello script fisico.
            // In root SCRIPT_NAME è /index.php -> base '' (root).
            // In sottocartella è /ClasseMorta/index.php -> '/ClasseMorta'.
            $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
            $dir = str_replace('\\', '/', rtrim(dirname($script), '/\\'));
            if ($dir !== '' && $dir !== '.') {
                $base = $dir;
            }
        }
    }
    return rtrim($base, '/');
}

/** Percorso asset all'interno della cartella pubblica. */
function asset(string $filename): string
{
    return cm_base_path() . '/static/' . ltrim($filename, '/');
}

/** URL assoluto (interno all'app). */
function url(string $path = '/'): string
{
    return cm_base_path() . '/' . ltrim($path, '/');
}

/** Costruisce l'URL della pagina Lezioni con i filtri specificati. */
function lezioni_url(
    ?string $section = null,
    ?string $month = null,
    ?string $filter = null,
    ?int $page = null,
    ?string $docente = null,
    ?string $materia = null,
    ?string $data = null
): string {
    $params = [];
    if ($section !== null && $section !== '') {
        $params['sezione'] = $section;
    }
    if ($month !== null && $month !== '') {
        $params['mese'] = $month;
    }
    if ($filter !== null && $filter !== '') {
        $params['filtro'] = $filter;
    }
    if ($docente !== null && $docente !== '') {
        $params['docente'] = $docente;
    }
    if ($materia !== null && $materia !== '') {
        $params['materia'] = $materia;
    }
    if ($data !== null && $data !== '') {
        $params['data'] = $data;
    }
    if ($page !== null && $page > 0) {
        $params['pagina'] = $page;
    }
    return url('/lezioni') . ($params ? '?' . http_build_query($params) : '');
}

/** Converte una data ISO (o simile) in formato italiano per i record scolastici. */
function format_record_date(mixed $value): string
{
    if (!is_string($value) || $value === '') {
        return 'Data non disponibile';
    }
    $timestamp = strtotime($value);
    return $timestamp === false ? 'Data non disponibile' : date('d/m/Y', $timestamp);
}

function json_response(mixed $data, int $status = 200, array $headers = []): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    foreach ($headers as $name => $value) {
        header($name . ': ' . $value);
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function json_error(string $detail, int $status = 400, array $headers = []): void
{
    json_response(['detail' => $detail], $status, $headers);
}

/** Maiuscole/minuscole senza rendere mbstring obbligatoria sugli hosting condivisi. */
function cm_lowercase(string $value): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}

/** Conta i caratteri UTF-8 anche quando mbstring non è disponibile. */
function cm_text_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    $length = preg_match_all('/./us', $value);
    return $length === false ? strlen($value) : $length;
}

function internal_error(): void
{
    error_log('[ClasseMorta] Richiesta non riuscita: ' . ($_SERVER['REQUEST_URI'] ?? '?'));
    json_error('Impossibile completare la richiesta', 500);
}

function redirect_to(string $path, int $status = 302): void
{
    http_response_code($status);
    header('Location: ' . url($path));
    exit;
}

/** Indirizzo IP del client, con supporto ai proxy attendibili. */
function client_ip(): string
{
    $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if ($forwarded !== '' && cm_config('trust_proxy', false)) {
        $parts = explode(',', $forwarded);
        return trim($parts[0]);
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' && cm_config('trust_proxy', false)) {
        return true;
    }
    return ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

/** Origine attesa per la protezione CSRF di base. */
function expected_origin(): string
{
    $configured = cm_config('public_origin');
    if ($configured) {
        return rtrim($configured, '/');
    }
    $scheme = is_https_request() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

/**
 * Controllo Origin per le richieste che modificano lo stato.
 * Accetta l'origine configurata
 * oppure una navigazione same-origin senza header Origin esplicito.
 */
function origin_is_valid(): bool
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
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

/** Legge il body della richiesta (JSON o form, incluso PATCH form-encoded). */
function request_body(?int $maxBytes = null): array
{
    $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    $raw = $maxBytes === null
        ? file_get_contents('php://input')
        : file_get_contents('php://input', false, null, 0, $maxBytes + 1);
    if ($raw === false) {
        $raw = '';
    }
    if ($maxBytes !== null && strlen($raw) > $maxBytes) {
        json_error('La richiesta supera la dimensione massima consentita.', 413);
    }
    if (str_contains($contentType, 'application/json')) {
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
    if ($raw !== '' && !str_contains($contentType, 'application/x-www-form-urlencoded')) {
        parse_str($raw, $parsed);
        return is_array($parsed) ? $parsed : [];
    }
    if (!empty($_POST)) {
        return $_POST;
    }
    if ($raw !== '') {
        parse_str($raw, $parsed);
        return is_array($parsed) ? $parsed : [];
    }
    return [];
}

function query_param(string $key, mixed $default = null): mixed
{
    return array_key_exists($key, $_GET) ? $_GET[$key] : $default;
}

function random_token(int $bytes = 32): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

/**
 * Rileva estensione e MIME di un file dal suo contenuto binario (magic bytes).
 * Usato dai download per consegnare il file "pronto all'uso" con estensione e
 * Content-Type corretti. Sconosciuto -> bin/octet-stream.
 */
function sniff_file_type(string $content): array
{
    $bin = ['ext' => 'bin', 'mime' => 'application/octet-stream'];
    if ($content === '') {
        return $bin;
    }
    if (str_starts_with($content, '%PDF')) {
        return ['ext' => 'pdf', 'mime' => 'application/pdf'];
    }
    if (str_starts_with($content, "\x89PNG\r\n\x1a\n")) {
        return ['ext' => 'png', 'mime' => 'image/png'];
    }
    if (str_starts_with($content, "\xFF\xD8\xFF")) {
        return ['ext' => 'jpg', 'mime' => 'image/jpeg'];
    }
    if (str_starts_with($content, 'GIF8')) {
        return ['ext' => 'gif', 'mime' => 'image/gif'];
    }
    // WebP: RIFF container + "WEBP"
    if (str_starts_with($content, 'RIFF') && str_contains(substr($content, 0, 12), 'WEBP')) {
        return ['ext' => 'webp', 'mime' => 'image/webp'];
    }
    // HEIC/HEIF: ftyp box
    if (strlen($content) >= 12) {
        $ftyp = substr($content, 4, 8);
        if (str_contains($ftyp, 'heic') || str_contains($ftyp, 'heix') || str_contains($ftyp, 'mif1') || str_contains($ftyp, 'msf1')) {
            return ['ext' => 'heic', 'mime' => 'image/heic'];
        }
        if (str_contains($ftyp, 'avif')) {
            return ['ext' => 'avif', 'mime' => 'image/avif'];
        }
    }
    // BMP: BM
    if (str_starts_with($content, 'BM')) {
        return ['ext' => 'bmp', 'mime' => 'image/bmp'];
    }
    // TIFF: II (little-endian) or MM (big-endian) + magic 0x002A
    if (str_starts_with($content, "II\x2A\x00") || str_starts_with($content, "MM\x00\x2A")) {
        return ['ext' => 'tiff', 'mime' => 'image/tiff'];
    }
    // Office legacy (OLE2): i nomi dei stream appaiono in chiaro nel file.
    if (str_starts_with($content, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
        if (str_contains($content, 'PowerPoint')) {
            return ['ext' => 'ppt', 'mime' => 'application/vnd.ms-powerpoint'];
        }
        if (str_contains($content, 'Workbook')) {
            return ['ext' => 'xls', 'mime' => 'application/vnd.ms-excel'];
        }
        if (str_contains($content, 'WordDocument')) {
            return ['ext' => 'doc', 'mime' => 'application/msword'];
        }
        return $bin;
    }
    // ZIP / OOXML moderno: la cartella radice (word/, xl/, ppt/) è nei
    // local file header, vicini all'inizio dell'archivio.
    if (str_starts_with($content, "PK\x03\x04")) {
        $head = substr($content, 0, 4096);
        if (str_contains($head, 'ppt/') || str_contains($head, 'ppt\\')) {
            return ['ext' => 'pptx', 'mime' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation'];
        }
        if (str_contains($head, 'xl/') || str_contains($head, 'xl\\')) {
            return ['ext' => 'xlsx', 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        }
        if (str_contains($head, 'word/') || str_contains($head, 'word\\')) {
            return ['ext' => 'docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        }
        return ['ext' => 'zip', 'mime' => 'application/zip'];
    }
    // Audio/video: semplici controlli estensione per i formati non sniffabili facilmente
    // (servono parser container completi, qui ritorna bin come fallback)
    return $bin;
}

/** Headers di sicurezza; per HTML applica anche la CSP con nonce. */
function security_headers(?string $nonce = null, bool $isHtml = false): void
{
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header('Cache-Control: no-store');
    if (is_https_request()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    if ($isHtml && $nonce !== null && $nonce !== '') {
        // blob: serve all'anteprima inline di /materiali e /bacheca (fetch→Blob→objectURL):
        // i token schema vanno SENZA virgolette (blob:, non 'blob:': virgolettato Chrome
        // lo scarta come fonte non valida e il PDF in iframe resta bloccato).
        header(
            "Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; "
            . "form-action 'self'; object-src blob:; img-src 'self' data: blob:; "
            . "frame-src blob:; media-src 'self' blob:; "
            . "style-src 'self' 'unsafe-inline'; script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'"
        );
    }
}

/** Restituisce il valore di configurazione condiviso. */
function cm_config(string $key, mixed $default = null): mixed
{
    global $cmConfig;
    return $cmConfig[$key] ?? $default;
}

/** Imposta/legge il nonce della richiesta corrente. */
function cm_nonce(?string $nonce = null): string
{
    static $current = null;
    if ($nonce !== null) {
        $current = $nonce;
    }
    if ($current === null) {
        $current = random_token(18);
    }
    return $current;
}

/** Deriva un token CSRF distinto dal cookie della sessione autenticata. */
function csrf_token(): ?string
{
    $sessionToken = current_session()['token'] ?? null;
    if (!is_string($sessionToken) || $sessionToken === '') {
        return null;
    }
    return hash_hmac('sha256', 'classemorta:action-csrf', $sessionToken);
}

function csrf_verify(string $token): bool
{
    $expected = csrf_token();
    return $expected !== null && hash_equals($expected, $token);
}
