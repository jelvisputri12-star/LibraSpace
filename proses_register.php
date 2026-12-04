<?php
session_start();
include 'koneksi.php';   // koneksi perpustakaan -> variabel $mysqli

function kembali($type, $text, $url = 'register.php') {
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
    header("Location: $url");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit();
}

$email    = trim($_POST['email'] ?? '');
$nama     = trim($_POST['nama'] ?? '');
$password = $_POST['password'] ?? '';

// Validasi
if ($email === '' || $nama === '' || $password === '') {
    kembali('error', 'Semua kolom wajib diisi.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 50) {
    kembali('error', 'Format email tidak valid (maks. 50 karakter).');
}
if (mb_strlen($nama) > 20) {
    kembali('error', 'Nama maksimal 20 karakter.');
}
if (strlen($password) < 8) {
    kembali('error', 'Password minimal 8 karakter.');
}

try {
    // Cek email sudah terdaftar (email = primary key)
    $cek = $mysqli->prepare("SELECT email FROM pengguna WHERE email = ?");
    $cek->bind_param("s", $email);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        kembali('error', 'Email sudah terdaftar, silakan login.');
    }
    $cek->close();

    // PASSWORD_DEFAULT menentukan metode enkripsi
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $mysqli->prepare("INSERT INTO pengguna (nama, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $nama, $email, $password_hash);
    $stmt->execute();
    $stmt->close();
    $mysqli->close();

    kembali('success', 'Pendaftaran berhasil! Silakan login.', 'login.php');

} catch (mysqli_sql_exception $e) {
    kembali('error', 'Gagal menyimpan data: ' . $e->getMessage());
}