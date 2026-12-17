<?php
/**
 * Configurazione centrale e unica di ClasseMorta.
 *
 * Questo file è tracciato da Git con valori predefiniti sicuri per lo
 * sviluppo locale. Sul server si compilano direttamente qui (fuori dalla
 * repo) le chiavi db_* con le credenziali del database SQL: finché
 * `db_name`/`db_user`/`db_host` restano null, la To-Do List è disabilitata
 * e l'app continua a funzionare con la persistenza locale SQLite
 * (sessioni e throttling).
 */
declare(strict_types=1);

$config = [
    'app_name' => 'ClasseMorta',
    'app_version' => '0.3.0',
    'debug' => false,

    'base_dir' => __DIR__,
    'data_dir' => __DIR__ . '/data',

    // Database SQL per la To-Do List (tabella {uid}_todo per ogni utente).
    // Lascia i valori null per disabilitarla; compilali sul server.
    'db_driver' => 'mysql',
    'db_host' => null,
    'db_port' => 3306,
    'db_name' => null,
    'db_user' => null,
    'db_password' => null,
    'db_charset' => 'utf8mb4',

    // Persistenza locale SQLite (sessioni e throttling), sempre attiva.
    'db_path' => __DIR__ . '/data' . DIRECTORY_SEPARATOR . 'classemorta.db',

    // Cookie opaco di sessione: Secure segue HTTPS in automatico. true lo forza anche in locale.
    'session_cookie' => 'cm_session',
    'session_secure' => false,
    'session_ttl' => 8 * 3600,
    'remember_ttl' => 7 * 86400,

    // Chiave per la crittografia dei dati di sessione (cv_cookie in app_sessions).
    // Se null, viene generata automaticamente in data/session.key.
    // Per sicurezza, imposta questa chiave manualmente in una installazione produttiva.
    'session_encryption_key' => null,

    'public_origin' => null,
    // Prefisso URL dell'installazione ('' = rilevato da solo, '/nome-cartella' = fisso).
    'base_path' => null,
    'trust_proxy' => false,
    'libretto_web_url' => 'https://web.spaggiari.eu/',
    // Abilita le motivazioni solo dopo aver verificato chi può prestare il consenso.
    'absence_details_enabled' => false,
    'verify_ssl' => true,
    'login_window' => 300,
    'login_max_source' => 20,
    'login_max_account' => 8,
];

return $config;
