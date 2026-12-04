<?php
// file: ambil_foto.php (Praktikum 7.6 - Mengambil file image dari folder secara aman)
if (!isset($_GET['nim'])) {
    header("Location: index.php");
    exit();
}

include 'koneksi.php';

$nim = $mysqli->real_escape_string($_GET['nim']);
$pesanError = '';

$query = "SELECT Foto FROM ANGGOTA WHERE NIM = '$nim'";
$hasil = $mysqli->query($query);

if ($hasil && $hasil->num_rows > 0) {
    $row = $hasil->fetch_assoc();
    $nama_file = $row['Foto'];
    $mysqli->close();

    // Susun path ke folder tempat foto disimpan
    $direktori = "uploads/";
    $path_file = $direktori . $nama_file;

    // Cek apakah nama file tidak kosong DAN filenya benar-benar ada di folder
    if (!empty($nama_file) && file_exists($path_file)) {
        // Deteksi MIME Type file
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $path_file);
        finfo_close($finfo);

        // Kirim header agar browser mengenali file sebagai gambar
        header("Content-Type: " . $mime_type);
        header("Content-Length: " . filesize($path_file));
        // Jika ingin langsung ditampilkan di browser, ganti 'attachment' menjadi 'inline'
        header("Content-Disposition: inline; filename=" . $nama_file);

        // Baca dan tampilkan file fisik ke browser
        readfile($path_file);
        exit();
    } else {
        $pesanError = 'File foto fisik tidak ditemukan di folder server.';
    }
} else {
    $pesanError = 'Data anggota atau foto tidak terdaftar di database.';
}

if ($pesanError != '') {
    echo "<script>alert('Error: $pesanError'); window.history.back();</script>";
    exit();
}
?>