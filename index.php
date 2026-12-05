<?php
/**
 * ClasseMorta PHP — front controller.
 * Servire questa cartella come document root del dominio, oppure usare
 * `php -S 127.0.0.1:8000 -t . router.php` per il test locale.
 */
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

Routes::run();
