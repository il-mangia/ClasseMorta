<?php
/**
 * Test delle preferenze utente (src/Database.php, issue #34) su SQLite temporaneo.
 * Uso: php tests/test_preferences.php
 */
declare(strict_types=1);

$tempDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'classemorta_test_' . bin2hex(random_bytes(6)) . '.db';
register_shutdown_function(static function () use ($tempDb): void {
    if (file_exists($tempDb)) {
        @unlink($tempDb);
    }
});

$cmConfig = [
    'app_name' => 'ClasseMorta-Test',
    'debug' => true,
    'db_path' => $tempDb,
];

require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/Database.php';

$passed = 0;
$failed = 0;

function assert_same(mixed $expected, mixed $actual, string $label): void
{
    global $passed, $failed;
    if ($expected === $actual) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label} | expected=" . json_encode($expected) . " actual=" . json_encode($actual) . "\n";
    }
}

// Nessuna preferenza: mappa vuota.
assert_same([], get_user_preferences('giovanni'), 'nessuna preferenza -> []');

// Roundtrip set/get.
set_user_preference('giovanni', 'theme', 'dark');
set_user_preference('giovanni', 'clock', 'digital');
$prefs = get_user_preferences('giovanni');
assert_same('dark', $prefs['theme'] ?? null, 'theme salvato');
assert_same('digital', $prefs['clock'] ?? null, 'clock salvato');

// Sovrascrittura: stesso valore unico, niente duplicati.
set_user_preference('giovanni', 'theme', 'light');
$prefs = get_user_preferences('giovanni');
assert_same('light', $prefs['theme'] ?? null, 'theme sovrascritto');
assert_same(2, count($prefs), 'sovrascrittura senza duplicati');

// Isolamento tra utenti.
assert_same([], get_user_preferences('alessandro'), 'altro utente senza preferenze');
set_user_preference('alessandro', 'theme', 'auto');
assert_same('light', get_user_preferences('giovanni')['theme'] ?? null, 'preferenze separate per utente');

// Test get_user_preferences_readonly - non crea utenti se non esistono.
assert_same([], get_user_preferences_readonly('marco'), 'readonly: utente non esistente -> []');
assert_same([], get_user_preferences_readonly('luca'), 'readonly: altro utente non esistente -> []');

// Test che readonly non crea utenti (giovanni esiste ora grazie a set_user_preference).
$prefsReadOnly = get_user_preferences_readonly('giovanni');
assert_same('light', $prefsReadOnly['theme'] ?? null, 'readonly: recupera preferenze esistenti');

echo "\nRisultato: {$passed} passati, {$failed} falliti\n";
exit($failed > 0 ? 1 : 0);
