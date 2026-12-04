<?php
include_once 'cek_login.php';
$db_laporan = new mysqli('localhost', 'root', '', 'perpustakan');
$db_laporan->set_charset('utf8mb4');
$bulan_input = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $bulan_input) || !checkdate((int) substr($bulan_input, 5, 2), 1, (int) substr($bulan_input, 0, 4))) {
    $bulan_input = date('Y-m');
}
$awal_bulan = $bulan_input . '-01';
$awal_bulan_dt = new DateTimeImmutable($awal_bulan);
$awal_bulan_berikutnya = $awal_bulan_dt->modify('+1 month')->format('Y-m-d');
$nama_bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$judul_bulan = $nama_bulan[(int) $awal_bulan_dt->format('n') - 1] . ' ' . $awal_bulan_dt->format('Y');

$ambil_angka = static function ($db, $sql, $awal, $akhir) {
    $stmt = $db->prepare($sql);
    $stmt->bind_param('ss', $awal, $akhir);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0];
};
$laporan = [
    'peminjaman' => $ambil_angka($db_laporan, 'SELECT COUNT(*) FROM peminjaman WHERE tgl_pinjam >= ? AND tgl_pinjam < ?', $awal_bulan, $awal_bulan_berikutnya),
    'pengembalian' => $ambil_angka($db_laporan, "SELECT COUNT(*) FROM peminjaman WHERE status = 'Dikembalikan' AND tgl_kembali_sebenarnya >= ? AND tgl_kembali_sebenarnya < ?", $awal_bulan, $awal_bulan_berikutnya),
    'terlambat' => $ambil_angka($db_laporan, "SELECT COUNT(*) FROM peminjaman WHERE status = 'Dikembalikan' AND denda > 0 AND tgl_kembali_sebenarnya >= ? AND tgl_kembali_sebenarnya < ?", $awal_bulan, $awal_bulan_berikutnya),
    'denda' => $ambil_angka($db_laporan, "SELECT COALESCE(SUM(denda), 0) FROM peminjaman WHERE status = 'Dikembalikan' AND tgl_kembali_sebenarnya >= ? AND tgl_kembali_sebenarnya < ?", $awal_bulan, $awal_bulan_berikutnya),
    'diterima' => $ambil_angka($db_laporan, "SELECT COALESCE(SUM(nominal), 0) FROM pembayaran_denda WHERE jenis = 'Pembayaran' AND tanggal >= ? AND tanggal < ?", $awal_bulan, $awal_bulan_berikutnya),
    'belum_lunas' => $ambil_angka($db_laporan, "SELECT COALESCE(SUM(GREATEST(p.denda - COALESCE(x.dibayar,0) - COALESCE(x.dibebaskan,0),0)),0) FROM peminjaman p LEFT JOIN (SELECT id_pinjam, SUM(CASE WHEN jenis='Pembayaran' THEN nominal ELSE 0 END) AS dibayar, SUM(CASE WHEN jenis='Pembebasan' THEN nominal ELSE 0 END) AS dibebaskan FROM pembayaran_denda GROUP BY id_pinjam) x ON x.id_pinjam=p.id_pinjam WHERE p.status='Dikembalikan' AND p.status_denda='Belum Lunas' AND p.tgl_kembali_sebenarnya >= ? AND p.tgl_kembali_sebenarnya < ?", $awal_bulan, $awal_bulan_berikutnya),
];
$stmt_populer = $db_laporan->prepare('SELECT b.judul, COUNT(*) AS jumlah FROM peminjaman p LEFT JOIN buku b ON p.id_buku = b.id_buku WHERE p.tgl_pinjam >= ? AND p.tgl_pinjam < ? GROUP BY p.id_buku, b.judul ORDER BY jumlah DESC, b.judul ASC LIMIT 5');
$stmt_populer->bind_param('ss', $awal_bulan, $awal_bulan_berikutnya);
$stmt_populer->execute();
$buku_populer = $stmt_populer->get_result();
$stmt_terlambat = $db_laporan->prepare("SELECT p.id_pinjam, p.NIM, p.tgl_kembali_seharusnya, p.tgl_kembali_sebenarnya, p.denda, p.status_denda, a.nama AS nama_anggota, b.judul, COALESCE(x.dibayar,0) AS dibayar, COALESCE(x.dibebaskan,0) AS dibebaskan, x.rincian_pembebasan FROM peminjaman p LEFT JOIN anggota a ON p.NIM = a.NIM LEFT JOIN buku b ON p.id_buku = b.id_buku LEFT JOIN (SELECT id_pinjam, SUM(CASE WHEN jenis='Pembayaran' THEN nominal ELSE 0 END) AS dibayar, SUM(CASE WHEN jenis='Pembebasan' THEN nominal ELSE 0 END) AS dibebaskan, GROUP_CONCAT(CASE WHEN jenis='Pembebasan' THEN CONCAT(DATE_FORMAT(tanggal,'%d-%m-%Y'),': ',alasan) END SEPARATOR ' | ') AS rincian_pembebasan FROM pembayaran_denda GROUP BY id_pinjam) x ON x.id_pinjam=p.id_pinjam WHERE p.status = 'Dikembalikan' AND p.denda > 0 AND p.tgl_kembali_sebenarnya >= ? AND p.tgl_kembali_sebenarnya < ? ORDER BY p.tgl_kembali_sebenarnya DESC, p.id_pinjam DESC");
$stmt_terlambat->bind_param('ss', $awal_bulan, $awal_bulan_berikutnya);
$stmt_terlambat->execute();
$daftar_terlambat = $stmt_terlambat->get_result();
$esc_laporan = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<style>
.laporan-wrap{max-width:1180px;margin:0 auto 30px;background:#fff;border:1px solid #f2d5e1;border-radius:18px;overflow:hidden;box-shadow:0 12px 30px #d81b6015}.laporan-head{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:23px 28px;color:#fff;background:linear-gradient(120deg,#ad1457,#e91e63)}.laporan-head h2{margin:0;font-size:22px}.laporan-head p{margin:6px 0 0;font-size:13px;opacity:.92}.laporan-actions{display:flex;gap:9px;align-items:center}.laporan-actions form{display:flex;gap:8px}.laporan-actions input,.laporan-actions button,.laporan-actions a{padding:10px 12px;border:0;border-radius:9px;font:inherit}.laporan-actions button{cursor:pointer;font-weight:700;color:#a30c57;background:#fff}.laporan-actions .btn-download{display:inline-flex;align-items:center;gap:7px;text-decoration:none;background:#7f1244;color:#fff;border:1px solid #ffffff70;font-weight:700}.laporan-body{padding:24px}.laporan-subtitle{margin:0 0 14px;color:#a30c57;font-size:16px}.laporan-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:12px;margin-bottom:26px}.laporan-card{padding:16px;border:1px solid #f2dce6;border-radius:13px;background:#fffafd}.laporan-card span{display:block;color:#805f6c;font-size:12px;margin-bottom:7px}.laporan-card strong{color:#452d37;font-size:21px}.laporan-tabel-scroll{overflow-x:auto;border:1px solid #f2dce6;border-radius:12px;margin-bottom:25px}.laporan-tabel{width:100%;border-collapse:collapse;font-size:13px}.laporan-tabel th{padding:12px;text-align:left;background:#fff0f6;color:#a30c57;white-space:nowrap}.laporan-tabel td{padding:11px 12px;border-top:1px solid #f5e3ea;color:#503842}.laporan-tabel tr:nth-child(even){background:#fffafd}.laporan-status{display:inline-block;padding:5px 9px;border-radius:20px;font-size:11px;font-weight:700}.laporan-status.lunas{background:#e8f5eb;color:#28733b}.laporan-status.belum{background:#fff0e5;color:#a64c00}.laporan-empty{text-align:center!important;color:#8a6270!important;padding:24px!important}
@media(max-width:760px){.laporan-head{display:block;padding:20px}.laporan-actions{margin-top:16px;flex-wrap:wrap}.laporan-actions form{flex:1}.laporan-actions input{min-width:0;width:100%}.laporan-body{padding:17px}}
</style>
<section class="laporan-wrap">
    <header class="laporan-head"><div><h2><i class="fa-solid fa-chart-column"></i> Laporan Bulanan</h2><p>Ringkasan aktivitas peminjaman, keterlambatan, dan pembayaran denda.</p></div>
        <div class="laporan-actions"><form method="GET" action="index.php"><input type="hidden" name="page" value="laporan_bulanan"><input type="month" name="bulan" value="<?= $esc_laporan($bulan_input); ?>" aria-label="Pilih bulan laporan"><button type="submit">Tampilkan</button></form><a class="btn-download" href="unduh_laporan_bulanan.php?bulan=<?= rawurlencode($bulan_input); ?>"><i class="fa-solid fa-download"></i> Unduh Excel</a></div>
    </header>
    <div class="laporan-body"><h3 class="laporan-subtitle">Ringkasan <?= $esc_laporan($judul_bulan); ?></h3>
        <div class="laporan-cards">
            <div class="laporan-card"><span>Peminjaman baru</span><strong><?= number_format($laporan['peminjaman'], 0, ',', '.'); ?></strong></div>
            <div class="laporan-card"><span>Buku dikembalikan</span><strong><?= number_format($laporan['pengembalian'], 0, ',', '.'); ?></strong></div>
            <div class="laporan-card"><span>Pengembalian terlambat</span><strong><?= number_format($laporan['terlambat'], 0, ',', '.'); ?></strong></div>
            <div class="laporan-card"><span>Total denda dikenakan</span><strong>Rp <?= number_format($laporan['denda'], 0, ',', '.'); ?></strong></div>
            <div class="laporan-card"><span>Denda diterima bulan ini</span><strong>Rp <?= number_format($laporan['diterima'], 0, ',', '.'); ?></strong></div>
            <div class="laporan-card"><span>Denda belum lunas dari pengembalian bulan ini</span><strong>Rp <?= number_format($laporan['belum_lunas'], 0, ',', '.'); ?></strong></div>
        </div>
        <h3 class="laporan-subtitle">Buku Terpopuler</h3><div class="laporan-tabel-scroll"><table class="laporan-tabel"><thead><tr><th>Urutan</th><th>Judul Buku</th><th>Jumlah Dipinjam</th></tr></thead><tbody>
        <?php $no_populer = 1; if ($buku_populer->num_rows > 0): while ($buku = $buku_populer->fetch_assoc()): ?><tr><td><?= $no_populer++; ?></td><td><?= $esc_laporan($buku['judul'] ?? 'Buku dihapus'); ?></td><td><?= number_format((int)$buku['jumlah'], 0, ',', '.'); ?> kali</td></tr><?php endwhile; else: ?><tr><td colspan="3" class="laporan-empty">Belum ada peminjaman pada bulan ini.</td></tr><?php endif; ?>
        </tbody></table></div>
        <h3 class="laporan-subtitle">Rincian Pengembalian Terlambat</h3><div class="laporan-tabel-scroll"><table class="laporan-tabel"><thead><tr><th>ID Transaksi</th><th>Anggota</th><th>Buku</th><th>Jatuh Tempo</th><th>Dikembalikan</th><th>Denda Awal</th><th>Dibayar</th><th>Dikurangi</th><th>Sisa</th><th>Status</th></tr></thead><tbody>
        <?php if ($daftar_terlambat->num_rows > 0): while ($item = $daftar_terlambat->fetch_assoc()): $sisa_denda = max(0, (int)$item['denda'] - (int)$item['dibayar'] - (int)$item['dibebaskan']); ?><tr><td>#<?= (int)$item['id_pinjam']; ?></td><td><?= $esc_laporan($item['nama_anggota'] ?? $item['NIM']); ?></td><td><?= $esc_laporan($item['judul'] ?? 'Buku dihapus'); ?></td><td><?= $esc_laporan($item['tgl_kembali_seharusnya']); ?></td><td><?= $esc_laporan($item['tgl_kembali_sebenarnya']); ?></td><td>Rp <?= number_format((int)$item['denda'], 0, ',', '.'); ?></td><td>Rp <?= number_format((int)$item['dibayar'], 0, ',', '.'); ?></td><td>Rp <?= number_format((int)$item['dibebaskan'], 0, ',', '.'); ?><?php if ($item['rincian_pembebasan']): ?><br><small><?= $esc_laporan($item['rincian_pembebasan']); ?></small><?php endif; ?></td><td>Rp <?= number_format($sisa_denda, 0, ',', '.'); ?></td><td><?= $esc_laporan($item['status_denda']); ?></td></tr><?php endwhile; else: ?><tr><td colspan="10" class="laporan-empty">Tidak ada pengembalian terlambat pada bulan ini.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
</section>
