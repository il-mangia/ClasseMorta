<?php
/**
 * Configurazione centrale di ClasseMorta.
 *
 * I valori predefiniti sono adatti allo sviluppo locale. Per il deploy crea
 * `config.local.php` (non tracciato da Git) con un array di override:
 *
 *   <?php
 *   return [
 *       'session_secure' => true,
 *       'public_origin' => 'https://registro.example.org',
 *   ];
 */
declare(strict_types=1);

$config = [
    'app_name' => 'ClasseMorta',
    'app_version' => '0.3.0',
    'debug' => false,

    'base_dir' => __DIR__,
    'data_dir' => __DIR__ . '/data',
    'db_path' => __DIR__ . '/data' . DIRECTORY_SEPARATOR . 'classemorta.db',

    // Cookie opaco di sessione. In produzione imposta 'session_secure' => true.
    'session_cookie' => 'cm_session',
    'session_secure' => false,
    'session_ttl' => 8 * 3600,
    'remember_ttl' => 7 * 86400,

    'public_origin' => null,
    'trust_proxy' => false,
    'libretto_web_url' => 'https://web.spaggiari.eu/',
    'verify_ssl' => true,
    'login_window' => 300,
    'login_max_source' => 20,
    'login_max_account' => 8,
];

$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) {
    $overrides = require $localConfig;
    if (is_array($overrides)) {
        $config = array_replace($config, $overrides);
    }
}

return $config;
