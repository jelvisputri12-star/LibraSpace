<?php
include_once 'cek_login.php';
$db_koleksi = new mysqli('localhost', 'root', '', 'perpustakan');
$db_koleksi->set_charset('utf8mb4');
$ambang_stok = 2;
$daftar_stok = $db_koleksi->query('SELECT id_buku,judul,pengarang,stok,lokasi_rak FROM buku WHERE stok <= ' . $ambang_stok . ' ORDER BY stok ASC,judul ASC');
$daftar_sering = $db_koleksi->query("SELECT b.id_buku,b.judul,b.pengarang,b.stok,COUNT(*) AS jumlah_pinjam FROM peminjaman p JOIN buku b ON b.id_buku=p.id_buku WHERE p.tgl_pinjam >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY b.id_buku,b.judul,b.pengarang,b.stok ORDER BY jumlah_pinjam DESC,b.judul ASC LIMIT 10");
$esc_koleksi = static fn($v) => htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
?>
<style>
.koleksi-status-wrap{max-width:1160px;margin:0 auto 28px}.koleksi-status-head{padding:22px 26px;border-radius:18px;color:#fff;background:linear-gradient(120deg,#ad1457,#e91e63);box-shadow:0 12px 28px #d81b6018}.koleksi-status-head h2{margin:0}.koleksi-status-head p{margin:6px 0 0;font-size:13px}.koleksi-status-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-top:18px}.koleksi-status-card{min-width:0;background:#fff;border:1px solid #f2d5e1;border-radius:16px;overflow:hidden;box-shadow:0 9px 25px #6f30410b}.koleksi-status-card h3{margin:0;padding:16px 18px;color:#a30c57;background:#fff5f9;font-size:16px}.koleksi-status-card>p{margin:0;padding:12px 18px 0;color:#826c77;font-size:12px;line-height:1.5}.koleksi-status-scroll{overflow-x:auto;padding:12px 16px 16px}.koleksi-status-table{width:100%;min-width:460px;border-collapse:collapse;font-size:12px}.koleksi-status-table th{padding:10px;text-align:left;background:#fff0f6;color:#a30c57;white-space:nowrap}.koleksi-status-table td{padding:10px;border-bottom:1px solid #f5e3ea;color:#503842}.koleksi-status-table tr:nth-child(even){background:#fffafd}.stok-badge{display:inline-block;padding:5px 8px;border-radius:20px;background:#fff0e5;color:#a64c00;font-weight:800;font-size:11px}.stok-badge.empty{background:#ffebee;color:#b4233e}.koleksi-empty{text-align:center;color:#7e7180;padding:24px!important}
@media(max-width:850px){.koleksi-status-grid{grid-template-columns:1fr}}
@media(max-width:600px){.koleksi-status-head{padding:19px}.koleksi-status-scroll{padding:10px}}
</style>
<div class="koleksi-status-wrap"><header class="koleksi-status-head"><h2><i class="fa-solid fa-boxes-stacked"></i> Peringatan Stok & Buku Sering Dipinjam</h2><p>Stok rendah ditandai jika jumlah tersedia 2 atau kurang. Buku populer dihitung dari peminjaman 30 hari terakhir.</p></header>
<div class="koleksi-status-grid">
<section class="koleksi-status-card"><h3><i class="fa-solid fa-triangle-exclamation"></i> Stok Rendah (≤ <?= $ambang_stok; ?>)</h3><p>Periksa judul berikut untuk mempertimbangkan penambahan eksemplar.</p><div class="koleksi-status-scroll"><table class="koleksi-status-table"><thead><tr><th>ID Buku</th><th>Judul</th><th>Pengarang</th><th>Stok</th><th>Rak</th></tr></thead><tbody>
<?php if ($daftar_stok && $daftar_stok->num_rows > 0): while ($buku = $daftar_stok->fetch_assoc()): ?><tr><td><?= $esc_koleksi($buku['id_buku']); ?></td><td><b><?= $esc_koleksi($buku['judul']); ?></b></td><td><?= $esc_koleksi($buku['pengarang']); ?></td><td><span class="stok-badge <?= (int)$buku['stok'] === 0 ? 'empty' : ''; ?>"><?= (int)$buku['stok'] === 0 ? 'Habis' : (int)$buku['stok'] . ' tersedia'; ?></span></td><td><?= $esc_koleksi($buku['lokasi_rak']); ?></td></tr><?php endwhile; else: ?><tr><td colspan="5" class="koleksi-empty">Tidak ada buku dengan stok rendah.</td></tr><?php endif; ?>
</tbody></table></div></section>
<section class="koleksi-status-card"><h3><i class="fa-solid fa-fire"></i> Paling Sering Dipinjam</h3><p>10 judul teratas berdasarkan transaksi peminjaman selama 30 hari terakhir.</p><div class="koleksi-status-scroll"><table class="koleksi-status-table"><thead><tr><th>No</th><th>Judul</th><th>Pengarang</th><th>Dipinjam</th><th>Stok Kini</th></tr></thead><tbody>
<?php if ($daftar_sering && $daftar_sering->num_rows > 0): $urutan=1; while ($buku = $daftar_sering->fetch_assoc()): ?><tr><td><?= $urutan++; ?></td><td><b><?= $esc_koleksi($buku['judul']); ?></b></td><td><?= $esc_koleksi($buku['pengarang']); ?></td><td><?= number_format((int)$buku['jumlah_pinjam'],0,',','.'); ?> kali</td><td><?= (int)$buku['stok']; ?></td></tr><?php endwhile; else: ?><tr><td colspan="5" class="koleksi-empty">Belum ada transaksi peminjaman dalam 30 hari terakhir.</td></tr><?php endif; ?>
</tbody></table></div></section>
</div></div>
