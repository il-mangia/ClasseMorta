<?php
/**
 * Test per sniff_file_type (rilevamento tipo file dai magic bytes).
 *
 * Uso:
 *   php tests/test_sniff_file_type.php
 */
declare(strict_types=1);

$cmConfig = [];
require_once __DIR__ . '/../src/helpers.php';

$passed = 0;
$failed = 0;

function expect_type(string $label, string $content, string $wantExt, string $wantMime): void
{
    global $passed, $failed;
    $t = sniff_file_type($content);
    if ($t['ext'] === $wantExt && $t['mime'] === $wantMime) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}: atteso {$wantExt}/{$wantMime}, ottenuto {$t['ext']}/{$t['mime']}\n";
    }
}

// Sintetici: solo i byte magic contano, il resto può essere filler.
expect_type('PDF', "%PDF-1.7 ..." . str_repeat('x', 64), 'pdf', 'application/pdf');
expect_type('PNG', "\x89PNG\r\n\x1a\n\x00\x00\x00" . str_repeat('x', 32), 'png', 'image/png');
expect_type('JPEG', "\xFF\xD8\xFF\xE0\x00\x10" . str_repeat('x', 32), 'jpg', 'image/jpeg');
expect_type('GIF', "GIF89a" . str_repeat('x', 16), 'gif', 'image/gif');

// OLE2: header 8 byte + stream names in chiaro.
expect_type('OLE Word', str_repeat("\xD0\xCF\x11\xE0", 2) . 'WordDocument' . str_repeat('x', 32), 'doc', 'application/msword');
expect_type('OLE Excel', str_repeat("\xD0\xCF\x11\xE0", 2) . 'Workbook' . str_repeat('x', 32), 'xls', 'application/vnd.ms-excel');
expect_type('OLE PowerPoint', str_repeat("\xD0\xCF\x11\xE0", 2) . 'PowerPoint' . str_repeat('x', 32), 'ppt', 'application/vnd.ms-powerpoint');

// OOXML: cartella radice nel primo local file header.
$zip = "PK\x03\x04" . str_pad("word/", 48) . str_repeat('x', 128);
expect_type('OOXML docx', $zip, 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
expect_type('OOXML xlsx', "PK\x03\x04" . str_pad("xl/", 48) . str_repeat('x', 128), 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
expect_type('OOXML pptx', "PK\x03\x04" . str_pad("ppt/", 48) . str_repeat('x', 128), 'pptx', 'application/vnd.openxmlformats-officedocument.presentationml.presentation');
expect_type('ZIP generico', "PK\x03\x04" . str_pad("somefile.txt", 48) . str_repeat('x', 128), 'zip', 'application/zip');

expect_type('Vuoto -> bin', '', 'bin', 'application/octet-stream');
expect_type('Sconosciuto -> bin', "qualcosa di casuale" . str_repeat('y', 32), 'bin', 'application/octet-stream');

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
