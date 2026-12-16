<?php
/**
 * Bootstrap comune: configurazione, autoload manuale e stato della richiesta.
 */
declare(strict_types=1);

date_default_timezone_set('Europe/Rome');

// Avvia la sessione PHP con cookie opaco per la sicurezza
// Usa il nome del cookie configurato (default: cm_session)
session_name((string) cm_config('session_cookie', 'cm_session'));
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', (string) (cm_config('session_secure', false) ? '1' : '0'));
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.gc_maxlifetime', (string) cm_config('session_ttl', 28800));
session_start([
    'name' => session_name(),
    'cookie_lifetime' => 0,
    'cookie_path' => rtrim(cm_base_path(), '/') ?: '/',
    'use_strict_mode' => true,
]);

// config.php (gitignorato, con le credenziali reali) oppure il template sicuro.
$cmConfig = require is_file(__DIR__ . '/../config.php')
    ? __DIR__ . '/../config.php'
    : __DIR__ . '/../config.example.php';

error_reporting($cmConfig['debug'] ? E_ALL : E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', $cmConfig['debug'] ? '1' : '0');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/ClasseVivaClient.php';
require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/TimetableOcr.php';
require_once __DIR__ . '/SchoolTimetableImage.php';
require_once __DIR__ . '/Routes.php';

cm_nonce(random_token(18));
