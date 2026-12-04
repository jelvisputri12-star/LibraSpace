<?php
$koneksi = mysqli_connect("localhost", "root", "", "perpustakan");
$result_buku = mysqli_query($koneksi, "SELECT * FROM buku ORDER BY id_buku DESC");
$pesan_daftar = isset($_GET['hapus']) && $_GET['hapus'] === 'riwayat'
    ? 'Buku tidak dapat dihapus karena sudah memiliki riwayat peminjaman.'
    : (isset($_GET['hapus']) && $_GET['hapus'] === 'gagal' ? 'Buku gagal dihapus. Silakan coba lagi.' : '');
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    .form-container {
        max-width: 1050px;
        margin: 20px auto 40px auto;
        background: #ffffff;
        border-radius: 20px;
        box-shadow: 0 15px 35px rgba(216, 27, 96, 0.12);
        border: 2px solid #fbd7e4;
        overflow: hidden;
    }

    .form-header {
        background: linear-gradient(135deg, #ad1457, #e91e63 60%, #ff4081);
        color: #ffffff;
        padding: 22px 30px;
        text-align: center;
    }

    .form-header h2 {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
    }

    .form-header p {
        margin: 6px 0 0 0;
        font-size: 13px;
        opacity: 0.9;
    }

    .form-body {
        padding: 30px;
    }

    .tabel-buku {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        background: #fff;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #fbd7e4;
    }

    .tabel-buku th {
        background-color: #ad1457;
        color: white;
        padding: 12px;
        text-align: left;
    }

    .tabel-buku td {
        padding: 12px;
        border-bottom: 1px solid #fce4ec;
        color: #4a3038;
        vertical-align: middle;
    }

    .cover-tabel {
        width: 45px;
        height: 60px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid #fbd7e4;
    }
    .aksi-buku { display:flex; gap:7px; }
    .aksi-buku a,.aksi-buku button { border:0; border-radius:8px; padding:8px 10px; color:#fff; font-weight:700; cursor:pointer; text-decoration:none; font-size:12px; }
    .btn-edit-buku { background:#b32469; }
    .btn-hapus-buku { background:#b4233e; }
    .pesan-daftar { padding:12px 15px; border-radius:10px; margin-bottom:14px; background:#fff1f4; color:#a51d4d; border:1px solid #f4c4d2; }
</style>

<div class="form-container">
    <div class="form-header">
        <h2><i class="fa-solid fa-book-open"></i> Daftar Koleksi Buku Perpustakaan</h2>
        <p>Kelola dan pantau seluruh ketersediaan buku dalam katalog sistem 🤗</p>
    </div>

    <div class="form-body">
        <?php if ($pesan_daftar !== ''): ?><div class="pesan-daftar"><?= htmlspecialchars($pesan_daftar, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <div style="overflow-x: auto;">
            <table class="tabel-buku">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Sampul</th>
                        <th>ID & Judul Buku</th>
                        <th>Pengarang / Penerbit</th>
                        <th>Kategori / Edisi</th>
                        <th>Stok / Rak</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if (mysqli_num_rows($result_buku) > 0) {
                        while ($row = mysqli_fetch_assoc($result_buku)) { 
                            $img_src = "";
                            if (!empty($row['img_cover'])) {
                                $img_src = 'data:image/jpeg;base64,' . base64_encode($row['img_cover']);
                            } else {
                                $img_src = 'https://via.placeholder.com/45x60?text=No+Cover';
                            }
                    ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <img src="<?= $img_src; ?>" alt="Cover" class="cover-tabel">
                                </td>
                                <td>
                                    <b>[<?= htmlspecialchars($row['id_buku']); ?>]</b><br>
                                    <span style="color: #ad1457; font-weight: bold;"><?= htmlspecialchars($row['judul']); ?></span>
                                </td>
                                <td>
                                    <?= htmlspecialchars($row['pengarang']); ?><br>
                                    <small style="color: #8a6270;"><?= htmlspecialchars($row['penerbit']); ?> (<?= htmlspecialchars($row['tahun_terbit']); ?>)</small>
                                </td>
                                <td>
                                    <span style="background: #fff0f5; color: #ad1457; padding: 2px 6px; border-radius: 4px; font-size: 11px; font-weight: bold;"><?= htmlspecialchars($row['kategori']); ?></span><br>
                                    <small style="color: #8a6270;"><?= htmlspecialchars($row['edisi']); ?></small>
                                </td>
                                <td>
                                    <?php if ($row['stok'] > 0) { ?>
                                        <span style="background: #e8f5e9; color: #2e7d32; padding: 3px 8px; border-radius: 6px; font-weight: bold; font-size: 11px;">Tersedia (<?= (int) $row['stok']; ?>)</span><br>
                                    <?php } else { ?>
                                        <span style="background: #ffebee; color: #c62828; padding: 3px 8px; border-radius: 6px; font-weight: bold; font-size: 11px;">Stok Habis</span><br>
                                    <?php } ?>
                                    <small style="color: #8a6270;"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($row['lokasi_rak']); ?></small>
                                </td>
                                <td><div class="aksi-buku">
                                    <a class="btn-edit-buku" href="index.php?page=edit_buku&id=<?= rawurlencode($row['id_buku']); ?>" aria-label="Edit <?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <form method="POST" action="hapus_buku.php" class="form-hapus-buku" style="margin:0">
                                        <input type="hidden" name="id_buku" value="<?= htmlspecialchars($row['id_buku'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <button type="submit" class="btn-hapus-buku"><i class="fa-solid fa-trash"></i> Hapus</button>
                                    </form>
                                </div></td>
                            </tr>
                        <?php } 
                    } else { ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #8a6270; padding: 30px;">
                                Belum ada data buku yang tersimpan di database.
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('.form-hapus-buku').forEach(function(form){
    form.addEventListener('submit', function(event){
        event.preventDefault();
        Swal.fire({title:'Hapus buku ini?',text:'Buku dengan riwayat peminjaman akan dilindungi agar data transaksi tetap utuh.',icon:'warning',showCancelButton:true,confirmButtonText:'Ya, hapus',cancelButtonText:'Batal',confirmButtonColor:'#b4233e',cancelButtonColor:'#9b8790',reverseButtons:true,customClass:{popup:'swal-pink'}}).then(function(result){if(result.isConfirmed) form.submit();});
    });
});
</script>
