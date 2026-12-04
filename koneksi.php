<?php
$server   = "localhost";
$user     = "root";
$password = "";
$database = "perpustakan";

// Buat koneksi
$mysqli = new mysqli($server, $user, $password, $database);

// Periksa koneksi
if ($mysqli->connect_error) { // error koneksi ke server
    die("Koneksi gagal: " . $mysqli->connect_error);
}

// CATATAN: jangan panggil $mysqli->close() di sini.
// File ini di-include oleh file lain (mis. proses_tambah.php) yang
// masih perlu memakai $mysqli setelahnya. Biarkan file yang meng-include
// ini yang menutup koneksi sendiri setelah selesai memakainya.
?>