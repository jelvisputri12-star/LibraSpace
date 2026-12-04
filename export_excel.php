<?php
include_once 'cek_login.php';
require 'vendor/autoload.php';
include_once 'anggota_filter.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

$spreadsheet = new Spreadsheet();
$spreadsheet->setActiveSheetIndex(0);
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Data Anggota');

include("koneksi.php");
$filters = getAnggotaFilterValues();
$query = 'SELECT NIM, Nama, JenisKelamin, Alamat, Prodi FROM anggota' . buildAnggotaFilterWhere($mysqli, $filters) . ' ORDER BY NIM ASC';
$hasil = $mysqli->query($query) or die($mysqli->error);

$sheet->setCellValue('A1', 'Universitas Negeri Malang');
$sheet->setCellValue('A2', 'Jl. Semarang 5 Malang');
$sheet->setCellValue('A4', 'Daftar Anggota Perpustakaan');
$sheet->mergeCells('A4:F4');
$sheet->getStyle('A1:F4')->getFont()->setBold(true);
$sheet->getStyle('A1:F4')->getFont()->getColor()->setRGB('C71585');
$sheet->getStyle('A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('A4')->getFont()->setSize(13);

$sheet->getColumnDimension('A')->setWidth(6);
$sheet->getColumnDimension('B')->setWidth(15);
$sheet->getColumnDimension('C')->setWidth(22);
$sheet->getColumnDimension('D')->setWidth(17);
$sheet->getColumnDimension('E')->setWidth(32);
$sheet->getColumnDimension('F')->setWidth(12);

$judul = array('No', 'NIM', 'Nama', 'Jenis Kelamin', 'Alamat', 'Prodi');
for ($i = 0; $i < 6; $i++) {
    $sheet->setCellValue([$i + 1, 6], $judul[$i]);
}

$sheet->getStyle('A6:F6')->getFont()->setBold(true);
$sheet->getStyle('A6:F6')->getFont()->getColor()->setRGB('FFFFFF');
$sheet->getStyle('A6:F6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('A6:F6')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
$sheet->getStyle('A6:F6')->getFill()->setFillType(Fill::FILL_SOLID);
$sheet->getStyle('A6:F6')->getFill()->getStartColor()->setRGB('FF69B4');
$sheet->getRowDimension('6')->setRowHeight(24);

$baris = 7;
$no_baris = 1;
while ($data = $hasil->fetch_array()) {
    $sheet->setCellValue('A' . $baris, $no_baris);
    $sheet->setCellValueExplicit('B' . $baris, $data[0], DataType::TYPE_STRING);
    $sheet->setCellValue('C' . $baris, $data[1]);
    $sheet->setCellValue('D' . $baris, $data[2]);
    $sheet->setCellValue('E' . $baris, $data[3]);
    $sheet->setCellValue('F' . $baris, $data[4]);

    if ($no_baris % 2 == 0) {
        $sheet->getStyle('A' . $baris . ':F' . $baris)->getFill()->setFillType(Fill::FILL_SOLID);
        $sheet->getStyle('A' . $baris . ':F' . $baris)->getFill()->getStartColor()->setRGB('FFF0F5');
    }

    $sheet->getRowDimension($baris)->setRowHeight(20);
    $no_baris++;
    $baris++;
}

$rangeTabel = 'A6:F' . ($baris - 1);
$sheet->getStyle($rangeTabel)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
$sheet->getStyle($rangeTabel)->getBorders()->getAllBorders()->getColor()->setRGB('DB7093');

$sheet->getStyle('A7:B' . ($baris - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('F7:F' . ($baris - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('A7:F' . ($baris - 1))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

$sheet->getPageMargins()->setTop(1);
$sheet->getPageMargins()->setRight(0.75);
$sheet->getPageMargins()->setLeft(0.75);
$sheet->getPageMargins()->setBottom(1);
$sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);

$namafile = 'data_anggota_' . date('Y-m-d_H-i-s') . '.xlsx';
$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $namafile . '"');
header('Cache-Control: private, no-store, max-age=0');
$writer->save('php://output');
$hasil->free();
$mysqli->close();
$spreadsheet->disconnectWorksheets();
exit;
