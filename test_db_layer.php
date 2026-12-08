<?php
/**
 * Test strato DB dell'app: connessione TLS, creazione tabella, CRUD completo.
 * Esegue le stesse funzioni che userà l'app in produzione.
 */
declare(strict_types=1);

// Simula lo stato della richiesta (base_path rilevato da SCRIPT_NAME)
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['HTTP_HOST'] = '127.0.0.1:5000';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require __DIR__ . '/src/bootstrap.php';

function ok(string $msg): void
{
    echo "  [OK] $msg\n";
}

function fail(string $msg): void
{
    echo "  [FAIL] $msg\n";
    exit(1);
}

$uid = 'S11160298X';

echo "== 1. MySQL abilitato? ==\n";
db_sql_enabled() ? ok('db_sql_enabled() = true') : fail('MySQL non abilitato: config incompleta o estensione pdo_mysql mancante');

echo "== 2. Connessione TLS ==\n";
try {
    $pdo = db_sql();
    $res = $pdo->query('SELECT 1')->fetchColumn();
    (string) $res === '1' ? ok('SELECT 1 riuscito') : fail('SELECT 1 insolito: ' . var_export($res, true));
} catch (Throwable $e) {
    fail('Connessione: ' . $e->getMessage());
}

echo "== 3. Tabella {$uid}_todo ==\n";
try {
    sql_todo_ensure_table($uid);
    $tables = $pdo->query("SHOW TABLES LIKE '$uid\_todo'")->fetchAll();
    count($tables) === 1 ? ok('tabella presente') : fail('tabella non trovata');
} catch (Throwable $e) {
    fail('creazione tabella: ' . $e->getMessage());
}

echo "== 4. CRUD completo ==\n";
$pdo->exec("DELETE FROM `{$uid}_todo`");
// 4a. creazione
$created = sql_create_todo($uid, [
    'title' => 'Test via strato DB',
    'description' => 'Riga di test',
    'priority' => 2,
    'due_date' => '2026-12-15',
]);
$created['id'] > 0 ? ok('creato id=' . $created['id']) : fail('creazione non riuscita');
$created['title'] === 'Test via strato DB' ? ok('titolo letto') : fail('titolo errato');
$created['due_date'] === '2026-12-15' ? ok('scadenza letta') : fail('scadenza errata: ' . var_export($created['due_date'], true));
$created['completed'] === false ? ok('completed=false') : fail('completed errato');

// 4b. lettura
$list = sql_get_todos($uid);
count($list) >= 1 ? ok('lettura: ' . count($list) . ' elementi') : fail('lettura: lista vuota');

// 4c. aggiornamento
$updated = sql_update_todo($uid, $created['id'], ['completed' => true, 'title' => 'Aggiornato']);
$updated !== null && $updated['completed'] === true ? ok('aggiornamento completed=true') : fail('aggiornamento fallito');

// 4d. filtro completed
$done = sql_get_todos($uid, true);
$open = sql_get_todos($uid, false);
(count($done) === 1 && count($open) === 0) ? ok('filtri completed funzionano') : fail('filtri: done=' . count($done) . ' open=' . count($open));

// 4e. eliminazione
sql_delete_todo($uid, $created['id']) ? ok('eliminazione riuscita') : fail('eliminazione fallita');
count(sql_get_todos($uid)) === 0 ? ok('DB di nuovo vuoto') : fail('rimangono righe');

echo "\nTUTTI I TEST PASSATI\n";
