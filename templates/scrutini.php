<?php
$title = 'Scrutini - ClasseMorta';
$showHeader = true;
ob_start();
?>

<h1 class="text-2xl font-bold">Scrutini</h1>
<p>Pagina placeholder per gli scrutini.</p>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
