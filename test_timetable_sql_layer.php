<?php
/**
 * Test strato SQL del modulo Orario (timetables) contro il MySQL remoto.
 * Stesse funzioni che usa l'app in produzione.
 */
declare(strict_types=1);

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

$u1 = 'S11160298X';
$u2 = 'S11160298Y';

echo "== 1. MySQL abilitato? ==\n";
db_sql_enabled() ? ok('db_sql_enabled() = true') : fail('MySQL non abilitato');

echo "== 2. Connessione TLS + tabella ==\n";
try {
    sql_timetable_ensure_table();
    $res = db_sql()->query('SELECT 1')->fetchColumn();
    (string) $res === '1' ? ok('SELECT 1 + tabella creata') : fail('SELECT 1 insolito');
} catch (Throwable $e) {
    fail('connessione/creazione: ' . $e->getMessage());
}

$timetable = [
    'classe' => '4 BINF',
    'giorni' => [
        'Lunedì' => [
            ['ora' => 1, 'materia' => 'Matematica', 'aula' => '303', 'docente' => 'Prof. Rossi', 'is_lab' => false],
        ],
        'Martedì' => [],
    ],
];
$meta = [
    'school_code' => 'PGIT00000',
    'class_name' => '4 BINF',
    'source_type' => 'upload',
    'source_url' => null,
    'source_hash' => str_repeat('a', 64),
    'model_used' => 'qwen3-vl',
    'last_scanned_at' => cm_datetime(),
    'next_scan_after' => TimetableOcr::nextWeeklyScanAfter(),
];

echo "== 3. Upsert (insert) $u1 ==\n";
try {
    sql_upsert_timetable($u1, $timetable, $meta);
    $row = sql_get_timetable($u1);
    $row !== null ? ok('riga presente') : fail('riga non trovata dopo upsert');
    json_decode($row['timetable_json'], true)['classe'] === '4 BINF' ? ok('JSON letto') : fail('JSON errato');
    $row['class_name'] === '4 BINF' ? ok('class_name letta') : fail('class_name errata: ' . var_export($row['class_name'], true));
    $row['source_hash'] === str_repeat('a', 64) ? ok('source_hash letta') : fail('hash errato');
} catch (Throwable $e) {
    fail('upsert: ' . $e->getMessage());
}

echo "== 4. Upsert (duplicate key update) $u1 ==\n";
try {
    $meta2 = $meta;
    $meta2['source_hash'] = str_repeat('b', 64);
    $meta2['model_used'] = 'qwen3-vl-v2';
    $meta2['next_scan_after'] = TimetableOcr::nextWeeklyScanAfter();
    sql_upsert_timetable($u1, $timetable, $meta2);
    $row = sql_get_timetable($u1);
    $row['source_hash'] === str_repeat('b', 64) ? ok('update su key esistente') : fail('upsert non ha aggiornato');
    count(db_sql()->query("SELECT COUNT(*) FROM timetables WHERE user_key = '$u1'")->fetchAll()) === 1
        ? ok('una sola riga (ON DUPLICATE KEY)')
        : fail('doppia riga: ON DUPLICATE KEY non funzionante');
} catch (Throwable $e) {
    fail('upsert 2: ' . $e->getMessage());
}

echo "== 5. findCachedByHash ==\n";
try {
    $hit = sql_find_timetable_by_hash(str_repeat('b', 64), '4 BINF');
    $hit !== null && $hit['user_key'] === $u1 ? ok('hit con classe normalizzata') : fail('hit mancato: ' . var_export($hit, true));
    $hit2 = sql_find_timetable_by_hash(str_repeat('b', 64), '4binf');
    $hit2 !== null ? ok('hit con classe "4binf" normalizzata') : fail('normalizzazione classe fallita');
    $miss = sql_find_timetable_by_hash(str_repeat('c', 64));
    $miss === null ? ok('hash sconosciuto -> null') : fail('dovrebbe essere null');
} catch (Throwable $e) {
    fail('findCachedByHash: ' . $e->getMessage());
}

echo "== 6. refresh scan ==\n";
try {
    $next = sql_mysql_datetime(TimetableOcr::nextWeeklyScanAfter());
    sql_refresh_timetable_scan($u1, $next);
    $row = sql_get_timetable($u1);
    $row['next_scan_after'] === sql_mysql_datetime($next) ? ok('next_scan_after aggiornato') : fail('refresh fallito: ' . var_export($row['next_scan_after'], true) . ' atteso ' . $next);
} catch (Throwable $e) {
    fail('refresh: ' . $e->getMessage());
}

echo "== 7. secondo utente $u2 (dedup cross-user) ==\n";
try {
    sql_upsert_timetable($u2, $timetable, $meta);
    $hit = sql_find_timetable_by_hash(str_repeat('a', 64), '4 BINF');
    $hit !== null && $hit['user_key'] === $u2 ? ok('cross-user hit su riga piu recente') : fail('cross-user errato: ' . var_export($hit, true));
    sql_delete_timetable($u2) ? ok('delete u2') : fail('delete u2 fallito');
    sql_get_timetable($u2) === null ? ok('u2 svuotata') : fail('u2 ancora presente');
} catch (Throwable $e) {
    fail('utente 2: ' . $e->getMessage());
}

echo "== 8. delete $u1 (pulizia) ==\n";
try {
    sql_delete_timetable($u1) ? ok('delete riuscita') : fail('delete fallita (riga mancante?)');
    sql_get_timetable($u1) === null ? ok('DB di nuovo vuoto') : fail('rimangono righe');
} catch (Throwable $e) {
    fail('delete: ' . $e->getMessage());
}

echo "\nTUTTI I TEST SQL TIMETABLE PASSATI\n";
