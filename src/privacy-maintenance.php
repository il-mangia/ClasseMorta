<?php
/** Manutenzione locale: eseguire da CLI con lo stesso utente dell'app. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/bootstrap.php';
try {
    db_sessions_cleanup();
    echo "Pulizia SQLite completata.\n";
} catch (Throwable) {
    fwrite(STDERR, "Pulizia non riuscita.\n");
    exit(1);
}
