<?php
include_once 'cek_login.php';
include_once 'catat_aktivitas.php';
$db = new mysqli('localhost', 'root', '', 'perpustakan');
$db->set_charset('utf8mb4');
$id = trim($_GET['id'] ?? $_POST['id_buku'] ?? '');
$pesan_edit = '';
$edit_berhasil = false;
$stmt = $db->prepare('SELECT * FROM buku WHERE id_buku = ?');
$stmt->bind_param('s', $id);
$stmt->execute();
$buku = $stmt->get_result()->fetch_assoc();

if (!$buku) {
    echo '<div class="form-container"><div class="form-body">Buku tidak ditemukan. <a href="index.php?page=daftar_buku">Kembali ke daftar buku</a></div></div>';
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_edit'])) {
    $judul = trim($_POST['judul'] ?? '');
    $pengarang = trim($_POST['pengarang'] ?? '');
    $penerbit = trim($_POST['penerbit'] ?? '');
    $edisi = trim($_POST['edisi'] ?? '');
    $tahun = (int) ($_POST['tahun_terbit'] ?? 0);
    $isbn = trim($_POST['isbn'] ?? '');
    $kategori = trim($_POST['kategori'] ?? 'Umum');
    $stok = max(0, (int) ($_POST['stok'] ?? 0));
    $rak = trim($_POST['lokasi_rak'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $cover = $buku['img_cover'];
    if (!empty($_FILES['img_cover']['tmp_name']) && is_uploaded_file($_FILES['img_cover']['tmp_name'])) {
        $cover = file_get_contents($_FILES['img_cover']['tmp_name']);
    }
    $update = $db->prepare('UPDATE buku SET judul=?, pengarang=?, penerbit=?, edisi=?, tahun_terbit=?, isbn=?, kategori=?, stok=?, lokasi_rak=?, deskripsi=?, img_cover=? WHERE id_buku=?');
    $update->bind_param('ssssississss', $judul, $pengarang, $penerbit, $edisi, $tahun, $isbn, $kategori, $stok, $rak, $deskripsi, $cover, $id);
    if ($update->execute()) {
        catatAktivitas($db, 'Edit Buku', 'Buku', $id, 'Memperbarui data buku "' . $judul . '".');
        $edit_berhasil = true;
        $stmt = $db->prepare('SELECT * FROM buku WHERE id_buku = ?');
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $buku = $stmt->get_result()->fetch_assoc();
    } else {
        $pesan_edit = 'Perubahan belum berhasil disimpan. Periksa kembali data buku.';
    }
}
$esc = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
.editb-wrap{max-width:900px;margin:20px auto;background:#fff;border:1px solid #f4cddd;border-radius:18px;overflow:hidden;box-shadow:0 12px 30px #d81b6018}.editb-head{padding:22px 28px;color:white;background:linear-gradient(135deg,#ad1457,#e91e63)}.editb-head h2{margin:0}.editb-head p{margin:6px 0 0}.editb-body{padding:26px}.editb-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.editb-field label{display:block;margin-bottom:6px;color:#ad1457;font-weight:700;font-size:13px}.editb-field input,.editb-field textarea,.editb-field select{box-sizing:border-box;width:100%;padding:11px;border:1px solid #f1c9d8;border-radius:9px;background:#fffafd}.editb-field.full{grid-column:1/-1}.editb-actions{display:flex;justify-content:space-between;margin-top:20px}.editb-actions a,.editb-actions button{padding:11px 16px;border:0;border-radius:9px;text-decoration:none;font-weight:700;cursor:pointer}.editb-actions a{background:#fce8f0;color:#9d1756}.editb-actions button{background:#c21867;color:white}.editb-msg{padding:12px;background:#f1fff4;color:#24783b;border-radius:9px;margin-bottom:15px}@media(max-width:650px){.editb-grid{grid-template-columns:1fr}.editb-field.full{grid-column:auto}.editb-body{padding:18px}}
</style>
<section class="editb-wrap"><header class="editb-head"><h2><i class="fa-solid fa-pen-to-square"></i> Edit Data Buku</h2><p>Perbarui informasi koleksi dan ketersediaannya.</p></header><div class="editb-body">
<?php if ($pesan_edit !== '' && !$edit_berhasil): ?><div class="editb-msg" style="background:#fff1f4;color:#a51d4d"><?= $esc($pesan_edit); ?></div><?php endif; ?>
<form method="POST" enctype="multipart/form-data"><input type="hidden" name="id_buku" value="<?= $esc($id); ?>"><div class="editb-grid">
<div class="editb-field"><label>ID Buku</label><input value="<?= $esc($id); ?>" disabled></div>
<div class="editb-field"><label>ISBN</label><input name="isbn" value="<?= $esc($buku['isbn']); ?>"></div>
<div class="editb-field full"><label>Judul Buku</label><input name="judul" required value="<?= $esc($buku['judul']); ?>"></div>
<div class="editb-field"><label>Pengarang</label><input name="pengarang" required value="<?= $esc($buku['pengarang']); ?>"></div>
<div class="editb-field"><label>Penerbit</label><input name="penerbit" required value="<?= $esc($buku['penerbit']); ?>"></div>
<div class="editb-field"><label>Kategori</label><input name="kategori" required value="<?= $esc($buku['kategori']); ?>"></div>
<div class="editb-field"><label>Edisi</label><input name="edisi" value="<?= $esc($buku['edisi']); ?>"></div>
<div class="editb-field"><label>Tahun Terbit</label><input type="number" name="tahun_terbit" min="0" max="2099" value="<?= $esc($buku['tahun_terbit']); ?>"></div>
<div class="editb-field"><label>Stok</label><input type="number" name="stok" min="0" required value="<?= $esc($buku['stok']); ?>"></div>
<div class="editb-field"><label>Lokasi Rak</label><input name="lokasi_rak" value="<?= $esc($buku['lokasi_rak']); ?>"></div>
<div class="editb-field full"><label>Deskripsi / Sinopsis</label><textarea name="deskripsi" rows="3"><?= $esc($buku['deskripsi']); ?></textarea></div>
<div class="editb-field full"><label>Ganti Sampul (opsional)</label><input type="file" name="img_cover" accept="image/*"></div>
</div><div class="editb-actions"><a href="index.php?page=daftar_buku"><i class="fa-solid fa-arrow-left"></i> Kembali</a><button type="submit" name="simpan_edit"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button></div></form></div></section>
<?php if ($edit_berhasil): ?>
<script>
Swal.fire({
    title: 'Buku berhasil diedit!',
    text: 'Perubahan informasi buku sudah tersimpan. Anda ingin melanjutkan ke mana?',
    icon: 'success',
    iconColor: '#c21867',
    showDenyButton: true,
    confirmButtonText: 'Daftar Buku',
    denyButtonText: 'Cari Buku',
    confirmButtonColor: '#c21867',
    denyButtonColor: '#ad1457',
    allowOutsideClick: false,
    customClass: { popup: 'swal-pink' }
}).then(function (result) {
    if (result.isConfirmed) window.location.href = 'index.php?page=daftar_buku';
    else if (result.isDenied) window.location.href = 'index.php?page=cari_buku';
});
</script>
<?php endif; ?>
