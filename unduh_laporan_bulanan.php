<?php
include_once 'cek_login.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

$db = new mysqli('localhost', 'root', '', 'perpustakan');
$db->set_charset('utf8mb4');
$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $bulan) || !checkdate((int) substr($bulan, 5, 2), 1, (int) substr($bulan, 0, 4))) {
    $bulan = date('Y-m');
}
$awal = $bulan . '-01';
$awal_dt = new DateTimeImmutable($awal);
$akhir = $awal_dt->modify('+1 month')->format('Y-m-d');
$nama_bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$periode = $nama_bulan[(int) $awal_dt->format('n') - 1] . ' ' . $awal_dt->format('Y');

$angka = static function ($db, $sql, $awal, $akhir) {
    $stmt = $db->prepare($sql);
    $stmt->bind_param('ss', $awal, $akhir);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0];
};
$ringkasan = [
    ['Peminjaman baru', $angka($db, 'SELECT COUNT(*) FROM peminjaman WHERE tgl_pinjam >= ? AND tgl_pinjam < ?', $awal, $akhir)],
    ['Buku dikembalikan', $angka($db, "SELECT COUNT(*) FROM peminjaman WHERE status='Dikembalikan' AND tgl_kembali_sebenarnya >= ? AND tgl_kembali_sebenarnya < ?", $awal, $akhir)],
    ['Pengembalian terlambat', $angka($db, "SELECT COUNT(*) FROM peminjaman WHERE status='Dikembalikan' AND denda > 0 AND tgl_kembali_sebenarnya >= ? AND tgl_kembali_sebenarnya < ?", $awal, $akhir)],
    ['Total denda dikenakan (Rp)', $angka($db, "SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE status='Dikembalikan' AND tgl_kembali_sebenarnya >= ? AND tgl_kembali_sebenarnya < ?", $awal, $akhir)],
    ['Denda diterima bulan ini (Rp)', $angka($db, "SELECT COALESCE(SUM(nominal),0) FROM pembayaran_denda WHERE jenis='Pembayaran' AND tanggal >= ? AND tanggal < ?", $awal, $akhir)],
    ['Denda belum lunas dari pengembalian bulan ini (Rp)', $angka($db, "SELECT COALESCE(SUM(GREATEST(p.denda-COALESCE(x.dibayar,0)-COALESCE(x.dibebaskan,0),0)),0) FROM peminjaman p LEFT JOIN (SELECT id_pinjam,SUM(CASE WHEN jenis='Pembayaran' THEN nominal ELSE 0 END) AS dibayar,SUM(CASE WHEN jenis='Pembebasan' THEN nominal ELSE 0 END) AS dibebaskan FROM pembayaran_denda GROUP BY id_pinjam) x ON x.id_pinjam=p.id_pinjam WHERE p.status='Dikembalikan' AND p.status_denda='Belum Lunas' AND p.tgl_kembali_sebenarnya >= ? AND p.tgl_kembali_sebenarnya < ?", $awal, $akhir)],
];
$populer_stmt = $db->prepare('SELECT b.judul, COUNT(*) AS jumlah FROM peminjaman p LEFT JOIN buku b ON p.id_buku=b.id_buku WHERE p.tgl_pinjam >= ? AND p.tgl_pinjam < ? GROUP BY p.id_buku,b.judul ORDER BY jumlah DESC,b.judul ASC LIMIT 5');
$populer_stmt->bind_param('ss', $awal, $akhir);
$populer_stmt->execute();
$populer = $populer_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$telat_stmt = $db->prepare("SELECT p.id_pinjam,p.NIM,a.nama AS nama_anggota,b.judul,p.tgl_kembali_seharusnya,p.tgl_kembali_sebenarnya,p.denda,p.status_denda,COALESCE(x.dibayar,0) AS dibayar,COALESCE(x.dibebaskan,0) AS dibebaskan,x.rincian_pembebasan FROM peminjaman p LEFT JOIN anggota a ON p.NIM=a.NIM LEFT JOIN buku b ON p.id_buku=b.id_buku LEFT JOIN (SELECT id_pinjam,SUM(CASE WHEN jenis='Pembayaran' THEN nominal ELSE 0 END) AS dibayar,SUM(CASE WHEN jenis='Pembebasan' THEN nominal ELSE 0 END) AS dibebaskan,GROUP_CONCAT(CASE WHEN jenis='Pembebasan' THEN CONCAT(DATE_FORMAT(tanggal,'%d-%m-%Y'),': ',alasan) END SEPARATOR ' | ') AS rincian_pembebasan FROM pembayaran_denda GROUP BY id_pinjam) x ON x.id_pinjam=p.id_pinjam WHERE p.status='Dikembalikan' AND p.denda>0 AND p.tgl_kembali_sebenarnya >= ? AND p.tgl_kembali_sebenarnya < ? ORDER BY p.tgl_kembali_sebenarnya DESC,p.id_pinjam DESC");
$telat_stmt->bind_param('ss', $awal, $akhir);
$telat_stmt->execute();
$terlambat = $telat_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$book = new Spreadsheet();
$sheet = $book->getActiveSheet();
$sheet->setTitle('Laporan Bulanan');
$sheet->mergeCells('A1:G1');
$sheet->setCellValue('A1', 'LAPORAN BULANAN LIBRASPACE');
$sheet->mergeCells('A2:G2');
$sheet->setCellValue('A2', 'Periode: ' . $periode);
$sheet->getStyle('A1:G1')->applyFromArray(['font'=>['bold'=>true,'size'=>16,'color'=>['rgb'=>'FFFFFF']],'fill'=>['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'AD1457']],'alignment'=>['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER]]);
$sheet->getStyle('A2:G2')->applyFromArray(['font'=>['bold'=>true,'color'=>['rgb'=>'AD1457']],'alignment'=>['horizontal'=>Alignment::HORIZONTAL_CENTER]]);
$sheet->getRowDimension(1)->setRowHeight(30);

$sheet->mergeCells('A4:B4');
$sheet->setCellValue('A4', 'RINGKASAN');
$sheet->fromArray(['Metrik','Jumlah'], null, 'A5');
foreach ($ringkasan as $i => [$label, $nilai]) {
    $row = 6 + $i;
    $sheet->setCellValue('A' . $row, $label);
    $sheet->setCellValue('B' . $row, $nilai);
}
$sheet->mergeCells('D4:G4');
$sheet->setCellValue('D4', 'BUKU TERPOPULER');
$sheet->fromArray(['No','Judul Buku','Jumlah Dipinjam'], null, 'D5');
foreach ($populer as $i => $buku) {
    $row = 6 + $i;
    $sheet->setCellValue('D' . $row, $i + 1);
    $sheet->setCellValue('E' . $row, $buku['judul'] ?? 'Buku dihapus');
    $sheet->setCellValue('F' . $row, (int) $buku['jumlah']);
    $sheet->setCellValue('G' . $row, 'kali');
}

$baris_judul_telat = max(14, 7 + count($populer) + 2);
$sheet->mergeCells('A' . $baris_judul_telat . ':K' . $baris_judul_telat);
$sheet->setCellValue('A' . $baris_judul_telat, 'RINCIAN PENGEMBALIAN TERLAMBAT');
$baris_header = $baris_judul_telat + 1;
$sheet->fromArray(['ID Transaksi','NIM','Nama Anggota','Judul Buku','Jatuh Tempo','Tanggal Kembali','Denda (Rp)','Dibayar (Rp)','Dikurangi (Rp)','Sisa (Rp)','Alasan Pengurangan'], null, 'A' . $baris_header);
$baris_data = $baris_header + 1;
foreach ($terlambat as $i => $item) {
    $row = $baris_data + $i;
    $sheet->setCellValue('A' . $row, (int) $item['id_pinjam']);
    $sheet->setCellValueExplicit('B' . $row, (string) $item['NIM'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValue('C' . $row, $item['nama_anggota'] ?? $item['NIM']);
    $sheet->setCellValue('D' . $row, $item['judul'] ?? 'Buku dihapus');
    $sheet->setCellValue('E' . $row, $item['tgl_kembali_seharusnya']);
    $sheet->setCellValue('F' . $row, $item['tgl_kembali_sebenarnya']);
    $sheet->setCellValue('G' . $row, (int) $item['denda']);
    $sheet->setCellValue('H' . $row, (int) $item['dibayar']);
    $sheet->setCellValue('I' . $row, (int) $item['dibebaskan']);
    $sheet->setCellValue('J' . $row, max(0, (int)$item['denda'] - (int)$item['dibayar'] - (int)$item['dibebaskan']));
    $sheet->setCellValue('K' . $row, $item['rincian_pembebasan'] ?? '');
}
if (!$terlambat) {
    $sheet->mergeCells('A' . $baris_data . ':K' . $baris_data);
    $sheet->setCellValue('A' . $baris_data, 'Tidak ada pengembalian terlambat pada bulan ini.');
}

$last_row = max($baris_data, $baris_data + count($terlambat) - 1);
foreach (['A'=>13,'B'=>18,'C'=>24,'D'=>34,'E'=>17,'F'=>17,'G'=>16,'H'=>16,'I'=>16,'J'=>16,'K'=>42] as $col => $width) {
    $sheet->getColumnDimension($col)->setWidth($width);
}
foreach (['A4:B4','D4:G4'] as $range) {
    $sheet->getStyle($range)->applyFromArray(['font'=>['bold'=>true,'color'=>['rgb'=>'FFFFFF']],'fill'=>['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'C21867']]]);
}
$sheet->getStyle('A5:B5')->applyFromArray(['font'=>['bold'=>true,'color'=>['rgb'=>'FFFFFF']],'fill'=>['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'E91E63']]]);
$sheet->getStyle('D5:G5')->applyFromArray(['font'=>['bold'=>true,'color'=>['rgb'=>'FFFFFF']],'fill'=>['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'E91E63']]]);
$sheet->getStyle('A' . $baris_judul_telat . ':K' . $baris_judul_telat)->applyFromArray(['font'=>['bold'=>true,'color'=>['rgb'=>'FFFFFF']],'fill'=>['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'C21867']]]);
$sheet->getStyle('A' . $baris_header . ':K' . $baris_header)->applyFromArray(['font'=>['bold'=>true,'color'=>['rgb'=>'FFFFFF']],'fill'=>['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'E91E63']]]);
$sheet->getStyle('A5:K' . $last_row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
$sheet->getStyle('A5:K' . $last_row)->getBorders()->getAllBorders()->getColor()->setRGB('F0CCD9');
for ($i = 0; $i < count($ringkasan); $i++) {
    if ($i % 2 === 1) {
        $row = 6 + $i;
        $sheet->getStyle('A' . $row . ':B' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF8FB');
    }
}
for ($i = 0; $i < count($populer); $i++) {
    if ($i % 2 === 1) {
        $row = 6 + $i;
        $sheet->getStyle('D' . $row . ':G' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF8FB');
    }
}
for ($i = 0; $i < count($terlambat); $i++) {
    if ($i % 2 === 1) {
        $row = $baris_data + $i;
        $sheet->getStyle('A' . $row . ':K' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF8FB');
    }
}
$sheet->getStyle('B9:B11')->getNumberFormat()->setFormatCode('#,##0');
$sheet->getStyle('G' . $baris_data . ':G' . $last_row)->getNumberFormat()->setFormatCode('#,##0');
$sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
$sheet->getPageSetup()->setFitToPage(true);
$sheet->getPageMargins()->setTop(0.35)->setBottom(0.35)->setLeft(0.3)->setRight(0.3);
$sheet->freezePane('A5');

if (ob_get_length()) {
    ob_end_clean();
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="laporan-bulanan-' . $bulan . '.xlsx"');
header('Cache-Control: max-age=0');
(new Xlsx($book))->save('php://output');
exit;
