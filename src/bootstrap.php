<?php
/**
 * Bootstrap comune: configurazione, autoload manuale e stato della richiesta.
 */
declare(strict_types=1);

date_default_timezone_set('Europe/Rome');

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
require_once __DIR__ . '/SchoolTimetable.php';
require_once __DIR__ . '/Routes.php';

cm_nonce(random_token(18));
