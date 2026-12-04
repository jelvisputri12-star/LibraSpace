<?php
$koneksi = mysqli_connect("localhost", "root", "", "perpustakan");

// Tangkap kata kunci pencarian dari form (jika ada yang diketik)
$keyword = isset($_POST['keyword']) ? mysqli_real_escape_string($koneksi, $_POST['keyword']) : '';

// Query pencarian menggunakan LIKE supaya bisa mencocokkan sebagian judul buku
if ($keyword !== '') {
    $query = "SELECT * FROM buku WHERE judul LIKE '%$keyword%' ORDER BY judul ASC";
} else {
    // Jika belum mencari, tampilkan seluruh buku atau kosongkan dulu (di sini kita tampilkan semua)
    $query = "SELECT * FROM buku ORDER BY judul ASC";
}
$result = mysqli_query($koneksi, $query);
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    .form-container {
        max-width: 950px;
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

    .search-box {
        display: flex;
        gap: 10px;
        margin-bottom: 25px;
    }

    .search-input {
        flex: 1;
        padding: 12px 15px;
        border: 2px solid #fce4ec;
        border-radius: 10px;
        font-size: 14px;
        color: #4a3038;
        background-color: #fff9fb;
        outline: none;
        transition: all 0.3s ease;
    }

    .search-input:focus {
        border-color: #e91e63;
        background-color: #ffffff;
        box-shadow: 0 0 0 4px rgba(233, 30, 99, 0.12);
    }

    .btn-search {
        background: linear-gradient(135deg, #ad1457, #e91e63);
        color: white;
        border: none;
        padding: 0 24px;
        font-size: 14px;
        font-weight: bold;
        border-radius: 10px;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .btn-search:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(233, 30, 99, 0.3);
    }

    .tabel-pencarian {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        background: #fff;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #fbd7e4;
    }

    .tabel-pencarian th {
        background-color: #ad1457;
        color: white;
        padding: 12px;
        text-align: left;
    }

    .tabel-pencarian td {
        padding: 12px;
        border-bottom: 1px solid #fce4ec;
        color: #4a3038;
        vertical-align: middle;
    }

    .badge-stok {
        background-color: #e8f5e9;
        color: #2e7d32;
        padding: 4px 8px;
        border-radius: 6px;
        font-weight: bold;
        font-size: 11px;
    }

    .badge-habis {
        background-color: #ffebee;
        color: #c62828;
        padding: 4px 8px;
        border-radius: 6px;
        font-weight: bold;
        font-size: 11px;
    }
</style>

<div class="form-container">
    <div class="form-header">
        <h2><i class="fa-solid fa-magnifying-glass"></i> Pencarian Data Buku</h2>
        <p>Cari judul buku dengan cepat menggunakan kata kunci lengkap atau sebagian judul</p>
    </div>

    <div class="form-body">
        <!-- Form Input Pencarian -->
        <form action="" method="POST" class="search-box">
            <input type="text" name="keyword" class="search-input" placeholder="Masukkan judul buku yang dicari" value="<?= htmlspecialchars($keyword); ?>">
            <button type="submit" class="btn-search">
                <i class="fa-solid fa-search"></i> Cari Buku
            </button>
        </form>

        <h3 style="color: #ad1457; font-size: 16px; margin-bottom: 15px;">
            <i class="fa-solid fa-book-open"></i> Hasil Pencarian Buku
        </h3>

        <div style="overflow-x: auto;">
            <table class="tabel-pencarian">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Buku</th>
                        <th>Judul Buku</th>
                        <th>Pengarang</th>
                        <th>Penerbit</th>
                        <th>Tahun</th>
                        <th>Status Stok</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) { ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><b><?= $row['id_buku']; ?></b></td>
                                <td><?= $row['judul']; ?></td>
                                <td><?= $row['pengarang']; ?></td>
                                <td><?= $row['penerbit']; ?></td>
                                <td><?= $row['tahun_terbit']; ?></td>
                                <td>
                                    <?php if ($row['stok'] > 0) { ?>
                                        <span class="badge-stok">Tersedia</span>
                                    <?php } else { ?>
                                        <span class="badge-habis">Dipinjam</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } 
                    } else { ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #8a6270; padding: 30px;">
                                <i class="fa-solid fa-triangle-exclamation" style="font-size: 24px; margin-bottom: 8px; display: block; color: #e91e63;"></i>
                                Buku dengan kata kunci <b>"<?= htmlspecialchars($keyword); ?>"</b> tidak ditemukan di dalam sistem.
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>