<?php
include_once 'cek_login.php';
$db_audit = new mysqli('localhost', 'root', '', 'perpustakan');
$db_audit->set_charset('utf8mb4');
$tanggal_awal = trim($_GET['dari'] ?? '');
$tanggal_akhir = trim($_GET['sampai'] ?? '');
foreach (['tanggal_awal','tanggal_akhir'] as $variabel_tanggal) {
    $nilai_tanggal = $$variabel_tanggal;
    if ($nilai_tanggal === '') continue;
    $date_obj = DateTime::createFromFormat('!Y-m-d', $nilai_tanggal);
    if (!$date_obj || $date_obj->format('Y-m-d') !== $nilai_tanggal) {
        $$variabel_tanggal = '';
    }
}
$petugas_cari = trim($_GET['petugas'] ?? '');
$aksi_cari = trim($_GET['aksi'] ?? '');
$halaman_log = max(1, (int)($_GET['halaman_log'] ?? 1));
$per_halaman = 200;
$kondisi_audit = "FROM audit_aktivitas WHERE (? = '' OR DATE(waktu) >= ?) AND (? = '' OR DATE(waktu) <= ?) AND (? = '' OR petugas LIKE CONCAT('%', ?, '%')) AND (? = '' OR aksi = ?)";
$stmt_hitung = $db_audit->prepare('SELECT COUNT(*) ' . $kondisi_audit);
$stmt_hitung->bind_param('ssssssss', $tanggal_awal, $tanggal_awal, $tanggal_akhir, $tanggal_akhir, $petugas_cari, $petugas_cari, $aksi_cari, $aksi_cari);
$stmt_hitung->execute();
$jumlah_audit = (int)$stmt_hitung->get_result()->fetch_row()[0];
$total_halaman = max(1, (int)ceil($jumlah_audit / $per_halaman));
$halaman_log = min($halaman_log, $total_halaman);
$offset_audit = ($halaman_log - 1) * $per_halaman;
$sql_audit = 'SELECT petugas,aksi,entitas,id_entitas,keterangan,alamat_ip,waktu ' . $kondisi_audit . ' ORDER BY waktu DESC,id_audit DESC LIMIT ? OFFSET ?';
$stmt_audit = $db_audit->prepare($sql_audit);
$stmt_audit->bind_param('ssssssssii', $tanggal_awal, $tanggal_awal, $tanggal_akhir, $tanggal_akhir, $petugas_cari, $petugas_cari, $aksi_cari, $aksi_cari, $per_halaman, $offset_audit);
$stmt_audit->execute();
$daftar_audit = $stmt_audit->get_result();
$aksi_tersedia = ['Peminjaman','Pengembalian','Penetapan Denda','Pembayaran','Pembebasan','Tambah Buku','Edit Buku','Hapus Buku','Tambah Anggota','Edit Anggota','Hapus Anggota','Data lama'];
$url_halaman_log = static function ($nomor) use ($tanggal_awal, $tanggal_akhir, $petugas_cari, $aksi_cari) {
    return 'index.php?' . http_build_query(['page'=>'audit','dari'=>$tanggal_awal,'sampai'=>$tanggal_akhir,'petugas'=>$petugas_cari,'aksi'=>$aksi_cari,'halaman_log'=>$nomor]);
};
$esc_audit = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<style>
.audit-wrap{max-width:1200px;margin:0 auto 28px;background:#fff;border:1px solid #f2d5e1;border-radius:18px;overflow:hidden;box-shadow:0 12px 30px #d81b6012}.audit-head{padding:22px 26px;background:linear-gradient(120deg,#ad1457,#e91e63);color:#fff}.audit-head h2{margin:0}.audit-head p{margin:6px 0 0;font-size:13px}.audit-body{padding:22px}.audit-filter{display:grid;grid-template-columns:repeat(4,minmax(0,1fr)) auto;align-items:end;gap:10px;padding:14px;border:1px solid #f1dce6;border-radius:12px;background:#fff9fc;margin-bottom:17px}.audit-filter label{display:grid;gap:6px;color:#765e69;font-size:11px;font-weight:700}.audit-filter input,.audit-filter select{box-sizing:border-box;width:100%;height:40px;padding:0 10px;border:1px solid #efd8e3;border-radius:8px;background:#fffafd;color:#493841}.audit-filter button{height:40px;padding:0 15px;border:0;border-radius:8px;background:#ad1457;color:#fff;font-weight:700;cursor:pointer}.audit-note{margin-bottom:12px;color:#887580;font-size:12px}.audit-scroll{overflow-x:auto;border:1px solid #f2dce6;border-radius:12px}.audit-table{width:100%;min-width:1000px;border-collapse:collapse;font-size:12px}.audit-table th{padding:11px;text-align:left;background:#fff0f6;color:#a30c57;white-space:nowrap}.audit-table td{padding:10px;border-top:1px solid #f5e3ea;color:#503842;vertical-align:top}.audit-table tr:nth-child(even){background:#fffafd}.audit-action{display:inline-block;padding:4px 8px;border-radius:15px;background:#f9e8f0;color:#9c1554;font-weight:700;white-space:nowrap}.audit-empty{text-align:center!important;padding:28px!important;color:#887580!important}.audit-pages{display:flex;justify-content:center;align-items:center;gap:14px;margin-top:14px;color:#765e69;font-size:12px}.audit-pages a{padding:8px 11px;border-radius:8px;background:#fff0f6;color:#9c1554;text-decoration:none;font-weight:700}
@media(max-width:850px){.audit-filter{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:520px){.audit-filter{grid-template-columns:1fr}.audit-body{padding:16px}}
</style>
<section class="audit-wrap"><header class="audit-head"><h2><i class="fa-solid fa-clipboard-list"></i> Audit Aktivitas Petugas</h2><p>Catatan aktivitas lama dan aktivitas baru. Data transaksi memakai tanggal yang tersedia; perubahan lama tanpa catatan tanggal/petugas diberi penanda data lama.</p></header><div class="audit-body">
<form class="audit-filter" method="GET" action="index.php"><input type="hidden" name="page" value="audit"><label>Dari tanggal<input type="date" name="dari" value="<?= $esc_audit($tanggal_awal); ?>"></label><label>Sampai tanggal<input type="date" name="sampai" value="<?= $esc_audit($tanggal_akhir); ?>"></label><label>Petugas<input type="search" name="petugas" value="<?= $esc_audit($petugas_cari); ?>" placeholder="Cari nama petugas"></label><label>Aktivitas<select name="aksi"><option value="">Semua aktivitas</option><?php foreach ($aksi_tersedia as $opsi_aksi): ?><option value="<?= $esc_audit($opsi_aksi); ?>" <?= $aksi_cari === $opsi_aksi ? 'selected' : ''; ?>><?= $esc_audit($opsi_aksi); ?></option><?php endforeach; ?></select></label><button type="submit"><i class="fa-solid fa-filter"></i> Filter</button></form>
<?php $mulai_log = $jumlah_audit > 0 ? $offset_audit + 1 : 0; $sampai_log = min($offset_audit + $per_halaman, $jumlah_audit); ?>
<p class="audit-note">Menampilkan <?= number_format($mulai_log,0,',','.'); ?>–<?= number_format($sampai_log,0,',','.'); ?> dari <?= number_format($jumlah_audit,0,',','.'); ?> aktivitas.</p><div class="audit-scroll"><table class="audit-table"><thead><tr><th>Waktu</th><th>Petugas</th><th>Aktivitas</th><th>Data</th><th>Keterangan</th><th>IP</th></tr></thead><tbody>
<?php if ($daftar_audit->num_rows > 0): while ($log = $daftar_audit->fetch_assoc()): ?><tr><td><?= $esc_audit($log['waktu']); ?></td><td><?= $esc_audit($log['petugas']); ?></td><td><span class="audit-action"><?= $esc_audit($log['aksi']); ?></span></td><td><?= $esc_audit($log['entitas']); ?><?= $log['id_entitas'] !== null ? ' #' . $esc_audit($log['id_entitas']) : ''; ?></td><td><?= $esc_audit($log['keterangan']); ?></td><td><?= $esc_audit($log['alamat_ip']); ?></td></tr><?php endwhile; else: ?><tr><td colspan="6" class="audit-empty">Belum ada aktivitas untuk filter ini.</td></tr><?php endif; ?>
</tbody></table></div><?php if ($total_halaman > 1): ?><nav class="audit-pages"><?php if ($halaman_log > 1): ?><a href="<?= $esc_audit($url_halaman_log($halaman_log - 1)); ?>">← Sebelumnya</a><?php endif; ?><span>Halaman <?= $halaman_log; ?> dari <?= $total_halaman; ?></span><?php if ($halaman_log < $total_halaman): ?><a href="<?= $esc_audit($url_halaman_log($halaman_log + 1)); ?>">Berikutnya →</a><?php endif; ?></nav><?php endif; ?></div></section>
