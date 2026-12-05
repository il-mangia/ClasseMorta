<?php
$title = 'Valutazioni - ClasseMorta';
$showHeader = true;
ob_start();
?>

<h1 class="text-2xl font-bold">Valutazioni</h1>
<p>Pagina placeholder per le valutazioni.</p>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
