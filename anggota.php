<?php
include_once 'cek_login.php';
// file: anggota.php
// 1. Panggil file koneksi database
include 'koneksi.php';

// Filter yang sama dipakai oleh tabel dan kedua format export.
include_once 'anggota_filter.php';
$filters = getAnggotaFilterValues();
$kata_kunci = $filters['cari'];
$prodi_options = getAnggotaProdiOptions($mysqli);
$query = 'SELECT * FROM anggota' . buildAnggotaFilterWhere($mysqli, $filters) . ' ORDER BY NIM ASC';

// 4. Eksekusi Query
$result = $mysqli->query($query);
?>

<div class="kartu-anggota">
    <h2 class="judul-halaman"><i class="fa-solid fa-users"></i> Data Anggota Perpustakaan</h2>

    <!-- Form Pencarian -->
    <!-- (Action dikosongkan agar memproses halaman ini sendiri) -->
    <?php
    $queryExport = buildAnggotaExportQueryString($filters);
    $suffixExport = $queryExport !== '' ? '?' . htmlspecialchars($queryExport, ENT_QUOTES, 'UTF-8') : '';
    $adaFilter = $filters['cari'] !== '' || $filters['jenis_kelamin'] !== '' || $filters['prodi'] !== '';
    ?>
    <div class="anggota-toolbar">
        <form action="" method="GET" class="anggota-filter-form">
            <input type="hidden" name="page" value="anggota">
            <label class="filter-field filter-search"><span>Cari anggota</span>
                <input type="search" name="cari" placeholder="Cari NIM atau nama..." value="<?= htmlspecialchars($kata_kunci, ENT_QUOTES, 'UTF-8'); ?>">
            </label>
            <label class="filter-field"><span>Jenis Kelamin</span>
                <select name="jenis_kelamin">
                    <option value="">Semua jenis kelamin</option>
                    <option value="L" <?= $filters['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                    <option value="P" <?= $filters['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan</option>
                </select>
            </label>
            <label class="filter-field"><span>Prodi</span>
                <select name="prodi">
                    <option value="">Semua prodi</option>
                    <?php foreach ($prodi_options as $prodi): ?>
                        <option value="<?= htmlspecialchars($prodi, ENT_QUOTES, 'UTF-8'); ?>" <?= $filters['prodi'] === $prodi ? 'selected' : ''; ?>><?= htmlspecialchars($prodi, ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="filter-apply"><i class="fa-solid fa-filter"></i> Terapkan</button>
            <?php if ($adaFilter): ?><a href="index.php?page=anggota" class="filter-reset">Reset</a><?php endif; ?>
        </form>
        <div class="anggota-actions">
            <a href="export_excel.php<?= $suffixExport; ?>" class="export-download export-xlsx"><i class="fa-solid fa-file-excel"></i> Unduh Excel</a>
            <a href="export_pdf.php<?= $suffixExport; ?>" class="export-download export-pdf"><i class="fa-solid fa-file-pdf"></i> Unduh PDF</a>
            <a href="index.php?page=tambah_anggota" class="tombol-tambah"><i class="fa-solid fa-user-plus"></i> Tambah Anggota</a>
        </div>
    </div>
    <p class="export-note"><?= $adaFilter ? 'Berkas unduhan mengikuti filter yang dipilih.' : 'Tanpa filter, berkas unduhan memuat semua anggota.'; ?></p>

    <!-- Tabel Data -->
    <div class="pembungkus-tabel">
        <table class="tabel-data">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIM</th>
                    <th>Nama Lengkap</th>
                    <th>Jenis Kelamin</th>
                    <th>Prodi</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Cek apakah ada data yang ditemukan
                if ($result->num_rows > 0) {
                    $no = 1;
                    // Lakukan perulangan untuk mencetak setiap baris data
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . $no++ . "</td>";
                        echo "<td>" . htmlspecialchars($row['NIM']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Nama']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['JenisKelamin']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Prodi']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['Alamat']) . "</td>";
                        // Kolom Aksi untuk Edit dan Hapus
                        echo "<td class='sel-aksi'>
                                <a href='index.php?page=edit_anggota&nim=" . urlencode($row['NIM']) . "' class='aksi-edit'>Edit</a>
                                <a href='index.php?page=riwayat_anggota&nim=" . urlencode($row['NIM']) . "' class='aksi-riwayat'>Riwayat</a>
                                <a href='hapus_anggota.php?nim=" . urlencode($row['NIM']) . "' class='aksi-hapus konfirmasi-hapus-anggota'
                                   data-nama='" . htmlspecialchars($row['Nama'], ENT_QUOTES, 'UTF-8') . "'>Hapus</a>
                              </td>";
                        echo "</tr>";
                    }
                } else {
                    // Jika tabel kosong atau pencarian tidak ditemukan
                    echo "<tr><td colspan='7' class='baris-kosong'>Tidak ada data yang ditemukan.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php $mysqli->close(); ?>

<style>
/* Kartu pembungkus halaman, senada dengan kartu pada form tambah anggota */
.kartu-anggota {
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
    margin: 0 0 18px 0;
    font-size: 22px;
    background: linear-gradient(90deg, #ad1457, #ec407a);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

/* Baris form pencarian + tombol tambah, sejajar horizontal */
.form-cari {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 18px;
}

.form-cari form {
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-cari input[type="text"] {
    padding: 9px 14px;
    width: 240px;
    border: 2px solid #f3c2d4;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
    background-color: #fff8fa;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}

.form-cari input[type="text"]:focus {
    border-color: #e91e63;
    box-shadow: 0 0 0 4px rgba(233, 30, 99, 0.15);
}

.form-cari button {
    padding: 9px 18px;
    border: none;
    border-radius: 8px;
    background: linear-gradient(90deg, #e91e63, #ff4081);
    color: #ffffff;
    font-weight: 700;
    cursor: pointer;
    transition: transform 0.2s ease, box-shadow 0.3s ease;
}

.form-cari button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(233, 30, 99, 0.35);
}

.tautan-reset {
    color: #c0392b;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

.tautan-reset:hover {
    text-decoration: underline;
}

/* Tombol tambah anggota di kanan form pencarian */
.tombol-tambah {
    text-decoration: none;
    padding: 9px 18px;
    border-radius: 8px;
    background: #ffffff;
    color: #ad1457;
    border: 2px solid #f3c2d4;
    font-weight: 700;
    font-size: 13px;
    transition: background-color 0.3s ease, transform 0.2s ease;
}

.tombol-tambah:hover {
    background-color: #fce4ec;
    transform: translateY(-2px);
}

/* Tabel data bisa digeser horizontal di layar kecil */
.pembungkus-tabel {
    overflow-x: auto;
}

.tabel-data {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.tabel-data th {
    background-color: #ad1457;
    color: #ffffff;
    padding: 12px 10px;
    text-align: left;
    white-space: nowrap;
}

.tabel-data td {
    padding: 10px;
    border-bottom: 1px solid #f3c2d4;
    color: #4a3038;
}

/* Baris selang-seling agar mudah dibaca */
.tabel-data tbody tr:nth-child(even) {
    background-color: #fff8fa;
}

.tabel-data tbody tr:hover {
    background-color: #fce4ec;
}

.baris-kosong {
    text-align: center;
    font-style: italic;
    color: #9c6b7c;
    padding: 20px;
}

.sel-aksi a {
    text-decoration: none;
    font-weight: 600;
    margin-right: 10px;
    font-size: 13px;
}

.aksi-edit {
    color: #1976d2;
}
.aksi-riwayat { color:#a91f58; }

.aksi-edit:hover {
    text-decoration: underline;
}

.aksi-hapus {
    color: #c0392b;
}

.aksi-hapus:hover {
    text-decoration: underline;
}

.judul-halaman i { margin-right: 8px; color: #c21867; -webkit-text-fill-color: #c21867; }
.anggota-toolbar { display: grid; gap: 12px; margin: 20px 0 4px; }
.anggota-filter-form { display: flex; align-items: end; flex-wrap: wrap; gap: 10px; padding: 14px; border: 1px solid #f1dce6; border-radius: 13px; background: #fff9fc; }
.filter-field { display: flex; flex: 1 1 145px; min-width: 135px; flex-direction: column; gap: 6px; color: #765e69; font-size: 11px; font-weight: 700; }
.filter-search { flex: 1.3 1 190px; }
.filter-field input, .filter-field select { width: 100%; min-width: 0; height: 40px; padding: 0 11px; border: 1px solid #efd8e3; border-radius: 9px; background: #fffafd; color: #493841; font-size: 12px; }
.filter-apply, .filter-reset { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 40px; padding: 0 14px; border-radius: 9px; font-size: 12px; font-weight: 700; text-decoration: none; }
.filter-apply { border: 0; background: linear-gradient(115deg, #a91f58, #df3978); color: #fff; cursor: pointer; }
.filter-reset { border: 1px solid #efd8e3; background: #fff; color: #8a5c70; }
.anggota-actions { display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 9px; }
.export-download { display: inline-flex; align-items: center; gap: 7px; padding: 9px 13px; border: 1px solid #edcbdc; border-radius: 9px; background: #fff7fb; color: #a91f58; font-size: 12px; font-weight: 700; text-decoration: none; }
.export-download:hover { background: #ffeaf3; border-color: #df8fb1; }
.export-xlsx i { color: #287a57; }
.export-pdf i { color: #c3305f; }
.anggota-actions .tombol-tambah { display: inline-flex; align-items: center; gap: 7px; }
.export-note { margin: 0 0 14px; color: #8a7881; font-size: 11px; text-align: right; }
@media (max-width: 760px) {
    .anggota-filter-form { align-items: stretch; }
    .filter-field, .filter-search { flex: 1 1 calc(50% - 10px); }
    .filter-apply, .filter-reset { flex: 1 1 auto; }
    .anggota-actions { justify-content: flex-start; }
    .export-note { text-align: left; }
}
@media (max-width: 480px) {
    .anggota-filter-form { display: grid; grid-template-columns: 1fr; }
    .filter-field, .filter-search { min-width: 0; }
    .anggota-actions > * { flex: 1 1 auto; }
}
</style>
<script>
document.querySelectorAll('.konfirmasi-hapus-anggota').forEach(function (link) {
    link.addEventListener('click', function (event) {
        event.preventDefault();
        Swal.fire({title:'Hapus anggota?',text:'Data ' + (link.dataset.nama || 'anggota ini') + ' akan dihapus dari daftar.',icon:'warning',iconColor:'#c21867',showCancelButton:true,confirmButtonText:'Ya, hapus',cancelButtonText:'Batal',confirmButtonColor:'#c21867',cancelButtonColor:'#9b8790',reverseButtons:true,customClass:{popup:'swal-pink'}}).then(function(result){
            if (result.isConfirmed) window.location.href = link.href;
        });
    });
});
</script>
