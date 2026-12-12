<?php
/**
 * Test unitari e integrazione SQLite + E2E opzionale Gemini Vision API per TimetableOcr.
 *
 * Uso:
 *   php tests/test_timetable_ocr.php           # solo unit + SQLite (offline)
 *   php tests/test_timetable_ocr.php --e2e     # include chiamata reale a Gemini Vision (usa GEMINI_API_KEY env)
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
    'gemini_api_key' => getenv('GEMINI_API_KEY') ?: '',
    'gemini_main_model' => 'gemini-3.8-flash',
    'gemini_fallback_models' => ['gemini-3.5-flash-lite', 'gemini-4-hydrogen', 'gemini-3.6-flash'],
    'timetable_cache_ttl_days' => 7,
];

require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/TimetableOcr.php';

$passed = 0;
$failed = 0;

function assert_true(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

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

function assert_throws(callable $fn, string $expectedClass, string $label): void
{
    global $passed, $failed;
    try {
        $fn();
        $failed++;
        echo "[FAIL] {$label} (nessuna eccezione lanciata)\n";
    } catch (Throwable $e) {
        if ($e instanceof $expectedClass) {
            $passed++;
            echo "[PASS] {$label}\n";
        } else {
            $failed++;
            echo "[FAIL] {$label} (eccezione inattesa: " . get_class($e) . ": {$e->getMessage()})\n";
        }
    }
}

// 1. canonicalizeDayName
assert_same('Lunedì', TimetableOcr::canonicalizeDayName('lunedi'), 'canonicalizeDayName lunedi');
assert_same('Lunedì', TimetableOcr::canonicalizeDayName('LUN.'), 'canonicalizeDayName LUN.');
assert_same('Martedì', TimetableOcr::canonicalizeDayName('martedì'), 'canonicalizeDayName martedì');
assert_same('Mercoledì', TimetableOcr::canonicalizeDayName('MER'), 'canonicalizeDayName MER');
assert_same('Giovedì', TimetableOcr::canonicalizeDayName('Giovedi'), 'canonicalizeDayName Giovedi');
assert_same('Venerdì', TimetableOcr::canonicalizeDayName('ven'), 'canonicalizeDayName ven');
assert_same('Sabato', TimetableOcr::canonicalizeDayName('SABATO'), 'canonicalizeDayName SABATO');

// 2. cleanRoom
assert_same('Palestra', TimetableOcr::cleanRoom('Palestra ITTS (P01)'), 'cleanRoom Palestra');
assert_same('Olmo 303', TimetableOcr::cleanRoom('OLMO 303 (lab. informatica)'), 'cleanRoom Olmo 303');
assert_same('B 010', TimetableOcr::cleanRoom('B 010 - P. T. EST) Lab. Reti'), 'cleanRoom B 010');
assert_same('C 170', TimetableOcr::cleanRoom('C 170 WIN - 1° P. OVEST'), 'cleanRoom C 170');
assert_same('Aula Magna', TimetableOcr::cleanRoom('Aula Magna (1° p. est)'), 'cleanRoom generica');

// 3. normalizeTimetableMultiHourSlots (split 2 ore + 3 ore, rimozione ricreazioni, orari custom)
$sampleRaw = [
    'classe' => '4 BINF',
    'giorni' => [
        [
            'giorno' => 'lunedi',
            'lezioni' => [
                ['ora' => 1, 'inizio' => '08:15', 'fine' => '09:10', 'materia' => 'ITALIANO', 'docenti' => ['Rossi'], 'aula' => 'A 101 - 1° P. OVEST'],
                ['ora' => 2, 'inizio' => '09:10', 'fine' => '10:05', 'materia' => 'MATEMATICA', 'docenti' => ['Bianchi'], 'aula' => 'A 101'],
                ['ora' => 3, 'inizio' => '10:05', 'fine' => '10:20', 'materia' => 'Ricreazione', 'docenti' => ['Verdi']],
                ['ora' => 3, 'inizio' => '10:20', 'fine' => '11:15', 'materia' => 'STORIA', 'docenti' => ['Rossi'], 'aula' => 'A 101'],
                ['ora' => 4, 'inizio' => '11:15', 'fine' => '12:10', 'materia' => 'INGLESE', 'docenti' => ['Neri'], 'aula' => 'A 101'],
                ['ora' => 5, 'inizio' => '12:10', 'fine' => '13:05', 'materia' => 'RELIGIONE', 'docenti' => ['Gialli'], 'aula' => 'A 101'],
            ],
        ],
        [
            'giorno' => 'martedi',
            'lezioni' => [
                // Blocco unito di 2 ore (1a + 2a: 08:15 - 10:05) su orario custom 08:15
                ['ora' => 1, 'inizio' => '08:15', 'fine' => '10:05', 'materia' => 'INFORMATICA LAB', 'docenti' => ['Buco', 'Verdi'], 'aula' => 'B 045 - P.T. EST', 'is_lab' => true],
                // Blocco unito di 3 ore (3a + 4a + 5a: 10:20 - 13:05)
                ['ora' => 3, 'inizio' => '10:20', 'fine' => '13:05', 'materia' => 'SISTEMI E RETI', 'docenti' => ['Conti'], 'aula' => 'C 170'],
            ],
        ],
    ],
];
$norm = TimetableOcr::normalizeTimetableMultiHourSlots($sampleRaw);
assert_same('Lunedì', $norm['giorni'][0]['giorno'], 'giorno 0 canonizzato');
assert_same(5, count($norm['giorni'][0]['lezioni']), 'ricreazione filtrata dal lunedì');
assert_same('Martedì', $norm['giorni'][1]['giorno'], 'giorno 1 canonizzato');
assert_same(5, count($norm['giorni'][1]['lezioni']), 'blocco 2h + blocco 3h splittati in 5 ore');
assert_same('08:15', $norm['giorni'][1]['lezioni'][0]['inizio'], 'ora 1 custom preservata');
assert_same('09:10', $norm['giorni'][1]['lezioni'][1]['inizio'], 'ora 2 splittata su orario custom');
assert_same('B 045', $norm['giorni'][1]['lezioni'][1]['aula'], 'aula normalizzata sulle ore splittate');
assert_same(true, $norm['giorni'][1]['lezioni'][1]['is_lab'], 'is_lab preservato');
assert_same('12:10', $norm['giorni'][1]['lezioni'][4]['inizio'], 'ora 5 splittata da blocco 3 ore');

// 3b. normalizeSubjectName (issue #36): "AAIRC" OCR -> "IRC / RELIGIONE", altri invariati
assert_same('IRC / RELIGIONE', TimetableOcr::normalizeSubjectName('AAIRC'), 'AAIRC corretto in IRC / RELIGIONE');
assert_same('IRC / RELIGIONE', TimetableOcr::normalizeSubjectName('AIRC'), 'AIRC corretto in IRC / RELIGIONE');
assert_same('IRC / RELIGIONE', TimetableOcr::normalizeSubjectName(' aairc '), 'AAIRC minuscolo con spazi corretto');
assert_same('MATEMATICA', TimetableOcr::normalizeSubjectName(' MATEMATICA '), 'materia normale invariata (solo trim)');
assert_same('MATEMATICA', TimetableOcr::normalizeSubjectName('MATE  MATICA'), 'MATE MATICA spezzato ricomposto (issue #37 secondaria)');
$normIrc = TimetableOcr::normalizeTimetableMultiHourSlots([
    'giorni' => [[
        'giorno' => 'martedi',
        'lezioni' => [
            ['ora' => 1, 'inizio' => '08:00', 'fine' => '08:54', 'materia' => 'AAIRC', 'docenti' => ['Rossi'], 'aula' => 'B 180'],
        ],
    ]],
]);
assert_same('IRC / RELIGIONE', $normIrc['giorni'][0]['lezioni'][0]['materia'], 'normalize applica la correzione AAIRC');

// 4. detectMimeFromBytes
assert_same('image/png', TimetableOcr::detectMimeFromBytes("\x89PNG\r\n\x1a\n" . str_repeat('0', 20)), 'detect PNG');
assert_same('image/jpeg', TimetableOcr::detectMimeFromBytes("\xFF\xD8\xFF\xE0" . str_repeat('0', 20)), 'detect JPEG');
assert_same('image/webp', TimetableOcr::detectMimeFromBytes("RIFF1234WEBP" . str_repeat('0', 20)), 'detect WebP');
assert_same('application/pdf', TimetableOcr::detectMimeFromBytes("%PDF-1.7\n" . str_repeat('0', 20)), 'detect PDF');
assert_throws(static fn() => TimetableOcr::detectMimeFromBytes('<html>not an image</html>'), TimetableOcrException::class, 'reject HTML payload');
assert_throws(static fn() => TimetableOcr::detectMimeFromBytes(''), TimetableOcrException::class, 'reject empty payload');

// 5. validateRemoteUrl SSRF checks
assert_throws(static fn() => TimetableOcr::validateRemoteUrl('http://127.0.0.1/secret'), TimetableOcrException::class, 'block 127.0.0.1');
assert_throws(static fn() => TimetableOcr::validateRemoteUrl('http://localhost/admin'), TimetableOcrException::class, 'block localhost');
assert_throws(static fn() => TimetableOcr::validateRemoteUrl('http://10.0.0.1/internal'), TimetableOcrException::class, 'block 10.0.0.1');
assert_throws(static fn() => TimetableOcr::validateRemoteUrl('http://192.168.1.1/router'), TimetableOcrException::class, 'block 192.168.1.1');
assert_throws(static fn() => TimetableOcr::validateRemoteUrl('http://169.254.169.254/latest/meta-data/'), TimetableOcrException::class, 'block metadata IP');
assert_throws(static fn() => TimetableOcr::validateRemoteUrl('file:///etc/passwd'), TimetableOcrException::class, 'block file:// scheme');
$resolvedExample = TimetableOcr::validateRemoteUrl('https://example.com/orario.pdf');
assert_same('example.com', $resolvedExample['host'], 'validateRemoteUrl host');
assert_same(443, $resolvedExample['port'], 'validateRemoteUrl porta default 443');
assert_true(count($resolvedExample['ips']) >= 1, 'validateRemoteUrl risolve almeno 1 IP pubblico');
assert_true(str_starts_with($resolvedExample['resolve_entries'][0] ?? '', 'example.com:443:'), 'validateRemoteUrl costruisce entry CURLOPT_RESOLVE 443');

$resolvedCustomPort = TimetableOcr::validateRemoteUrl('http://example.com:8080/orario.png');
assert_same(8080, $resolvedCustomPort['port'], 'validateRemoteUrl porta esplicita 8080');
assert_true(str_starts_with($resolvedCustomPort['resolve_entries'][0] ?? '', 'example.com:8080:'), 'validateRemoteUrl costruisce entry CURLOPT_RESOLVE 8080');

$resolvedLiteral = TimetableOcr::validateRemoteUrl('https://8.8.8.8/orario.png');
assert_same(['8.8.8.8'], $resolvedLiteral['ips'], 'validateRemoteUrl IP pubblico letterale');
assert_same([], $resolvedLiteral['resolve_entries'], 'validateRemoteUrl IP letterale non necessita CURLOPT_RESOLVE');

// 6. nextWeeklyScanAfter (lunedì 06:00 Europe/Rome)
$rome = new DateTimeZone('Europe/Rome');
$monBefore = new DateTimeImmutable('2026-12-07 05:30:00', $rome); // lunedì prima delle 06:00
$monAfter = new DateTimeImmutable('2026-12-07 14:30:00', $rome);  // lunedì dopo le 06:00
$sunEvening = new DateTimeImmutable('2026-12-06 20:00:00', $rome); // domenica sera

assert_same('2026-12-07T05:00:00', TimetableOcr::nextWeeklyScanAfter($monBefore), 'lunedì 05:30 -> stesso lunedì 06:00 Rome (05:00 UTC)');
assert_same('2026-12-14T05:00:00', TimetableOcr::nextWeeklyScanAfter($monAfter), 'lunedì 14:30 -> lunedì prossimo 06:00 Rome');
assert_same('2026-12-07T05:00:00', TimetableOcr::nextWeeklyScanAfter($sunEvening), 'domenica -> lunedì 06:00 Rome');

// 7. SQLite persistence & cross-user SHA-256 cache hit
$u1 = get_or_create_user('S100001');
$u2 = get_or_create_user('S100002');
$hash = hash('sha256', 'fake-image-bytes');

$saved1 = TimetableOcr::saveUserTimetable((int) $u1['id'], $norm, [
    'school_code' => 'PGIT00000',
    'class_name' => '4 BINF',
    'source_type' => 'upload',
    'source_hash' => $hash,
    'model_used' => 'gemini-3.8-flash',
]);
assert_same('4 BINF', $saved1['meta']['class_name'], 'saveUserTimetable class_name');
assert_same('PGIT00000', $saved1['meta']['school_code'], 'saveUserTimetable school_code');

$loaded1 = TimetableOcr::getUserTimetable((int) $u1['id']);
assert_true($loaded1 !== null && $loaded1['timetable']['classe'] === '4 BINF', 'getUserTimetable lettura');

$cacheHit = TimetableOcr::findCachedByHash($hash, '4binf');
assert_true($cacheHit !== null && $cacheHit['timetable']['classe'] === '4 BINF', 'findCachedByHash hit cross-user con normalizzazione classe');

$cacheMiss = TimetableOcr::findCachedByHash($hash, '5 AINF');
assert_same(null, $cacheMiss, 'findCachedByHash miss per classe diversa');

$deleted = TimetableOcr::deleteUserTimetable((int) $u1['id']);
assert_true($deleted, 'deleteUserTimetable elimina record');
assert_same(null, TimetableOcr::getUserTimetable((int) $u1['id']), 'getUserTimetable null dopo delete');

// 8. Provider routing, buildOpenAiEndpoint & decodeModelJson
$origConfig = $cmConfig;
assert_same('gemini', TimetableOcr::resolveProvider(), 'resolveProvider default auto senza base_url -> gemini');
$cmConfig['ocr_api_base_url'] = 'http://127.0.0.1:3001/v1';
assert_same('openai', TimetableOcr::resolveProvider(), 'resolveProvider auto con ocr_api_base_url -> openai');
$cmConfig = $origConfig;
$cmConfig['frellmapi_link'] = '127.0.0.1/v1';
$cmConfig['frellmapi_api_key'] = 'test-key';
assert_same('openai', TimetableOcr::resolveProvider(), 'resolveProvider auto con frellmapi_link -> openai');
$cmConfig['ocr_provider'] = 'gemini';
assert_same('gemini', TimetableOcr::resolveProvider(), 'resolveProvider override esplicito gemini');
$cmConfig['ocr_provider'] = 'frellmapi';
assert_same('openai', TimetableOcr::resolveProvider(), 'resolveProvider alias frellmapi -> openai');
$cmConfig = $origConfig;

assert_same('http://localhost:3001/v1/chat/completions', TimetableOcr::buildOpenAiEndpoint('http://localhost:3001/v1'), 'buildOpenAiEndpoint aggiunge /chat/completions');
assert_same('http://127.0.0.1/v1/chat/completions', TimetableOcr::buildOpenAiEndpoint('127.0.0.1/v1'), 'buildOpenAiEndpoint aggiunge http:// per IP locale senza schema');
assert_same('https://freellm.example.org/v1/chat/completions', TimetableOcr::buildOpenAiEndpoint('freellm.example.org/v1'), 'buildOpenAiEndpoint aggiunge https:// per host pubblico senza schema');
assert_same('http://localhost:3001/v1/chat/completions', TimetableOcr::buildOpenAiEndpoint('http://localhost:3001/v1/'), 'buildOpenAiEndpoint rimuove slash finale');
assert_same('https://proxy.example/v1/chat/completions', TimetableOcr::buildOpenAiEndpoint('https://proxy.example/v1/chat/completions'), 'buildOpenAiEndpoint preserva /chat/completions');
assert_throws(static fn() => TimetableOcr::buildOpenAiEndpoint('ftp://invalid.host/v1'), TimetableOcrException::class, 'buildOpenAiEndpoint blocca schema non http/https');

$decodedPure = TimetableOcr::decodeModelJson('{"classe":"4 BINF","giorni":[]}');
assert_same('4 BINF', $decodedPure['classe'] ?? null, 'decodeModelJson JSON puro');
$decodedFence = TimetableOcr::decodeModelJson("```json\n{\"classe\":\"4 BINF\",\"giorni\":[]}\n```");
assert_same('4 BINF', $decodedFence['classe'] ?? null, 'decodeModelJson markdown fence');
$decodedWrapped = TimetableOcr::decodeModelJson("Ecco il risultato richiesto:\n{\"classe\":\"4 BINF\",\"giorni\":[]}\nFine.");
assert_same('4 BINF', $decodedWrapped['classe'] ?? null, 'decodeModelJson testo intorno al JSON');

// 9. Test integrato FreeLLMAPI / OpenAI-compatible con mock HTTP locale
$sock = @stream_socket_server('tcp://127.0.0.1:0', $sockErrNo, $sockErrStr);
if ($sock !== false) {
    $sockName = stream_socket_get_name($sock, false);
    fclose($sock);
    $mockPort = (int) substr((string) strrchr((string) $sockName, ':'), 1);
    $mockRouter = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cm_openai_mock_' . bin2hex(random_bytes(5)) . '.php';
    $mockLog = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cm_openai_mock_' . bin2hex(random_bytes(5)) . '.log';
    register_shutdown_function(static function () use ($mockRouter, $mockLog): void {
        @unlink($mockRouter);
        @unlink($mockLog);
    });

    $mockLogLiteral = var_export($mockLog, true);
    $mockCode = "<?php\n\$mockLogPath = {$mockLogLiteral};\n" . <<<'PHP'
$raw = file_get_contents('php://input') ?: '';
$req = json_decode($raw, true);
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
file_put_contents($mockLogPath, json_encode([
    'uri' => $_SERVER['REQUEST_URI'] ?? '',
    'auth' => $auth,
    'model' => $req['model'] ?? null,
    'has_rf' => isset($req['response_format']),
    'part_types' => array_map(static fn($p) => $p['type'] ?? null, $req['messages'][0]['content'] ?? []),
]) . "\n", FILE_APPEND);

if ($auth !== 'Bearer test-unified-key') {
    http_response_code(401);
    echo json_encode(['error' => ['message' => 'Invalid key']]);
    exit;
}
$model = $req['model'] ?? '';
if ($model === 'qwen/qwen3-vl-overloaded') {
    http_response_code(429);
    echo json_encode(['error' => ['message' => 'Rate limited']]);
    exit;
}
if ($model === 'meta-llama/llama-4-scout' && isset($req['response_format'])) {
    http_response_code(400);
    echo json_encode(['error' => ['message' => 'response_format json_object not supported']]);
    exit;
}

header('Content-Type: application/json');
header('x-routed-via: openrouter/llama-4-scout');
echo json_encode([
    'id' => 'chatcmpl-mock',
    'model' => $model,
    'choices' => [[
        'message' => [
            'role' => 'assistant',
            'content' => json_encode([
                'classe' => '4 BINF',
                'giorni' => [[
                    'giorno' => 'lunedi',
                    'lezioni' => [[
                        'ora' => 1,
                        'inizio' => '08:00',
                        'fine' => '09:48',
                        'materia' => 'INFORMATICA',
                        'docenti' => ['Rossi'],
                        'aula' => 'B 010',
                    ]],
                ]],
            ]),
        ],
    ]],
]);
PHP;
    file_put_contents($mockRouter, $mockCode);

    $cmd = [PHP_BINARY, '-S', "127.0.0.1:{$mockPort}", $mockRouter];
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $mockProc = proc_open($cmd, $descriptors, $pipes);
    $ready = false;
    for ($i = 0; $i < 25; $i++) {
        usleep(100_000);
        $conn = @fsockopen('127.0.0.1', $mockPort, $en, $es, 0.2);
        if (is_resource($conn)) {
            fclose($conn);
            $ready = true;
            break;
        }
    }

    if ($ready && is_resource($mockProc)) {
        $cmConfig['ocr_provider'] = 'openai';
        $cmConfig['ocr_api_base_url'] = "http://127.0.0.1:{$mockPort}/v1";
        $cmConfig['ocr_api_key'] = 'test-unified-key';
        $cmConfig['ocr_main_model'] = 'qwen/qwen3-vl-overloaded';
        $cmConfig['ocr_fallback_models'] = ['meta-llama/llama-4-scout'];

        $uOpenAi = get_or_create_user('S_OPENAI_MOCK');
        $fakePng = "\x89PNG\r\n\x1a\n" . str_repeat('A', 64);
        $openAiRes = TimetableOcr::scanFromInput((int) $uOpenAi['id'], [
            'bytes' => $fakePng,
            'mime_type' => 'image/png',
            'target_class' => '4 BINF',
        ]);

        assert_true(($openAiRes['success'] ?? false) === true, 'OpenAI/FreeLLMAPI scanFromInput success');
        assert_same('openrouter/llama-4-scout', $openAiRes['meta']['model_used'] ?? null, 'OpenAI/FreeLLMAPI cattura header x-routed-via');
        assert_same('Lunedì', $openAiRes['timetable']['giorni'][0]['giorno'] ?? null, 'OpenAI/FreeLLMAPI normalizza giorno');
        assert_same(2, count($openAiRes['timetable']['giorni'][0]['lezioni'] ?? []), 'OpenAI/FreeLLMAPI splitta blocco 2h');

        $mockLines = array_values(array_filter(explode("\n", (string) @file_get_contents($mockLog))));
        assert_same(3, count($mockLines), 'OpenAI/FreeLLMAPI failover 429 + retry senza response_format');
        $lastReq = json_decode($mockLines[2] ?? '{}', true);
        assert_same('/v1/chat/completions', $lastReq['uri'] ?? null, 'OpenAI/FreeLLMAPI endpoint /v1/chat/completions');
        assert_same('Bearer test-unified-key', $lastReq['auth'] ?? null, 'OpenAI/FreeLLMAPI header Bearer unificato');
        assert_same(false, $lastReq['has_rf'] ?? true, 'OpenAI/FreeLLMAPI rimuove response_format al retry 400');
        assert_same(['text', 'image_url'], $lastReq['part_types'] ?? [], 'OpenAI/FreeLLMAPI invia image_url base64');

        // Secondo test con le chiavi esatte di Alessandro (frellmapi_link + frellmapi_api_key + default model auto)
        $cmConfig = $origConfig;
        $cmConfig['frellmapi_link'] = "127.0.0.1:{$mockPort}/v1";
        $cmConfig['frellmapi_api_key'] = 'test-unified-key';
        $uAle = get_or_create_user('S_ALESSANDRO_KEYS');
        $fakePng2 = "\x89PNG\r\n\x1a\n" . str_repeat('B', 64);
        $aleRes = TimetableOcr::scanFromInput((int) $uAle['id'], [
            'bytes' => $fakePng2,
            'mime_type' => 'image/png',
            'target_class' => '4 BINF',
        ]);
        assert_true(($aleRes['success'] ?? false) === true, 'FreeLLMAPI con frellmapi_link + frellmapi_api_key (default auto)');
        $mockLines2 = array_values(array_filter(explode("\n", (string) @file_get_contents($mockLog))));
        $lastAleReq = json_decode($mockLines2[count($mockLines2) - 1] ?? '{}', true);
        assert_same('auto', $lastAleReq['model'] ?? null, 'FreeLLMAPI usa modello default auto');

        proc_terminate($mockProc);
        proc_close($mockProc);
    } else {
        $failed++;
        echo "[FAIL] Impossibile avviare mock server OpenAI locale\n";
    }
    $cmConfig = $origConfig;
}

// 10. E2E reale Gemini Vision API (opzionale con --e2e)
$runE2e = in_array('--e2e', $argv ?? [], true);
if ($runE2e) {
    $sampleImg = 'd:\\Antigravity\\OrarioScuola\\scripts\\.cache\\latest_4_BINF.png';
    if (!is_file($sampleImg)) {
        echo "[SKIP] Immagine sample non trovata: {$sampleImg}\n";
    } elseif (trim((string) cm_config('gemini_api_key', '')) === '') {
        $failed++;
        echo "[FAIL] --e2e richiesto ma GEMINI_API_KEY non impostata\n";
    } else {
        $bytes = file_get_contents($sampleImg);
        $e2eRes = TimetableOcr::scanFromInput((int) $u2['id'], [
            'bytes' => $bytes,
            'mime_type' => 'image/png',
            'target_class' => '4 BINF',
            'force' => true,
        ]);
        assert_true(($e2eRes['success'] ?? false) === true, 'E2E Gemini scanFromInput success');
        assert_same(false, $e2eRes['cached'], 'E2E prima scansione non da cache');
        $tt = $e2eRes['timetable'] ?? [];
        assert_true(str_contains(strtoupper((string) ($tt['classe'] ?? '')), '4') && str_contains(strtoupper((string) ($tt['classe'] ?? '')), 'BINF'), 'E2E classe rilevata contiene 4 BINF');
        assert_true(is_array($tt['giorni'] ?? null) && count($tt['giorni']) >= 5, 'E2E almeno 5 giorni estratti');
        $days = array_map(static fn(array $d): string => (string) ($d['giorno'] ?? ''), $tt['giorni']);
        assert_true(in_array('Lunedì', $days, true) && in_array('Venerdì', $days, true), 'E2E giorni Lunedì e Venerdì presenti');

        // Seconda chiamata con altro utente -> deve colpire la cache SHA-256 senza chiamare Gemini
        $u3 = get_or_create_user('S100003');
        $cachedRes = TimetableOcr::scanFromInput((int) $u3['id'], [
            'bytes' => $bytes,
            'mime_type' => 'image/png',
            'target_class' => '4 BINF',
        ]);
        assert_same(true, $cachedRes['cached'], 'E2E seconda chiamata colpisce cache SHA-256');
        echo "[INFO] E2E modello usato: " . ($e2eRes['meta']['model_used'] ?? '?') . ", giorni estratti: " . implode(', ', $days) . "\n";
    }
}

echo "\nRisultato: {$passed} passati, {$failed} falliti\n";
exit($failed > 0 ? 1 : 0);
