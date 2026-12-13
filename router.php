<?php
/**
 * Router per il server built-in di PHP (solo sviluppo):
 * - root: `php -S 127.0.0.1:5000 router.php` (docroot = cartella del sito)
 * - sottocartella: `php -S 127.0.0.1:5001 -t . ClasseMorta/router.php`
 *   (docroot = cartella padre, il sito in /ClasseMorta/ come in produzione)
 * I file statici vengono serviti nativamente, il resto passa da index.php.
 */
$raw = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$raw = rawurldecode($raw);
$path = $raw;
if (str_contains($raw, '..') || str_contains($raw, '\\')) { http_response_code(403); exit; }
// In dev in sottocartella la URL contiene il nome della cartella: lo strip.
$appName = basename(__DIR__);
if (str_starts_with($raw, '/' . $appName)) {
    $path = substr($raw, strlen($appName) + 1) ?: '/';
}
if (preg_match('#^/(src|data|_privato|templates|tests|config(?:\.local|\.example)?\.php)(/|$)#i', $path) || preg_match('#/\.#', $path)) {
    http_response_code(403);
    exit('Accesso negato');
}
// Servizio nativo: file reale nella docroot (app o padre, a seconda della modalità).
if ($path !== '/' && basename($path) !== 'router.php' && (is_file(__DIR__ . $path) || is_file(dirname(__DIR__) . $raw))) {
    return false;
}
require __DIR__ . '/index.php';
