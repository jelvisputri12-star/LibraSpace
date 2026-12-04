<?php
session_start();
include 'koneksi.php';   // koneksi perpustakaan -> variabel $mysqli

function kembali($text) {
    $_SESSION['flash'] = ['type' => 'error', 'text' => $text];
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit();
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

try {
    $stmt = $mysqli->prepare("SELECT nama, password FROM pengguna WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $hasil = $stmt->get_result();
    $data  = $hasil->fetch_assoc();      // false jika email tidak ditemukan
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    kembali('Terjadi kesalahan database: ' . $e->getMessage());
}

if (!$data) {
    kembali('Email tidak terdaftar!');
}

$password_asli = $data['password'];      // hash dari database
$nama          = $data['nama'];

if (password_verify($password, $password_asli)) {
    session_regenerate_id(true);         // cegah session fixation
    $_SESSION['nama']  = $nama;
    $_SESSION['login'] = true;
    header("Location: index.php");
    exit();
} else {
    kembali('Password salah!');
}