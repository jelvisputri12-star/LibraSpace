<?php
include_once 'cek_login.php';
$db_anggota_riwayat = new mysqli('localhost', 'root', '', 'perpustakan');
$db_anggota_riwayat->set_charset('utf8mb4');
$nim_pilihan = trim($_GET['nim'] ?? '');
$semua_anggota = $db_anggota_riwayat->query('SELECT NIM, Nama FROM anggota ORDER BY Nama ASC');
$anggota_dipilih = null;
$daftar_pinjam_anggota = null;
$ringkasan_anggota = ['total'=>0,'aktif'=>0,'terlambat'=>0,'denda'=>0];
if ($nim_pilihan !== '') {
    $stmt_anggota = $db_anggota_riwayat->prepare('SELECT NIM,Nama,Prodi FROM anggota WHERE NIM = ?');
    $stmt_anggota->bind_param('s', $nim_pilihan);
    $stmt_anggota->execute();
    $anggota_dipilih = $stmt_anggota->get_result()->fetch_assoc();
    if ($anggota_dipilih) {
        $stmt_pinjaman = $db_anggota_riwayat->prepare("SELECT p.id_pinjam,p.id_buku,p.tgl_pinjam,p.tgl_kembali_seharusnya,p.tgl_kembali_sebenarnya,p.status,p.denda,p.status_denda,b.judul,COALESCE(d.dibayar,0) AS dibayar,COALESCE(d.dibebaskan,0) AS dibebaskan FROM peminjaman p LEFT JOIN buku b ON p.id_buku=b.id_buku LEFT JOIN (SELECT id_pinjam,SUM(CASE WHEN jenis='Pembayaran' THEN nominal ELSE 0 END) AS dibayar,SUM(CASE WHEN jenis='Pembebasan' THEN nominal ELSE 0 END) AS dibebaskan FROM pembayaran_denda GROUP BY id_pinjam) d ON d.id_pinjam=p.id_pinjam WHERE p.NIM=? ORDER BY p.tgl_pinjam DESC,p.id_pinjam DESC");
        $stmt_pinjaman->bind_param('s', $nim_pilihan);
        $stmt_pinjaman->execute();
        $daftar_pinjam_anggota = $stmt_pinjaman->get_result()->fetch_all(MYSQLI_ASSOC);
        $ringkasan_anggota['total'] = count($daftar_pinjam_anggota);
        foreach ($daftar_pinjam_anggota as $trx) {
            if ($trx['status'] === 'Dipinjam') {
                $ringkasan_anggota['aktif']++;
                if ($trx['tgl_kembali_seharusnya'] < date('Y-m-d')) $ringkasan_anggota['terlambat']++;
            }
            $ringkasan_anggota['denda'] += max(0, (int)$trx['denda'] - (int)$trx['dibayar'] - (int)$trx['dibebaskan']);
        }
    }
}
$esc_anggota_riwayat = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<style>
.anghist-wrap{max-width:1150px;margin:0 auto 28px;background:#fff;border:1px solid #f3cada;border-radius:18px;overflow:hidden;box-shadow:0 12px 30px #d81b6014}.anghist-head{padding:22px 26px;color:#fff;background:linear-gradient(120deg,#ad1457,#e91e63)}.anghist-head h2{margin:0}.anghist-head p{margin:6px 0 0;font-size:13px}.anghist-body{padding:22px}.anghist-filter{display:flex;gap:10px;align-items:end;padding:14px;border:1px solid #f1dce6;border-radius:12px;background:#fff9fc;margin-bottom:18px}.anghist-filter label{display:grid;gap:6px;flex:1;color:#765e69;font-size:12px;font-weight:700}.anghist-filter select{padding:11px;border:1px solid #efd8e3;border-radius:9px;background:#fff}.anghist-filter button{padding:11px 15px;border:0;border-radius:9px;background:#ad1457;color:#fff;font-weight:700;cursor:pointer}.anghist-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:11px;margin-bottom:18px}.anghist-card{padding:14px;border:1px solid #f2dce6;border-radius:12px;background:#fffafd}.anghist-card span{display:block;color:#805f6c;font-size:12px;margin-bottom:5px}.anghist-card strong{font-size:19px;color:#452d37}.anghist-scroll{overflow-x:auto;border:1px solid #f2dce6;border-radius:12px}.anghist-table{width:100%;min-width:950px;border-collapse:collapse;font-size:12px}.anghist-table th{padding:11px;background:#fff0f6;color:#a30c57;text-align:left;white-space:nowrap}.anghist-table td{padding:11px;border-top:1px solid #f5e3ea;vertical-align:middle;color:#503842}.anghist-table tr:nth-child(even){background:#fffafd}.anghist-badge{display:inline-block;padding:5px 8px;border-radius:18px;background:#e8f5eb;color:#28733b;font-weight:700;font-size:11px}.anghist-badge.active{background:#fff0e5;color:#a64c00}.anghist-empty{text-align:center;color:#8a6270;padding:25px!important}.anghist-hint{padding:20px;border:1px dashed #edccdc;border-radius:11px;color:#856a77;text-align:center}
@media(max-width:600px){.anghist-body{padding:16px}.anghist-filter{align-items:stretch;flex-direction:column}.anghist-filter label{width:100%}.anghist-filter button{width:100%}}
</style>
<section class="anghist-wrap"><header class="anghist-head"><h2><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Pinjaman Anggota</h2><p>Lihat pinjaman aktif, pengembalian, dan sisa denda anggota.</p></header><div class="anghist-body">
<form class="anghist-filter" method="GET" action="index.php"><input type="hidden" name="page" value="riwayat_anggota"><label>Pilih anggota<select name="nim" required><option value="">-- Pilih anggota --</option><?php if ($semua_anggota): while ($anggota = $semua_anggota->fetch_assoc()): ?><option value="<?= $esc_anggota_riwayat($anggota['NIM']); ?>" <?= $nim_pilihan === $anggota['NIM'] ? 'selected' : ''; ?>><?= $esc_anggota_riwayat($anggota['Nama'] . ' (' . $anggota['NIM'] . ')'); ?></option><?php endwhile; endif; ?></select></label><button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Tampilkan Riwayat</button></form>
<?php if ($nim_pilihan !== '' && !$anggota_dipilih): ?><div class="anghist-hint">Anggota tidak ditemukan. Silakan pilih anggota yang terdaftar.</div>
<?php elseif ($anggota_dipilih): ?>
<div class="anghist-cards"><div class="anghist-card"><span>Anggota</span><strong><?= $esc_anggota_riwayat($anggota_dipilih['Nama']); ?></strong></div><div class="anghist-card"><span>Total transaksi</span><strong><?= number_format($ringkasan_anggota['total'],0,',','.'); ?></strong></div><div class="anghist-card"><span>Masih dipinjam</span><strong><?= number_format($ringkasan_anggota['aktif'],0,',','.'); ?></strong></div><div class="anghist-card"><span>Terlambat aktif</span><strong><?= number_format($ringkasan_anggota['terlambat'],0,',','.'); ?></strong></div><div class="anghist-card"><span>Sisa denda</span><strong>Rp <?= number_format($ringkasan_anggota['denda'],0,',','.'); ?></strong></div></div>
<div class="anghist-scroll"><table class="anghist-table"><thead><tr><th>ID</th><th>Buku</th><th>Tanggal Pinjam</th><th>Jatuh Tempo</th><th>Tanggal Kembali</th><th>Status</th><th>Denda Awal</th><th>Sisa Denda</th></tr></thead><tbody>
<?php if ($daftar_pinjam_anggota): foreach ($daftar_pinjam_anggota as $trx): $sisa = max(0,(int)$trx['denda']-(int)$trx['dibayar']-(int)$trx['dibebaskan']); ?><tr><td>#<?= (int)$trx['id_pinjam']; ?></td><td><?= $esc_anggota_riwayat($trx['judul'] ?? 'Buku dihapus'); ?></td><td><?= $esc_anggota_riwayat($trx['tgl_pinjam']); ?></td><td><?= $esc_anggota_riwayat($trx['tgl_kembali_seharusnya']); ?></td><td><?= $esc_anggota_riwayat($trx['tgl_kembali_sebenarnya'] ?: '—'); ?></td><td><span class="anghist-badge <?= $trx['status'] === 'Dipinjam' ? 'active' : ''; ?>"><?= $esc_anggota_riwayat($trx['status']); ?></span></td><td>Rp <?= number_format((int)$trx['denda'],0,',','.'); ?></td><td>Rp <?= number_format($sisa,0,',','.'); ?></td></tr><?php endforeach; else: ?><tr><td colspan="8" class="anghist-empty">Anggota ini belum memiliki riwayat peminjaman.</td></tr><?php endif; ?>
</tbody></table></div><?php else: ?><div class="anghist-hint">Pilih anggota untuk melihat riwayat peminjamannya.</div><?php endif; ?>
</div></section>
