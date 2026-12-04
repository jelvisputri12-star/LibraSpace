<?php
// file: proses_tambah.php  (Praktikum 7.7 - Simpan isi biner ke tabel BLOB)
// File ini BERDIRI SENDIRI, dipanggil oleh action form tambah_anggota.php (POST).

include_once 'cek_login.php';
include 'koneksi.php';
include_once 'catat_aktivitas.php';

if (!isset($_POST['submit'])) {
    $mysqli->close();
    header("Location: index.php");
    exit();
}

// 1. TANGKAP DATA
$nim           = trim($_POST['NIM'] ?? '');
$nama          = trim($_POST['nama'] ?? '');
$alamat        = trim($_POST['alamat'] ?? '');
$nomor_HP      = trim($_POST['nomor_HP'] ?? '');
$email         = trim($_POST['email'] ?? '');
$tempat_lahir  = trim($_POST['tempat_lahir'] ?? '');
$tgl_lahir     = trim($_POST['tanggal_lahir'] ?? '');
$jenis_kelamin = trim($_POST['jenis_kelamin'] ?? '');
$prodi         = trim($_POST['prodi'] ?? '');

$pesanError = "";
$dataImage  = null;

// 2. CEK APAKAH ADA FILE YANG DIUNGGAH
if (!isset($_FILES['foto']) || $_FILES['foto']['error'] === 4) {
    $pesanError = "File foto wajib diunggah!";
} else {
    $foto = $_FILES['foto'];

    // 3. CEK ERROR UPLOAD
    $daftar_error = array(
        1 => 'Ukuran file terlalu besar', 2 => 'Ukuran file terlalu besar',
        3 => 'Proses upload gagal',       4 => 'Tidak ada file yang diunggah',
        6 => 'Folder temporer tidak ada', 7 => 'Gagal menulis ke disk',
        8 => 'Upload dihentikan'
    );
    if ($foto['error'] > 0) {
        $pesanError = "Gagal upload: " . ($daftar_error[$foto['error']] ?? 'Error tidak diketahui');
    }

    // 4. VALIDASI UKURAN (maks 2 MB)
    $max_ukuran = 2 * 1024 * 1024;
    if ($pesanError == "" && $foto['size'] > $max_ukuran) {
        $pesanError = "Gagal upload: File terlalu besar. Maksimal 2 MB";
    }

    // 5. VALIDASI EKSTENSI
    $ekstensi = strtolower(pathinfo($foto['name'], PATHINFO_EXTENSION));
    if ($pesanError == "" && !in_array($ekstensi, ['jpg', 'jpeg'])) {
        $pesanError = "Ekstensi .$ekstensi tidak diizinkan";
    }

    // 6. VALIDASI MIME TYPE (dari isi file)
    $tmp_name = $foto['tmp_name'];
    if ($pesanError == "") {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_asli = finfo_file($finfo, $tmp_name);
        finfo_close($finfo);
        if (!in_array($mime_asli, ['image/jpeg'])) {
            $pesanError = "Tipe file ($mime_asli) tidak diizinkan";
        }
    }

    // 7. PASTIKAN BENAR-BENAR FILE HASIL UPLOAD
    if ($pesanError == "" && !is_uploaded_file($tmp_name)) {
        $pesanError = "File tidak valid, tidak ada file yang diupload";
    }

    // 8. BACA FILE BINER DAN AMANKAN DENGAN ADDSLASHES (PRAKTIKUM 7.7)
    if ($pesanError == "") {
        $isi_file_biner = file_get_contents($tmp_name);
        if ($isi_file_biner === false) {
            $pesanError = "Gagal membaca file biner";
        } else {
            // Amankan karakter khusus biner agar query aman
            $dataImage = addslashes($isi_file_biner);
        }
    }
}

// 10. INSERT KE DATABASE (Menyimpan data biner ke kolom img_foto)
$eksekusi = false;
$db_error = "";
if ($pesanError == "") {
    $query = "INSERT INTO ANGGOTA (NIM, Nama, Alamat, NomorHP, Email,
              TempatLahir, TanggalLahir, JenisKelamin, Prodi, img_foto)
              VALUES ('$nim', '$nama', '$alamat', '$nomor_HP', '$email',
                      '$tempat_lahir', '$tgl_lahir', '$jenis_kelamin', '$prodi', '$dataImage')";
    
    $eksekusi = $mysqli->query($query);
    if ($eksekusi) {
        catatAktivitas($mysqli, 'Tambah Anggota', 'Anggota', $nim, 'Menambahkan anggota ' . $nama . '.');
    }
    if (!$eksekusi) {
        $db_error = $mysqli->error;
    }
} else {
    $db_error = $pesanError;
}

$mysqli->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Memproses...</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background-color: #f4f6f9; font-family: Arial, sans-serif; margin: 0; padding: 0; }
    </style>
</head>
<body>
<script>
<?php if ($eksekusi): ?>
    Swal.fire({
        title: 'Berhasil!',
        text: 'Data anggota dan foto biner telah sukses disimpan ke database.',
        icon: 'success',
        confirmButtonText: 'Tutup',
        confirmButtonColor: '#e91e63',
        allowOutsideClick: false
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'index.php?page=anggota';
        }
    });
<?php else: ?>
    var pesanError = <?php echo json_encode("Data gagal disimpan. Detail: " . $db_error); ?>;
    Swal.fire({
        title: 'Gagal!',
        text: pesanError,
        icon: 'error',
        confirmButtonText: 'Kembali Perbaiki Data',
        confirmButtonColor: '#c0392b',
        allowOutsideClick: false
    }).then((result) => {
        if (result.isConfirmed) {
            window.history.back();
        }
    });
<?php endif; ?>
</script>
</body>
</html>
