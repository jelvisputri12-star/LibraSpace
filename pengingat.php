<?php
include_once 'cek_login.php';
$db_pengingat = new mysqli('localhost', 'root', '', 'perpustakan');
$db_pengingat->set_charset('utf8mb4');
$hari_ini = date('Y-m-d');
$batas_pengingat = date('Y-m-d', strtotime('+7 days'));
$stmt_pengingat = $db_pengingat->prepare("SELECT p.id_pinjam,p.NIM,p.tgl_pinjam,p.tgl_kembali_seharusnya,a.nama AS nama_anggota,b.judul FROM peminjaman p LEFT JOIN anggota a ON p.NIM=a.NIM LEFT JOIN buku b ON p.id_buku=b.id_buku WHERE p.status='Dipinjam' AND (p.tgl_kembali_sebenarnya IS NULL OR p.tgl_kembali_sebenarnya='0000-00-00' OR p.tgl_kembali_sebenarnya='') AND p.tgl_kembali_seharusnya <> '0000-00-00' AND p.tgl_kembali_seharusnya <> '' AND p.tgl_kembali_seharusnya <= ? ORDER BY p.tgl_kembali_seharusnya ASC,p.id_pinjam ASC");
$stmt_pengingat->bind_param('s', $batas_pengingat);
$stmt_pengingat->execute();
$daftar_pengingat = $stmt_pengingat->get_result();
$esc_pengingat = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<style>
.pengingat-wrap{max-width:1120px;margin:0 auto;background:#fff;border:1px solid #f0dfb1;border-radius:18px;overflow:hidden;box-shadow:0 12px 30px #806b4612}.pengingat-head{padding:22px 26px;background:linear-gradient(120deg,#8f5600,#d89516);color:#fff}.pengingat-head h2{margin:0}.pengingat-head p{margin:6px 0 0;font-size:13px}.pengingat-body{padding:22px}.pengingat-note{padding:12px 15px;margin-bottom:16px;border:1px solid #f0dfb1;border-radius:10px;background:#fffaf0;color:#73551b;font-size:13px}.pengingat-scroll{overflow-x:auto;border:1px solid #f1e5ca;border-radius:12px}.pengingat-table{width:100%;min-width:780px;border-collapse:collapse;font-size:13px}.pengingat-table th{padding:12px;text-align:left;background:#fff7e5;color:#795000;white-space:nowrap}.pengingat-table td{padding:12px;border-top:1px solid #f3ead8;color:#4c4030}.pengingat-table tr:nth-child(even){background:#fffdf8}.pengingat-badge{display:inline-block;padding:5px 9px;border-radius:20px;font-size:11px;font-weight:800}.pengingat-badge.late{background:#ffebee;color:#b4233e}.pengingat-badge.today{background:#fff0d4;color:#9d5d00}.pengingat-badge.upcoming{background:#e8f5eb;color:#28733b}.pengingat-action{display:inline-block;padding:8px 11px;border-radius:8px;background:#ad1457;color:#fff;text-decoration:none;font-size:12px;font-weight:700}.pengingat-empty{text-align:center!important;padding:28px!important;color:#64806a!important}
@media(max-width:650px){.pengingat-body{padding:16px}}
</style>
<section class="pengingat-wrap"><header class="pengingat-head"><h2><i class="fa-solid fa-bell"></i> Pengingat Jatuh Tempo</h2><p>Daftar pinjaman yang jatuh tempo dalam 7 hari dan pinjaman yang sudah terlambat.</p></header><div class="pengingat-body">
<div class="pengingat-note"><i class="fa-solid fa-circle-info"></i> Hubungi anggota sebelum batas pengembalian. Pinjaman yang melewati tanggal jatuh tempo ditandai merah.</div>
<div class="pengingat-scroll"><table class="pengingat-table"><thead><tr><th>ID</th><th>Anggota</th><th>Buku</th><th>Tanggal Pinjam</th><th>Jatuh Tempo</th><th>Pengingat</th><th>Aksi</th></tr></thead><tbody>
<?php if ($daftar_pengingat->num_rows > 0): while ($item = $daftar_pengingat->fetch_assoc()): $due = $item['tgl_kembali_seharusnya']; $delta = (int) (new DateTimeImmutable($hari_ini))->diff(new DateTimeImmutable($due))->format('%r%a'); ?>
<tr><td>#<?= (int)$item['id_pinjam']; ?></td><td><?= $esc_pengingat($item['nama_anggota'] ?? $item['NIM']); ?><br><small><?= $esc_pengingat($item['NIM']); ?></small></td><td><?= $esc_pengingat($item['judul'] ?? 'Buku dihapus'); ?></td><td><?= $esc_pengingat($item['tgl_pinjam']); ?></td><td><?= $esc_pengingat($due); ?></td><td><?php if ($delta < 0): ?><span class="pengingat-badge late">Terlambat <?= abs($delta); ?> hari</span><?php elseif ($delta === 0): ?><span class="pengingat-badge today">Jatuh tempo hari ini</span><?php else: ?><span class="pengingat-badge upcoming"><?= $delta === 1 ? 'Besok' : 'Dalam ' . $delta . ' hari'; ?></span><?php endif; ?></td><td><a class="pengingat-action" href="index.php?page=kembali"><i class="fa-solid fa-rotate-left"></i> Proses Kembali</a></td></tr>
<?php endwhile; else: ?><tr><td colspan="7" class="pengingat-empty">Tidak ada pinjaman yang jatuh tempo dalam 7 hari ke depan. 👍</td></tr><?php endif; ?>
</tbody></table></div></div></section>
