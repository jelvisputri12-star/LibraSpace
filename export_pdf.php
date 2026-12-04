<?php
include_once 'cek_login.php';
include 'koneksi.php';
include_once 'anggota_filter.php';

$filters = getAnggotaFilterValues();
$query = 'SELECT NIM, Nama, JenisKelamin, Alamat, Prodi FROM anggota' . buildAnggotaFilterWhere($mysqli, $filters) . ' ORDER BY NIM ASC';
$hasil = $mysqli->query($query);
if (!$hasil) {
    http_response_code(500);
    exit('Data anggota tidak dapat dibaca.');
}

function libraPdfTextValue($value)
{
    $value = (string) $value;
    if (function_exists('iconv')) {
        $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        if ($converted !== false) {
            return $converted;
        }
    }
    return preg_replace('/[^\x20-\x7E]/', '?', $value);
}

function libraPdfEscape($value)
{
    return str_replace(["\\", '(', ')', "\r", "\n"], ["\\\\", '\\(', '\\)', '', ' '], libraPdfTextValue($value));
}

function libraPdfWidth($text, $fontSize)
{
    return strlen($text) * $fontSize * 0.51;
}

function libraPdfWrap($value, $maxWidth, $fontSize)
{
    $value = trim(libraPdfTextValue($value));
    if ($value === '') {
        return [''];
    }

    $words = preg_split('/\s+/', $value);
    $lines = [];
    $line = '';
    foreach ($words as $word) {
        $candidate = $line === '' ? $word : $line . ' ' . $word;
        if ($line !== '' && libraPdfWidth($candidate, $fontSize) > $maxWidth) {
            $lines[] = $line;
            $line = $word;
        } else {
            $line = $candidate;
        }
    }
    if ($line !== '') {
        $lines[] = $line;
    }
    return $lines ?: [''];
}

function libraPdfText($x, $top, $text, $size, $font, $color)
{
    $baseline = 841.89 - $top - $size;
    $r = $color[0] / 255;
    $g = $color[1] / 255;
    $b = $color[2] / 255;
    return sprintf("q %.3f %.3f %.3f rg BT /%s %.2f Tf 1 0 0 1 %.2f %.2f Tm (%s) Tj ET Q\n", $r, $g, $b, $font, $size, $x, $baseline, libraPdfEscape($text));
}

function libraPdfRect($x, $top, $width, $height, $fill, $stroke = null)
{
    $y = 841.89 - $top - $height;
    $commands = '';
    if ($fill !== null) {
        $commands .= sprintf("q %.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f Q\n", $fill[0] / 255, $fill[1] / 255, $fill[2] / 255, $x, $y, $width, $height);
    }
    if ($stroke !== null) {
        $commands .= sprintf("q %.3f %.3f %.3f RG 0.45 w %.2f %.2f %.2f %.2f re S Q\n", $stroke[0] / 255, $stroke[1] / 255, $stroke[2] / 255, $x, $y, $width, $height);
    }
    return $commands;
}

function libraPdfPageHeader($totalRows, $columnWidths, &$tableY)
{
    $commands = libraPdfText(36, 34, 'LibraSpace', 17, 'F2', [177, 25, 91]);
    $commands .= libraPdfText(36, 55, 'Smart Library Management System', 8, 'F1', [119, 98, 109]);
    $commands .= libraPdfText(36, 83, 'Daftar Anggota Perpustakaan', 12, 'F2', [51, 39, 47]);
    $commands .= libraPdfText(36, 101, 'Total anggota: ' . $totalRows . '    |    Dicetak: ' . date('d-m-Y H:i'), 8.5, 'F1', [119, 98, 109]);

    $labels = ['No', 'NIM', 'Nama', 'Jenis Kelamin', 'Alamat', 'Prodi'];
    $tableY = 122;
    $x = 36;
    foreach ($labels as $i => $label) {
        $commands .= libraPdfRect($x, $tableY, $columnWidths[$i], 25, [196, 34, 105], [233, 166, 195]);
        $commands .= libraPdfText($x + 6, $tableY + 7, $label, 8.5, 'F2', [255, 255, 255]);
        $x += $columnWidths[$i];
    }
    $tableY += 25;
    return $commands;
}

$columnWidths = [32, 78, 104, 82, 162, 63];
$tableWidth = array_sum($columnWidths);
$rowFontSize = 8.5;
$lineHeight = 11.5;
$pages = [];
$pageStream = libraPdfPageHeader($hasil->num_rows, $columnWidths, $y);
$rowNumber = 1;

while ($row = $hasil->fetch_assoc()) {
    $values = [
        (string) $rowNumber,
        (string) $row['NIM'],
        (string) $row['Nama'],
        (string) $row['JenisKelamin'],
        (string) $row['Alamat'],
        (string) $row['Prodi'],
    ];
    $wrapped = [];
    foreach ($values as $i => $value) {
        $wrapped[$i] = libraPdfWrap($value, $columnWidths[$i] - 12, $rowFontSize);
    }
    $lineCount = max(array_map('count', $wrapped));
    $rowHeight = max(23, $lineCount * $lineHeight + 10);

    if ($y + $rowHeight > 780) {
        $pages[] = $pageStream;
        $pageStream = libraPdfPageHeader($hasil->num_rows, $columnWidths, $y);
    }

    $fill = ($rowNumber % 2 === 0) ? [255, 242, 248] : [255, 255, 255];
    $x = 36;
    foreach ($values as $i => $_value) {
        $pageStream .= libraPdfRect($x, $y, $columnWidths[$i], $rowHeight, $fill, [239, 211, 225]);
        foreach ($wrapped[$i] as $lineIndex => $line) {
            $pageStream .= libraPdfText($x + 6, $y + 5 + ($lineIndex * $lineHeight), $line, $rowFontSize, 'F1', [55, 45, 51]);
        }
        $x += $columnWidths[$i];
    }
    $y += $rowHeight;
    $rowNumber++;
}

if ($hasil->num_rows === 0) {
    $pageStream .= libraPdfRect(36, $y, $tableWidth, 34, [255, 250, 252], [239, 211, 225]);
    $pageStream .= libraPdfText(45, $y + 10, 'Belum ada data anggota.', 9, 'F1', [119, 98, 109]);
}
$pages[] = $pageStream;
$hasil->free();
$mysqli->close();

$objects = [];
$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
$pageReferences = [];
foreach ($pages as $index => $commands) {
    $pageNumber = 5 + ($index * 2);
    $contentNumber = $pageNumber + 1;
    $pageReferences[] = $pageNumber . ' 0 R';
    $commands .= "q 0.91 0.76 0.83 RG 0.6 w 36 38 m 559 38 l S Q\n";
    $commands .= libraPdfText(36, 796, 'LibraSpace  |  Laporan data anggota', 7.5, 'F1', [119, 98, 109]);
    $commands .= libraPdfText(515, 796, 'Halaman ' . ($index + 1) . ' / ' . count($pages), 7.5, 'F1', [119, 98, 109]);
    $objects[$pageNumber] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentNumber . ' 0 R >>';
    $objects[$contentNumber] = '<< /Length ' . strlen($commands) . ">>\nstream\n" . $commands . "endstream";
}
$objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageReferences) . '] /Count ' . count($pages) . ' >>';
$objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
$objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
ksort($objects);

$pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
$offsets = [0];
foreach ($objects as $number => $object) {
    $offsets[$number] = strlen($pdf);
    $pdf .= $number . " 0 obj\n" . $object . "\nendobj\n";
}
$xrefPosition = strlen($pdf);
$pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
for ($number = 1; $number <= count($objects); $number++) {
    $pdf .= sprintf('%010d 00000 n ', $offsets[$number]) . "\n";
}
$pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPosition . "\n%%EOF";

$filename = 'daftar_anggota_' . date('Y-m-d_H-i-s') . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store, max-age=0');
echo $pdf;
exit;
