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
    'classeviva_api_key' => null, // credenziale di integrazione autorizzata: solo config privata.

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
    'db_ssl_ca' => null,
    'todo_sql_privacy_verified' => false, // solo dopo verifica del fornitore e TLS.

    // Persistenza locale SQLite (sessioni e throttling), sempre attiva.
    'db_path' => __DIR__ . '/data' . DIRECTORY_SEPARATOR . 'classemorta.db',
    'privacy_secret' => null, // 64 cifre hex opzionali; altrimenti chiave privata .secret separata dal DB.
    'school_ocr_verified' => false, // true solo dopo verifica fornitore, piano, fonti e DPA
    'school_ocr_base_url' => null, // HTTPS, solo endpoint autorizzato
    'school_ocr_model' => null, // modello Ministral/Mistral esplicito, mai auto
    'school_ocr_api_key' => null,
    'school_ocr_allowed_schools' => [], // codici scolastici con fonti approvate per OCR

    // Cookie opaco di sessione. In produzione imposta 'session_secure' => true.
    'session_cookie' => 'cm_session',
    'session_secure' => false, // HTTPS rilevato impone comunque Secure.
    'session_ttl' => 8 * 3600,
    'remember_ttl' => 7 * 86400,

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
