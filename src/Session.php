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
    $params = [
        'expires' => $remember ? time() + $lifetime : 0,
        'path' => '/',
        'httponly' => true,
        'secure' => (bool) cm_config('session_secure', false),
        'samesite' => 'Lax',
    ];
    setcookie(session_cookie_name(), $token, $params);
    setcookie('cv_username', '', $params + ['expires' => time() - 3600]);
}

function clear_session_cookie(): void
{
    $params = [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'secure' => (bool) cm_config('session_secure', false),
        'samesite' => 'Lax',
    ];
    setcookie(session_cookie_name(), '', $params);
    setcookie('cv_username', '', $params);
}
