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
// Usa pack() per generare i byte magic in modo affidabile.
expect_type('PDF', "%PDF-1.7 " . str_repeat('x', 64), 'pdf', 'application/pdf');
expect_type('PNG', "\x89PNG\r\n\x1a\n" . str_repeat('x', 32), 'png', 'image/png');
expect_type('JPEG', "\xFF\xD8\xFF\xE0\x00\x10JFIF" . str_repeat('x', 32), 'jpg', 'image/jpeg');
expect_type('GIF', "GIF89a" . str_repeat('x', 16), 'gif', 'image/gif');
expect_type('WebP', "RIFF\x00\x00\x00\x00WEBPVP8 " . str_repeat('x', 32), 'webp', 'image/webp');

// HEIC/HEIF: ftyp box (size + "ftyp" + brand)
$heic = pack('N', 16) . "ftypheic\x00\x00\x00\x00heic";
expect_type('HEIC', $heic . str_repeat('x', 32), 'heic', 'image/heic');

// AVIF: ftyp box with avif brand
$avif = pack('N', 16) . "ftypavif\x00\x00\x00\x00avif";
expect_type('AVIF', $avif . str_repeat('x', 32), 'avif', 'image/avif');

expect_type('BMP', "BM\x00\x00\x00\x00\x00\x00" . str_repeat('x', 32), 'bmp', 'image/bmp');

// TIFF: Little Endian (II) o Big Endian (MM)
$filler = str_repeat('x', 64);
expect_type('TIFF LE', "II\x2A\x00\x00\x00\x00" . $filler, 'tiff', 'image/tiff');
expect_type('TIFF BE', "MM\x00\x2A\x00\x00\x00" . $filler, 'tiff', 'image/tiff');

// OLE2 (legacy Office): rich header con nomi stream in chiaro
$ole = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
expect_type('OLE Word', $ole . 'WordDocument' . $filler, 'doc', 'application/msword');
expect_type('OLE Excel', $ole . 'Workbook' . $filler, 'xls', 'application/vnd.ms-excel');
expect_type('OLE PowerPoint', $ole . 'PowerPoint' . $filler, 'ppt', 'application/vnd.ms-powerpoint');

// OOXML: ZIP con cartella radice
$zip = "PK\x03\x04" . str_pad("word/", 48) . str_repeat('x', 128);
expect_type('OOXML docx', $zip, 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
expect_type('OOXML xlsx', "PK\x03\x04" . str_pad("xl/", 48) . str_repeat('x', 128), 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
expect_type('OOXML pptx', "PK\x03\x04" . str_pad("ppt/", 48) . str_repeat('x', 128), 'pptx', 'application/vnd.openxmlformats-officedocument.presentationml.presentation');
expect_type('ZIP generico', "PK\x03\x04" . str_pad("somefile.txt", 48) . str_repeat('x', 128), 'zip', 'application/zip');

expect_type('Vuoto -> bin', '', 'bin', 'application/octet-stream');
expect_type('Sconosciuto -> bin', "qualcosa di casuale" . $filler, 'bin', 'application/octet-stream');

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);