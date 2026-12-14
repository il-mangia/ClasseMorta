<?php
/**
 * Test della crittografia delle sessioni (src/Database.php).
 * Uso: php tests/test_encryption.php
 */
declare(strict_types=1);

$tempDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'classemorta_encrypt_test_' . bin2hex(random_bytes(6)) . '.db';
register_shutdown_function(static function () use ($tempDb): void {
    if (file_exists($tempDb)) {
        @unlink($tempDb);
    }
    $keyFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'session.key';
    if (file_exists($keyFile)) {
        @unlink($keyFile);
    }
});

$cmConfig = [
    'app_name' => 'ClasseMorta-Encrypt-Test',
    'debug' => true,
    'db_path' => $tempDb,
    'data_dir' => sys_get_temp_dir(),
    'session_encryption_key' => null, // Auto-generate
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

echo "Testing session encryption...\n\n";

// Test 1: Encrypt and decrypt a cookie value
$testCookie = 'PHPSESSID=abc123; expires=Wed, 09 Jun 2021 10:18:14 GMT';
$encrypted = session_encrypt($testCookie);
assert_same(false, $encrypted === $testCookie, 'encrypted value differs from plaintext');

$decrypted = session_decrypt($encrypted);
assert_same($testCookie, $decrypted, 'decrypt returns original value');

// Test 2: Empty values
assert_same('', session_encrypt(''), 'encrypt empty string returns empty string');
assert_same('', session_decrypt(''), 'decrypt empty string returns empty string');
assert_same('', session_decrypt('invalid-base64'), 'decrypt invalid base64 returns empty string');

// Test 3: Session creation stores encrypted cookie
$token = db_session_create('testuser', [
    'uid' => '12345',
    'ident' => 'S11160298X',
    'cookie' => 'PHPSESSID=test123'
], 3600);
assert_same(false, $token === null, 'session created with token');

// Test 4: Retrieving session decrypts the cookie
$session = db_session_get($token);
assert_same($token, $session['token'] ?? null, 'session token matches');
assert_same('PHPSESSID=test123', $session['cv_cookie'] ?? null, 'cv_cookie is decrypted on read');

// Test 5: Revocation returns the decrypted row
$revoked = db_session_revoke($token);
assert_same(false, $revoked === null, 'revoked session returned');
assert_same('PHPSESSID=test123', $revoked['cv_cookie'] ?? null, 'revoked session cv_cookie is decrypted');

echo "\nRisultato: {$passed} passati, {$failed} falliti\n";
exit($failed > 0 ? 1 : 0);