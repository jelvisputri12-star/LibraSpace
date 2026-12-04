<?php
// ===== KONEKSI DATABASE =====
if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
    $db_host = 'localhost';
    $db_user = 'root';
    $db_pass = '';
    $db_name = 'perpustakan';   // <-- ubah ini jika nama database berbeda

    $mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($mysqli->connect_errno) {
        die('Koneksi gagal: ' . $mysqli->connect_error);
    }
}

// ===== FUNGSI PESAN ERROR =====
function tampilkanError($pesan)
{
    echo "<div class='alert-error'>
            <h3>$pesan</h3>
            <a href='index.php?page=anggota'>&laquo; Kembali ke Daftar Anggota</a>
          </div>";
    exit();
}

// ===== AMBIL DATA =====
if (!isset($_GET['nim']) || trim($_GET['nim']) === '') {
    tampilkanError('Tentukan dulu data yang dicari!');
}

$nim_get = $_GET['nim'];
$stmt = $mysqli->prepare("SELECT * FROM ANGGOTA WHERE NIM = ?");
$stmt->bind_param('s', $nim_get);
$stmt->execute();
$hasil_ambil = $stmt->get_result();

if ($hasil_ambil->num_rows === 0) {
    tampilkanError('Data anggota dengan NIM tersebut tidak ditemukan!');
}

$row = $hasil_ambil->fetch_assoc();
$stmt->close();

$daftar_prodi = [
    'PMAT' => 'Pendidikan Matematika',
    'MAT'  => 'Matematika',
    'PFIS' => 'Pendidikan Fisika',
    'FIS'  => 'Fisika',
    'PKIM' => 'Pendidikan Kimia',
    'KIM'  => 'Kimia',
    'PBIO' => 'Pendidikan Biologi',
    'BIO'  => 'Biologi',
    'BTEK' => 'Bioteknologi',
    'PIPA' => 'Pendidikan IPA',
    'GIZI' => 'Gizi'
];
?>

<style>
    .form-card {
        max-width: 600px;
        margin: 20px auto;
        padding: 25px 30px;
        background: #fff;
        border: 1px solid #f8bbd0;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(233, 30, 99, 0.12);
        font-family: Arial, sans-serif;
    }
    .form-card h2 {
        margin-top: 0;
        color: #d81b60;
        border-bottom: 2px solid #f8bbd0;
        padding-bottom: 10px;
    }
    .form-card table { width: 100%; border-collapse: collapse; }
    .form-card td { padding: 8px 4px; vertical-align: middle; }
    .form-card td:first-child { width: 170px; font-weight: bold; color: #444; }
    .form-card td:nth-child(2) { width: 15px; text-align: center; }
    .form-card input[type="text"],
    .form-card input[type="email"],
    .form-card input[type="date"],
    .form-card select {
        width: 100%;
        padding: 8px 10px;
        border: 1px solid #f48fb1;
        border-radius: 6px;
        box-sizing: border-box;
    }
    .form-card input:focus,
    .form-card select:focus {
        outline: none;
        border-color: #d81b60;
        box-shadow: 0 0 0 3px rgba(216, 27, 96, 0.15);
    }
    .form-card input[disabled] { background: #fce4ec; color: #888; cursor: not-allowed; }
    .form-card .aksi { text-align: right; padding-top: 15px; }
    .btn {
        display: inline-block;
        padding: 8px 18px;
        border: none;
        border-radius: 6px;
        font-size: 14px;
        cursor: pointer;
        text-decoration: none;
    }
    .btn-simpan { background: #e91e63; color: #fff; }
    .btn-simpan:hover { background: #c2185b; }
    .btn-batal { background: #f5f5f5; color: #555; border: 1px solid #ddd; }
    .btn-batal:hover { background: #eee; }
    .alert-error { max-width: 600px; margin: 20px auto; text-align: center; }
    .alert-error h3 { color: #d32f2f; }
</style>

<div class="form-card">
    <h2>Form Edit Anggota Perpustakaan</h2>

    <form action="proses_edit.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="NIM_Asli" value="<?= htmlspecialchars($row['NIM']); ?>">

        <table>
            <tr>
                <td><label for="NIM">NIM</label></td>
                <td>:</td>
                <td><input type="text" id="NIM" value="<?= htmlspecialchars($row['NIM']); ?>" disabled></td>
            </tr>

            <tr>
                <td><label for="nama">Nama</label></td>
                <td>:</td>
                <td>
                    <input type="text" id="nama" name="nama" required
                           value="<?= htmlspecialchars($row['Nama']); ?>">
                </td>
            </tr>

            <tr>
                <td><label for="alamat">Alamat</label></td>
                <td>:</td>
                <td><input type="text" id="alamat" name="alamat" required
                           value="<?= htmlspecialchars($row['Alamat']); ?>"></td>
            </tr>
            <tr>
                <td><label for="nomor_HP">Nomor HP</label></td>
                <td>:</td>
                <td><input type="text" id="nomor_HP" name="nomor_HP" required
                           value="<?= htmlspecialchars($row['nomor_hp'] ?? $row['NomorHP'] ?? ''); ?>"></td>
            </tr>
            <tr>
                <td><label for="email">Email</label></td>
                <td>:</td>
                <td><input type="email" id="email" name="email" required
                           value="<?= htmlspecialchars($row['Email']); ?>"></td>
            </tr>
            <tr>
                <td><label for="tempat_lahir">Tempat Lahir</label></td>
                <td>:</td>
                <td><input type="text" id="tempat_lahir" name="tempat_lahir" required
                           value="<?= htmlspecialchars($row['TempatLahir']); ?>"></td>
            </tr>
            <tr>
                <td><label for="tanggal_lahir">Tanggal Lahir</label></td>
                <td>:</td>
                <td><input type="date" id="tanggal_lahir" name="tanggal_lahir" required
                           value="<?= htmlspecialchars($row['TanggalLahir']); ?>"></td>
            </tr>

            <tr>
                <td><label>Jenis Kelamin</label></td>
                <td>:</td>
                <td>
                    <label for="jk_laki">
                        <input type="radio" id="jk_laki" name="jenis_kelamin" value="L" required
                               <?= $row['JenisKelamin'] === 'L' ? 'checked' : ''; ?>> Laki-laki
                    </label>
                    &nbsp;&nbsp;
                    <label for="jk_perempuan">
                        <input type="radio" id="jk_perempuan" name="jenis_kelamin" value="P" required
                               <?= $row['JenisKelamin'] === 'P' ? 'checked' : ''; ?>> Perempuan
                    </label>
                </td>
            </tr>

            <tr>
                <td><label for="prodi">Program Studi (Prodi)</label></td>
                <td>:</td>
                <td>
                    <select id="prodi" name="prodi" required>
                        <option value="">-- Pilih Prodi --</option>
                        <?php foreach ($daftar_prodi as $kode => $nama_prodi): ?>
                            <option value="<?= $kode; ?>" <?= $kode === $row['Prodi'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($nama_prodi); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>

            <tr>
                <td><label for="foto_baru">File foto (tipe JPG)</label></td>
                <td>:</td>
                <td>
                    <?php
                    // PRAKTIKUM 7.8: Memeriksa data biner pada kolom img_foto
                    $isi_foto = $row['img_foto'] ?? null;

                    if (!empty($isi_foto)) {
                        echo "<img src='tampil_foto.php?nim=" . urlencode($row['NIM']) . "' alt='Foto Anggota' style='width: 130px; height: 180px; object-fit: cover; border-radius: 5px; border: 2px solid #ddd; margin-bottom: 10px;'><br>";
                    } else {
                        echo "<span style='display: inline-block; width: 130px; height: 180px; line-height: 180px; text-align: center; background-color: #f1f2f6; border: 2px solid #ddd; margin-bottom: 10px;'>Tidak ada foto</span><br>";
                    }
                    ?>

                    <!-- Input file untuk upload foto baru (opsional saat edit) -->
                    <input type="file" id="foto_baru" name="foto" accept="image/jpeg, image/jpg">
                </td>
            </tr>

            <tr>
                <td colspan="3" class="aksi">
                    <button type="submit" name="submit" class="btn btn-simpan">Update Data</button>
                    <a href="index.php?page=anggota" class="btn btn-batal">Batal</a>
                </td>
            </tr>
        </table>
    </form>
</div>