<?php
if (!function_exists('catatAktivitas')) {
    function catatAktivitas(mysqli $db, string $aksi, string $entitas, $id_entitas, string $keterangan): void
    {
        try {
            $potong = static fn($nilai, $panjang) => function_exists('mb_substr') ? mb_substr($nilai, 0, $panjang, 'UTF-8') : substr($nilai, 0, $panjang);
            $petugas = $potong((string) ($_SESSION['nama'] ?? 'Petugas'), 100);
            $id_entitas = $id_entitas === null ? null : (string) $id_entitas;
            $keterangan = $potong($keterangan, 500);
            $alamat_ip = $potong((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 45);
            $stmt = $db->prepare('INSERT INTO audit_aktivitas (petugas, aksi, entitas, id_entitas, keterangan, alamat_ip) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssss', $petugas, $aksi, $entitas, $id_entitas, $keterangan, $alamat_ip);
            $stmt->execute();
        } catch (Throwable $e) {
            // Kegagalan pencatatan audit tidak boleh menggagalkan transaksi utama.
        }
    }
}
