<?php
include_once 'cek_login.php';
include_once 'catat_aktivitas.php';
$db_riwayat = new mysqli('localhost', 'root', '', 'perpustakan');
$db_riwayat->set_charset('utf8mb4');
$pesan_riwayat = '';
$jenis_pesan_riwayat = 'info';
$transaksi_baru = filter_input(INPUT_GET, 'baru', FILTER_VALIDATE_INT) ?: 0;
if ($transaksi_baru > 0) {
    $pesan_riwayat = 'Pengembalian terlambat berhasil dicatat. Periksa sisa denda dan catat pembayaran atau pembebasan jika diperlukan.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['catat_pembayaran']) || isset($_POST['catat_pembebasan']))) {
    $id_pinjam = filter_input(INPUT_POST, 'id_pinjam', FILTER_VALIDATE_INT);
    $jenis_aksi = isset($_POST['catat_pembayaran']) ? 'Pembayaran' : 'Pembebasan';
    $nominal = filter_input(INPUT_POST, 'nominal', FILTER_VALIDATE_INT);
    $alasan = trim($_POST['alasan'] ?? '');
    $petugas = trim($_SESSION['nama'] ?? 'Petugas');
    $transaksi_denda_dimulai = false;
    try {
        if (!$id_pinjam || !$nominal || $nominal < 1 || ($jenis_aksi === 'Pembebasan' && $alasan === '')) {
            throw new RuntimeException('Masukkan nominal yang valid' . ($jenis_aksi === 'Pembebasan' ? ' dan alasan pembebasan.' : '.'));
        }
        $db_riwayat->begin_transaction();
        $transaksi_denda_dimulai = true;
        $stmt_kunci = $db_riwayat->prepare("SELECT denda FROM peminjaman WHERE id_pinjam = ? AND status = 'Dikembalikan' AND denda > 0 FOR UPDATE");
        $stmt_kunci->bind_param('i', $id_pinjam);
        $stmt_kunci->execute();
        $data_denda = $stmt_kunci->get_result()->fetch_assoc();
        if (!$data_denda) {
            throw new RuntimeException('Transaksi denda tidak ditemukan.');
        }
        $stmt_total = $db_riwayat->prepare("SELECT COALESCE(SUM(CASE WHEN jenis='Pembayaran' THEN nominal ELSE 0 END),0) AS dibayar, COALESCE(SUM(CASE WHEN jenis='Pembebasan' THEN nominal ELSE 0 END),0) AS dibebaskan FROM pembayaran_denda WHERE id_pinjam = ?");
        $stmt_total->bind_param('i', $id_pinjam);
        $stmt_total->execute();
        $total_sebelum = $stmt_total->get_result()->fetch_assoc();
        $sisa = (int)$data_denda['denda'] - (int)$total_sebelum['dibayar'] - (int)$total_sebelum['dibebaskan'];
        if ($nominal > $sisa) {
            throw new RuntimeException('Nominal melebihi sisa denda Rp ' . number_format(max(0, $sisa), 0, ',', '.') . '.');
        }
        $alasan_db = $jenis_aksi === 'Pembebasan' ? $alasan : null;
        $tanggal_catat = date('Y-m-d');
        $stmt_catat = $db_riwayat->prepare('INSERT INTO pembayaran_denda (id_pinjam, jenis, nominal, alasan, tanggal, petugas) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt_catat->bind_param('isisss', $id_pinjam, $jenis_aksi, $nominal, $alasan_db, $tanggal_catat, $petugas);
        $stmt_catat->execute();
        $id_catatan_denda = $stmt_catat->insert_id;
        $dibayar_baru = (int)$total_sebelum['dibayar'] + ($jenis_aksi === 'Pembayaran' ? $nominal : 0);
        $dibebaskan_baru = (int)$total_sebelum['dibebaskan'] + ($jenis_aksi === 'Pembebasan' ? $nominal : 0);
        $sisa_baru = (int)$data_denda['denda'] - $dibayar_baru - $dibebaskan_baru;
        $status_baru = $sisa_baru > 0 ? 'Belum Lunas' : ($dibayar_baru >= (int)$data_denda['denda'] ? 'Lunas' : 'Dibebaskan');
        $tgl_lunas = $status_baru === 'Lunas' ? $tanggal_catat : null;
        $stmt_status = $db_riwayat->prepare('UPDATE peminjaman SET status_denda = ?, tgl_bayar_denda = ? WHERE id_pinjam = ?');
        $stmt_status->bind_param('ssi', $status_baru, $tgl_lunas, $id_pinjam);
        $stmt_status->execute();
        $db_riwayat->commit();
        $transaksi_denda_dimulai = false;
        catatAktivitas($db_riwayat, $jenis_aksi, 'Denda', $id_pinjam . ':' . $id_catatan_denda, $jenis_aksi . ' Rp ' . number_format($nominal, 0, ',', '.') . ($jenis_aksi === 'Pembebasan' ? '. Alasan: ' . $alasan : '') . '.');
        $pesan_riwayat = $jenis_aksi === 'Pembayaran' ? 'Pembayaran denda berhasil dicatat.' : 'Pembebasan atau pengurangan denda berhasil dicatat.';
        $jenis_pesan_riwayat = 'success';
    } catch (Throwable $e) {
        if ($transaksi_denda_dimulai) { try { $db_riwayat->rollback(); } catch (Throwable $ignored) {} }
        $pesan_riwayat = $e instanceof RuntimeException ? $e->getMessage() : 'Catatan denda gagal disimpan. Silakan coba lagi.';
        $jenis_pesan_riwayat = 'error';
    }
}

$transaksi = $db_riwayat->query("SELECT p.id_pinjam, p.NIM, p.tgl_pinjam, p.tgl_kembali_seharusnya, p.tgl_kembali_sebenarnya, p.status, p.denda, p.status_denda, p.tgl_bayar_denda, a.nama AS nama_anggota, b.judul, COALESCE(d.dibayar,0) AS dibayar, COALESCE(d.dibebaskan,0) AS dibebaskan, d.rincian_pembayaran, d.rincian_pembebasan FROM peminjaman p LEFT JOIN anggota a ON p.NIM = a.NIM LEFT JOIN buku b ON p.id_buku = b.id_buku LEFT JOIN (SELECT id_pinjam, SUM(CASE WHEN jenis='Pembayaran' THEN nominal ELSE 0 END) AS dibayar, SUM(CASE WHEN jenis='Pembebasan' THEN nominal ELSE 0 END) AS dibebaskan, GROUP_CONCAT(CASE WHEN jenis='Pembayaran' THEN CONCAT(DATE_FORMAT(tanggal,'%d-%m-%Y'),' Rp ',FORMAT(nominal,0)) END ORDER BY id_pembayaran SEPARATOR ' | ') AS rincian_pembayaran, GROUP_CONCAT(CASE WHEN jenis='Pembebasan' THEN CONCAT(DATE_FORMAT(tanggal,'%d-%m-%Y'),' Rp ',FORMAT(nominal,0),': ',alasan) END ORDER BY id_pembayaran SEPARATOR ' | ') AS rincian_pembebasan FROM pembayaran_denda GROUP BY id_pinjam) d ON d.id_pinjam=p.id_pinjam WHERE p.denda > 0 AND p.status = 'Dikembalikan' ORDER BY p.id_pinjam DESC");
$esc_riwayat = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<style>
.riwayat-wrap{max-width:1250px;margin:0 auto;background:white;border:1px solid #f3cada;border-radius:18px;overflow:hidden;box-shadow:0 12px 30px #d81b6016}.riwayat-head{padding:22px 26px;color:#fff;background:linear-gradient(135deg,#ad1457,#e91e63)}.riwayat-head h2{margin:0}.riwayat-head p{margin:6px 0 0;font-size:13px}.riwayat-body{padding:22px}.riwayat-scroll{overflow-x:auto;border:1px solid #f2dce6;border-radius:12px}.riwayat-table{width:100%;min-width:1400px;border-collapse:collapse;font-size:12px}.riwayat-table th{background:#fff0f6;color:#a30c57;text-align:left;padding:11px;white-space:nowrap}.riwayat-table td{padding:10px;border-top:1px solid #f6e2ea;color:#503842;vertical-align:top}.riwayat-table tr:nth-child(even){background:#fffafd}.riwayat-table tr.transaksi-baru{background:#fff2c9;outline:2px solid #efbb3f;outline-offset:-2px}.badge-status{display:inline-block;padding:5px 9px;border-radius:20px;background:#edf7ef;color:#28733b;font-size:11px;font-weight:700}.badge-unpaid{background:#fff0e5;color:#a64c00}.badge-paid{background:#e7f5eb;color:#28733b}.badge-waived{background:#f1e9ff;color:#6637a4}.denda-msg{padding:11px 14px;margin-bottom:14px;border-radius:9px;background:#fff8df;color:#805900;border:1px solid #f1dc95}.denda-msg.success{background:#f1fff4;color:#24783b;border-color:#c6e8ce}.denda-msg.error{background:#fff1f4;color:#a51d4d;border-color:#f2bccd}.denda-action{min-width:225px}.denda-balance{margin-bottom:8px;font-weight:800;color:#8c144e}.denda-form{display:grid;gap:6px;margin:8px 0;padding:8px;border:1px solid #f3dce6;border-radius:9px;background:#fff}.denda-form input,.denda-form textarea{box-sizing:border-box;width:100%;padding:7px;border:1px solid #f0cbd9;border-radius:7px;font:inherit}.denda-form textarea{min-height:48px;resize:vertical}.btn-lunas{border:0;border-radius:7px;padding:8px 10px;background:#ad1457;color:#fff;font-weight:700;cursor:pointer}.btn-bebas{background:#6e49a5}.ledger-note{display:block;margin-top:5px;color:#745f68;font-size:11px;line-height:1.45}.denda-info{font-size:11px;color:#6f5963}
@media(max-width:700px){.riwayat-body{padding:16px}.riwayat-table{min-width:1300px}}
</style>
<section class="riwayat-wrap"><header class="riwayat-head"><h2><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Keterlambatan</h2><p>Catat pembayaran sebagian atau pengurangan/pembebasan denda. Sisa tagihan dihitung otomatis.</p></header><div class="riwayat-body">
<?php if ($pesan_riwayat !== ''): ?><div class="denda-msg <?= $esc_riwayat($jenis_pesan_riwayat); ?>"><?= $esc_riwayat($pesan_riwayat); ?></div><?php endif; ?>
<div class="riwayat-scroll"><table class="riwayat-table"><thead><tr><th>ID</th><th>Anggota</th><th>Buku</th><th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Denda Awal</th><th>Sudah Dibayar</th><th>Dikurangi / Dibebaskan</th><th>Sisa & Tindakan</th></tr></thead><tbody>
<?php if ($transaksi && $transaksi->num_rows > 0): while ($trx = $transaksi->fetch_assoc()): $sisa_trx = max(0, (int)$trx['denda'] - (int)$trx['dibayar'] - (int)$trx['dibebaskan']); ?>
<tr class="<?= (int)$trx['id_pinjam'] === $transaksi_baru ? 'transaksi-baru' : ''; ?>"><td><b>#<?= $esc_riwayat($trx['id_pinjam']); ?></b></td><td><?= $esc_riwayat($trx['nama_anggota'] ?? $trx['NIM']); ?><br><small><?= $esc_riwayat($trx['NIM']); ?></small></td><td><?= $esc_riwayat($trx['judul'] ?? 'Buku dihapus'); ?></td><td><?= $esc_riwayat($trx['tgl_kembali_seharusnya']); ?></td><td><?= $esc_riwayat($trx['tgl_kembali_sebenarnya'] ?: '—'); ?></td><td>Rp <?= number_format((int)$trx['denda'], 0, ',', '.'); ?></td><td>Rp <?= number_format((int)$trx['dibayar'], 0, ',', '.'); ?><?php if ($trx['rincian_pembayaran']): ?><small class="ledger-note"><?= $esc_riwayat($trx['rincian_pembayaran']); ?></small><?php endif; ?></td><td>Rp <?= number_format((int)$trx['dibebaskan'], 0, ',', '.'); ?><?php if ($trx['rincian_pembebasan']): ?><small class="ledger-note"><?= $esc_riwayat($trx['rincian_pembebasan']); ?></small><?php endif; ?></td><td class="denda-action">
<?php if ($sisa_trx > 0): ?>
    <div class="denda-balance">Sisa: Rp <?= number_format($sisa_trx, 0, ',', '.'); ?></div>
    <form method="POST" class="denda-form form-konfirmasi-denda" data-konfirmasi="Catat pembayaran denda ini?"><input type="hidden" name="id_pinjam" value="<?= (int)$trx['id_pinjam']; ?>"><input type="hidden" name="catat_pembayaran" value="1"><input type="number" name="nominal" min="1" max="<?= $sisa_trx; ?>" step="1" placeholder="Nominal dibayar (Rp)" required><button type="submit" class="btn-lunas">Catat pembayaran</button></form>
    <form method="POST" class="denda-form form-konfirmasi-denda" data-konfirmasi="Catat pengurangan atau pembebasan denda ini?"><input type="hidden" name="id_pinjam" value="<?= (int)$trx['id_pinjam']; ?>"><input type="hidden" name="catat_pembebasan" value="1"><input type="number" name="nominal" min="1" max="<?= $sisa_trx; ?>" step="1" placeholder="Nominal dikurangi (Rp)" required><textarea name="alasan" maxlength="500" placeholder="Alasan pengurangan/pembebasan" required></textarea><button type="submit" class="btn-lunas btn-bebas">Catat pengurangan</button></form>
<?php else: ?><span class="badge-status <?= $trx['status_denda'] === 'Dibebaskan' ? 'badge-waived' : 'badge-paid'; ?>"><?= $trx['status_denda'] === 'Dibebaskan' ? 'Lunas melalui pembebasan' : 'Lunas dibayar'; ?></span><?php endif; ?>
</td></tr>
<?php endwhile; else: ?><tr><td colspan="9" style="text-align:center;padding:28px;color:#8a6270">Belum ada transaksi keterlambatan yang dikembalikan.</td></tr><?php endif; ?>
</tbody></table></div></div></section>
<script>
document.querySelectorAll('.form-konfirmasi-denda').forEach(function(form){
    form.addEventListener('submit', function(event){
        if (form.dataset.confirmed === 'true') return;
        event.preventDefault();
        Swal.fire({title:'Konfirmasi pencatatan',text:form.dataset.konfirmasi,icon:'question',iconColor:'#c21867',showCancelButton:true,confirmButtonText:'Ya, lanjutkan',cancelButtonText:'Batal',confirmButtonColor:'#c21867',cancelButtonColor:'#9b8790',reverseButtons:true,customClass:{popup:'swal-pink'}}).then(function(result){
            if (result.isConfirmed) { form.dataset.confirmed='true'; form.submit(); }
        });
    });
});
</script>
