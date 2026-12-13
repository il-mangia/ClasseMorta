<?php
/** Test offline delle utility di normalizzazione dell’orario. */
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

// 6. nextWeeklyScanAfter (lunedì 06:00 Europe/Rome)
$rome = new DateTimeZone('Europe/Rome');
$monBefore = new DateTimeImmutable('2026-12-07 05:30:00', $rome); // lunedì prima delle 06:00
$monAfter = new DateTimeImmutable('2026-12-07 14:30:00', $rome);  // lunedì dopo le 06:00
$sunEvening = new DateTimeImmutable('2026-12-06 20:00:00', $rome); // domenica sera

assert_same('2026-12-07T05:00:00', TimetableOcr::nextWeeklyScanAfter($monBefore), 'lunedì 05:30 -> stesso lunedì 06:00 Rome (05:00 UTC)');
assert_same('2026-12-14T05:00:00', TimetableOcr::nextWeeklyScanAfter($monAfter), 'lunedì 14:30 -> lunedì prossimo 06:00 Rome');
assert_same('2026-12-07T05:00:00', TimetableOcr::nextWeeklyScanAfter($sunEvening), 'domenica -> lunedì 06:00 Rome');

assert_same(['x'=>1], TimetableOcr::decodeModelJson('{"x":1}'), 'decodifica JSON');
echo "\nRisultato: {$passed} passati, {$failed} falliti\n";
exit($failed > 0 ? 1 : 0);
