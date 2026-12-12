<?php
/**
 * Test del rilevamento "IP segnalato" ClasseViva (src/ClasseVivaClient.php).
 * Solo risposte sintetiche, nessuna chiamata di rete: `php tests/test_classeviva_access_denied.php`
 */
declare(strict_types=1);

require_once __DIR__ . '/../src/ClasseVivaClient.php';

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

// Messaggio ufficiale di Spaggiari per IP segnalato.
assert_same(true, ClasseVivaClient::isAccessDeniedBody(
    'Access Denied: your IP address is flagged for possible suspicious internet activity'
), 'messaggio ufficiale IP segnalato');
assert_same(true, ClasseVivaClient::isAccessDeniedBody(
    '<html><body>ACCESS DENIED - suspicious activity detected</body></html>'
), 'maiuscolo con access denied + suspicious');
assert_same(true, ClasseVivaClient::isAccessDeniedBody(
    'error: flagged for possible suspicious behavior'
), 'flagged for possible suspicious');

// Rifiuto credenziali generico: resta falso (Routes risponde con il 401 generico).
assert_same(false, ClasseVivaClient::isAccessDeniedBody(
    '{"status":401,"error":"invalid credentials"}'
), 'JSON rifiuto credenziali non e IP segnalato');
assert_same(false, ClasseVivaClient::isAccessDeniedBody(''), 'corpo vuoto');
assert_same(false, ClasseVivaClient::isAccessDeniedBody(
    '<html><title>ClasseViva - Login</title><form>...</form></html>'
), 'pagina di login normale');
assert_same(false, ClasseVivaClient::isAccessDeniedBody(
    'Access Denied'
), 'solo access denied senza marcatore IP/sospetto: falso (niente falsi positivi)');

echo "\nRisultato: {$passed} passati, {$failed} falliti\n";
exit($failed > 0 ? 1 : 0);
