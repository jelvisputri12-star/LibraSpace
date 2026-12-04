<?php
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// Otomatis ambil file data_anggota_*.xlsx terbaru di folder proyek
$daftarFile = glob('data_anggota_*.xlsx');
rsort($daftarFile);
$inputFileName = $daftarFile[0] ?? '';
?>

<div class="kartu-excel">
    <h2 class="judul-halaman">📊 Data Anggota dari File Excel</h2>

    <?php if ($inputFileName != '' && file_exists($inputFileName)): ?>
        <p class="info-file">Membaca file: <b><?= htmlspecialchars($inputFileName); ?></b></p>

        <?php
        $reader = new Xlsx();
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($inputFileName);
        $spreadsheet->setActiveSheetIndex(0);
        $sheet = $spreadsheet->getActiveSheet();

        $brsMax = $sheet->getHighestRow();
        $klmMax = $sheet->getHighestColumn();
        $klmMaxIndex = Coordinate::columnIndexFromString($klmMax);
        ?>

        <div class="pembungkus-tabel">
            <table class="tabel-pink">
                <thead>
                    <tr>
                        <?php
                        // Header tabel berada di baris ke-6 pada file Excel
                        for ($klm = 1; $klm <= $klmMaxIndex; $klm++) {
                            $data = $sheet->getCell([$klm, 6])->getValue();
                            echo "<th>" . htmlspecialchars((string)$data) . "</th>";
                        }
                        ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Isi data dimulai dari baris ke-7 sampai baris terakhir
                    for ($brs = 7; $brs <= $brsMax; $brs++) {
                        echo "<tr>";
                        for ($klm = 1; $klm <= $klmMaxIndex; $klm++) {
                            $data = $sheet->getCell([$klm, $brs])->getValue();
                            echo "<td>" . htmlspecialchars((string)$data) . "</td>";
                        }
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="pesan-kosong">
            Belum ada file Excel <b>data_anggota_*.xlsx</b>. Silakan klik menu <b>Export Anggota (Excel)</b> terlebih dahulu.
        </div>
    <?php endif; ?>
</div>

<style>
.kartu-excel {
    max-width: 900px;
    margin: 30px auto;
    padding: 26px 30px;
    background: #ffffff;
    border-radius: 18px;
    box-shadow: 0 10px 30px rgba(216, 27, 96, 0.18);
    border-top: 6px solid #e91e63;
    font-family: Arial, Helvetica, sans-serif;
}

.judul-halaman {
    margin: 0 0 10px 0;
    font-size: 22px;
    background: linear-gradient(90deg, #ad1457, #ec407a);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.info-file {
    margin: 0 0 18px 0;
    font-size: 13px;
    color: #8a6270;
    background: #fff0f5;
    padding: 8px 14px;
    border-radius: 8px;
    border: 1px solid #fbd7e4;
    display: inline-block;
}

.pembungkus-tabel {
    overflow-x: auto;
}

.tabel-pink {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.tabel-pink th {
    background: linear-gradient(90deg, #ad1457, #e91e63);
    color: #ffffff;
    padding: 12px 10px;
    text-align: left;
    white-space: nowrap;
}

.tabel-pink td {
    padding: 10px;
    border-bottom: 1px solid #f3c2d4;
    color: #4a3038;
}

.tabel-pink tbody tr:nth-child(even) {
    background-color: #fff8fa;
}

.tabel-pink tbody tr:hover {
    background-color: #fce4ec;
}

.pesan-kosong {
    padding: 18px;
    background: #fff0f5;
    border: 2px solid #fbd7e4;
    border-radius: 12px;
    color: #ad1457;
    font-size: 14px;
}
</style>