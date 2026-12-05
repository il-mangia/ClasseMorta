<?php
/**
 * Router per il server built-in di PHP (`php -S 127.0.0.1:5000 -t . router.php`).
 * I file statici vengono serviti direttamente, tutto il resto passa da index.php.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (preg_match('#^/(src|data)(/|$)#', $path)) {
    http_response_code(403);
    exit('Accesso negato');
}
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}
require __DIR__ . '/index.php';
