<?php
// Kolom ini disiapkan otomatis agar fitur pembayaran denda kompatibel dengan database lama.
$db_updates = new mysqli('localhost', 'root', '', 'perpustakan');
$db_updates->set_charset('utf8mb4');
$kolomStatusDenda = $db_updates->query("SHOW COLUMNS FROM peminjaman LIKE 'status_denda'");
if ($kolomStatusDenda && $kolomStatusDenda->num_rows === 0) {
    $db_updates->query("ALTER TABLE peminjaman ADD status_denda ENUM('Tidak Ada','Belum Lunas','Lunas','Dibebaskan') NOT NULL DEFAULT 'Tidak Ada'");
    $db_updates->query("UPDATE peminjaman SET status_denda = 'Belum Lunas' WHERE denda > 0");
} elseif ($kolomStatusDenda) {
    $definisiStatus = $kolomStatusDenda->fetch_assoc();
    if (strpos($definisiStatus['Type'] ?? '', 'Dibebaskan') === false) {
        $db_updates->query("ALTER TABLE peminjaman MODIFY status_denda ENUM('Tidak Ada','Belum Lunas','Lunas','Dibebaskan') NOT NULL DEFAULT 'Tidak Ada'");
    }
}
$kolomTanggalBayar = $db_updates->query("SHOW COLUMNS FROM peminjaman LIKE 'tgl_bayar_denda'");
if ($kolomTanggalBayar && $kolomTanggalBayar->num_rows === 0) {
    $db_updates->query('ALTER TABLE peminjaman ADD tgl_bayar_denda DATE NULL');
}
$db_updates->query("CREATE TABLE IF NOT EXISTS pembayaran_denda (
    id_pembayaran INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_pinjam INT NOT NULL,
    jenis ENUM('Pembayaran','Pembebasan') NOT NULL,
    nominal INT UNSIGNED NOT NULL,
    alasan VARCHAR(500) NULL,
    tanggal DATE NOT NULL,
    petugas VARCHAR(100) NOT NULL,
    INDEX idx_pembayaran_denda_pinjam (id_pinjam),
    INDEX idx_pembayaran_denda_tanggal (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
// Pindahkan pelunasan penuh yang tercatat sebelum ledger tersedia.
$db_updates->query("INSERT INTO pembayaran_denda (id_pinjam, jenis, nominal, alasan, tanggal, petugas)
    SELECT p.id_pinjam, 'Pembayaran', p.denda, NULL, COALESCE(p.tgl_bayar_denda, p.tgl_kembali_sebenarnya, CURDATE()), 'Migrasi data lama'
    FROM peminjaman p
    WHERE p.status_denda = 'Lunas' AND p.denda > 0
      AND NOT EXISTS (SELECT 1 FROM pembayaran_denda d WHERE d.id_pinjam = p.id_pinjam AND d.jenis = 'Pembayaran')");
$db_updates->query("CREATE TABLE IF NOT EXISTS audit_aktivitas (
    id_audit BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    petugas VARCHAR(100) NOT NULL,
    aksi VARCHAR(60) NOT NULL,
    entitas VARCHAR(60) NOT NULL,
    id_entitas VARCHAR(100) NULL,
    keterangan VARCHAR(500) NOT NULL,
    alamat_ip VARCHAR(45) NULL,
    waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_waktu (waktu),
    INDEX idx_audit_petugas (petugas),
    INDEX idx_audit_aksi (aksi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db_updates->query("CREATE TABLE IF NOT EXISTS audit_migrasi (
    kunci VARCHAR(100) NOT NULL PRIMARY KEY,
    waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Backfill sekali: catatan transaksi menggunakan tanggal yang tersimpan; data buku/anggota
// lama diberi penanda karena waktu perubahan dan petugas sebelumnya tidak tersedia.
$cek_backfill = $db_updates->query("SELECT 1 FROM audit_migrasi WHERE kunci = 'backfill-audit-v1' LIMIT 1");
if ($cek_backfill && $cek_backfill->num_rows === 0) {
    $db_updates->begin_transaction();
    try {
        $db_updates->query("INSERT INTO audit_aktivitas (petugas,aksi,entitas,id_entitas,keterangan,alamat_ip,waktu)
            SELECT COALESCE(NULLIF(p.petugas,''),'Tidak tercatat (data lama)'), 'Peminjaman', 'Peminjaman', CAST(p.id_pinjam AS CHAR),
                   CONCAT('Riwayat lama: anggota ',p.NIM,' meminjam buku ',p.id_buku,'.'), NULL,
                   COALESCE(NULLIF(p.tgl_pinjam,'0000-00-00'),CURDATE())
            FROM peminjaman p WHERE NOT EXISTS (
                SELECT 1 FROM audit_aktivitas a WHERE a.aksi='Peminjaman' AND a.entitas='Peminjaman' AND a.id_entitas=CAST(p.id_pinjam AS CHAR)
            )");
        $db_updates->query("INSERT INTO audit_aktivitas (petugas,aksi,entitas,id_entitas,keterangan,alamat_ip,waktu)
            SELECT 'Tidak tercatat (data lama)', 'Pengembalian', 'Peminjaman', CAST(p.id_pinjam AS CHAR),
                   CONCAT('Riwayat lama: buku ',p.id_buku,' dikembalikan; denda Rp ',FORMAT(COALESCE(p.denda,0),0),'.'), NULL,
                   COALESCE(NULLIF(p.tgl_kembali_sebenarnya,'0000-00-00'),CURDATE())
            FROM peminjaman p WHERE p.status='Dikembalikan' AND p.tgl_kembali_sebenarnya IS NOT NULL AND p.tgl_kembali_sebenarnya <> '0000-00-00'
              AND NOT EXISTS (SELECT 1 FROM audit_aktivitas a WHERE a.aksi='Pengembalian' AND a.entitas='Peminjaman' AND a.id_entitas=CAST(p.id_pinjam AS CHAR))");
        $db_updates->query("INSERT INTO audit_aktivitas (petugas,aksi,entitas,id_entitas,keterangan,alamat_ip,waktu)
            SELECT 'Tidak tercatat (data lama)', 'Penetapan Denda', 'Denda', CAST(p.id_pinjam AS CHAR),
                   CONCAT('Denda keterlambatan tercatat sebesar Rp ',FORMAT(p.denda,0),'.'), NULL,
                   COALESCE(NULLIF(p.tgl_kembali_sebenarnya,'0000-00-00'),CURDATE())
            FROM peminjaman p WHERE p.denda > 0 AND p.status='Dikembalikan'
              AND NOT EXISTS (SELECT 1 FROM audit_aktivitas a WHERE a.aksi='Penetapan Denda' AND a.entitas='Denda' AND a.id_entitas=CAST(p.id_pinjam AS CHAR))");
        $db_updates->query("INSERT INTO audit_aktivitas (petugas,aksi,entitas,id_entitas,keterangan,alamat_ip,waktu)
            SELECT d.petugas,d.jenis,'Denda',CONCAT(d.id_pinjam,':',d.id_pembayaran),
                   CONCAT('Riwayat lama: ',d.jenis,' Rp ',FORMAT(d.nominal,0),IF(d.alasan IS NULL OR d.alasan='','',CONCAT('. Alasan: ',d.alasan)),'.'),NULL,d.tanggal
            FROM pembayaran_denda d WHERE NOT EXISTS (
                SELECT 1 FROM audit_aktivitas a WHERE a.aksi=d.jenis AND a.entitas='Denda' AND a.id_entitas=CONCAT(d.id_pinjam,':',d.id_pembayaran)
            )");
        $db_updates->query("INSERT INTO audit_aktivitas (petugas,aksi,entitas,id_entitas,keterangan,alamat_ip,waktu)
            SELECT 'Tidak tercatat (data lama)','Data lama','Buku',CAST(b.id_buku AS CHAR),
                   'Data buku telah ada sebelum audit diaktifkan; tanggal perubahan sebelumnya tidak tersedia.',NULL,CURDATE()
            FROM buku b WHERE NOT EXISTS (SELECT 1 FROM audit_aktivitas a WHERE a.aksi='Data lama' AND a.entitas='Buku' AND a.id_entitas=CAST(b.id_buku AS CHAR))");
        $db_updates->query("INSERT INTO audit_aktivitas (petugas,aksi,entitas,id_entitas,keterangan,alamat_ip,waktu)
            SELECT 'Tidak tercatat (data lama)','Data lama','Anggota',CAST(m.NIM AS CHAR),
                   'Data anggota telah ada sebelum audit diaktifkan; tanggal perubahan sebelumnya tidak tersedia.',NULL,CURDATE()
            FROM anggota m WHERE NOT EXISTS (SELECT 1 FROM audit_aktivitas a WHERE a.aksi='Data lama' AND a.entitas='Anggota' AND a.id_entitas=CAST(m.NIM AS CHAR))");
        $db_updates->query("INSERT INTO audit_migrasi (kunci) VALUES ('backfill-audit-v1')");
        $db_updates->commit();
    } catch (Throwable $e) {
        $db_updates->rollback();
        throw $e;
    }
}
$db_updates->close();
?>
