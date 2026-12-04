<?php
include_once 'cek_login.php';
include_once 'catat_aktivitas.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?page=daftar_buku');
    exit;
}
$db = new mysqli('localhost', 'root', '', 'perpustakan');
$id = trim($_POST['id_buku'] ?? '');
$stmt_judul = $db->prepare('SELECT judul FROM buku WHERE id_buku = ?');
$stmt_judul->bind_param('s', $id);
$stmt_judul->execute();
$judul_buku = $stmt_judul->get_result()->fetch_assoc()['judul'] ?? '';
$cek = $db->prepare('SELECT 1 FROM peminjaman WHERE id_buku = ? LIMIT 1');
$cek->bind_param('s', $id);
$cek->execute();
if ($cek->get_result()->num_rows > 0) {
    header('Location: index.php?page=daftar_buku&hapus=riwayat');
    exit;
}
$hapus = $db->prepare('DELETE FROM buku WHERE id_buku = ?');
$hapus->bind_param('s', $id);
if ($hapus->execute() && $hapus->affected_rows === 1) {
    catatAktivitas($db, 'Hapus Buku', 'Buku', $id, 'Menghapus buku "' . $judul_buku . '" dari koleksi.');
    header('Location: index.php?page=daftar_buku');
} else {
    header('Location: index.php?page=daftar_buku&hapus=gagal');
}
exit;
