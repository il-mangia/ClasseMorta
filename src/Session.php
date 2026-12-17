<?php
/**
 * Sessione corrente: cookie opaco -> record nel database -> client ClasseViva.
 */
declare(strict_types=1);

function session_cookie_name(): string
{
    return (string) cm_config('session_cookie', 'cm_session');
}

function current_session(): ?array
{
    static $loaded = false;
    static $session = null;
    if (!$loaded) {
        $loaded = true;
        $token = $_COOKIE[session_cookie_name()] ?? null;
        $session = db_session_get(is_string($token) ? $token : null);
    }
    return $session;
}

function current_client(): ClasseVivaClient
{
    static $client = null;
    if ($client instanceof ClasseVivaClient) {
        return $client;
    }
    $session = current_session();
    if (!$session) {
        throw new AuthException('Non autenticato');
    }
    $client = new ClasseVivaClient(
        (string) $session['username'],
        null,
        [
            'uid' => $session['cv_uid'],
            'ident' => $session['cv_ident'],
            'cookie' => $session['cv_cookie'],
        ]
    );
    return $client;
}

function current_username(): ?string
{
    $session = current_session();
    return $session ? (string) $session['username'] : null;
}

/** "TOMMASO MANGIALARDO" -> "Tommaso Mangialardo": ogni parola in title case (idempotente). */
function title_case(string $name): string
{
    $out = [];
    foreach (preg_split('/\s+/', trim($name)) as $word) {
        $out[] = mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8')) . mb_strtolower(mb_substr($word, 1, null, 'UTF-8'));
    }
    return implode(' ', $out);
}

/** Nome completo dell'utente (nome cognome) dal profilo ClasseViva, in title case, con cache SQLite di 24h; fallback al username. */
function current_display_name(): ?string
{
    $username = current_username();
    if ($username === null || $username === '') {
        return $username;
    }
    $key = 'display_name:' . $username;
    $display = null;
    try {
        $stmt = db()->prepare('SELECT value FROM cache_entries WHERE key = ? AND expires_at > ? LIMIT 1');
        $stmt->execute([$key, cm_datetime()]);
        $cached = $stmt->fetchColumn();
        if (is_string($cached) && $cached !== '') {
            $display = title_case($cached);
        }
    } catch (DatabaseUnavailable) {
        // senza DB la cache non è disponibile: si va dritti al profilo
    }
    if ($display === null) {
        try {
            $profile = current_client()->getProfile();
            $display = title_case(trim((string) ($profile['nome'] ?? '') . ' ' . (string) ($profile['cognome'] ?? '')));
        } catch (Throwable) {
            // ClasseViva irraggiungibile o sessione scaduta: si resta sul username
            return $username;
        }
        if ($display === '') {
            return $username;
        }
        try {
            $stmt = db()->prepare(
                'INSERT INTO cache_entries (key, value, expires_at, created_at) VALUES (?, ?, ?, ?)
                 ON CONFLICT(key) DO UPDATE SET value = excluded.value, expires_at = excluded.expires_at'
            );
            $stmt->execute([$key, $display, gmdate('Y-m-d\TH:i:s', time() + 86400), cm_datetime()]);
        } catch (Throwable) {
            // la cache è opzionale
        }
    }
    return $display;
}

/** Protegge una route: JSON 401 per le API, redirect a /login per le pagine. */
function require_auth(bool $api = false): void
{
    if (current_session() === null) {
        if ($api) {
            json_error('Non autenticato o sessione scaduta', 401);
        }
        redirect_to('/login');
    }
}

function set_session_cookie(string $token, int $lifetime, bool $remember): void
{
    $base = rtrim(cm_base_path(), '/');
    $params = [
        'expires' => $remember ? time() + $lifetime : 0,
        'path' => $base === '' ? '/' : $base,
        'httponly' => true,
        'secure' => is_https_request() || (bool) cm_config('session_secure', false),
        'samesite' => 'Lax',
    ];
    setcookie(session_cookie_name(), $token, $params);
    setcookie('cv_username', '', $params + ['expires' => time() - 3600]);
}

function clear_session_cookie(): void
{
    $base = rtrim(cm_base_path(), '/');
    $params = [
        'expires' => time() - 3600,
        'path' => $base === '' ? '/' : $base,
        'httponly' => true,
        'secure' => is_https_request() || (bool) cm_config('session_secure', false),
        'samesite' => 'Lax',
    ];
    setcookie(session_cookie_name(), '', $params);
    setcookie('cv_username', '', $params);
}
