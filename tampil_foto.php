<?php
// file: tampil_foto.php (Praktikum 7.8 - Membaca data image dari tabel BLOB)
if (!isset($_GET['nim'])) {
    header("Location: index.php");
    exit();
}

include 'koneksi.php';

$nim = $mysqli->real_escape_string($_GET['nim']);
$pesanError = '';

$query = "SELECT img_foto FROM ANGGOTA WHERE NIM = '$nim'";
$hasil = $mysqli->query($query);

if ($hasil && $hasil->num_rows > 0) {
    $row = $hasil->fetch_assoc();
    $mysqli->close();

    $isi_foto = $row['img_foto'];

    if (!empty($isi_foto)) {
        // Deteksi MIME Type langsung dari buffer memori (RAM)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_buffer($finfo, $isi_foto);
        finfo_close($finfo);

        // Ubah header menjadi file gambar
        header("Content-Type: " . $mime_type);

        // Cetak data biner murni ke browser
        echo $isi_foto;
        exit();
    } else {
        $pesanError = 'Data foto kosong di database';
    }
} else {
    $pesanError = 'Data anggota tidak ditemukan';
}

if ($pesanError != '') {
    echo "<script>alert('Error: $pesanError'); window.history.back();</script>";
    exit();
}