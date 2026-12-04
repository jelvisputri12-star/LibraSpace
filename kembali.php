<?php
include_once 'cek_login.php';
include_once 'catat_aktivitas.php';
$koneksi = mysqli_connect("localhost", "root", "", "perpustakan");

$pesan = "";
$tarif_denda_per_hari = 10000;
$redirect_riwayat_id = 0;

// Proses ketika tombol "Proses Pengembalian" diklik
if (isset($_POST['proses_kembali'])) {
    $id_pinjam = filter_input(INPUT_POST, 'id_pinjam', FILTER_VALIDATE_INT);
    $tgl_kembali_sebenarnya = date('Y-m-d'); // Tanggal aktual hari ini

    // Kunci transaksi agar pengembalian ganda tidak menambah stok dua kali.
    mysqli_begin_transaction($koneksi);
    $stmt = mysqli_prepare($koneksi, "SELECT id_buku, tgl_kembali_seharusnya FROM peminjaman WHERE id_pinjam = ? AND status = 'Dipinjam' AND (tgl_kembali_sebenarnya IS NULL OR tgl_kembali_sebenarnya = '0000-00-00' OR tgl_kembali_sebenarnya = '') FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'i', $id_pinjam);
    mysqli_stmt_execute($stmt);
    $data_pinjam = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($id_pinjam && $data_pinjam) {
        $tgl_seharusnya = $data_pinjam['tgl_kembali_seharusnya'];
        $id_buku = $data_pinjam['id_buku'];

        // Denda keterlambatan: Rp10.000 per hari untuk setiap buku.
        $denda = 0;
        if ($tgl_kembali_sebenarnya > $tgl_seharusnya) {
            $datetime_seharusnya = new DateTime($tgl_seharusnya);
            $datetime_aktual = new DateTime($tgl_kembali_sebenarnya);
            $selisih_hari = $datetime_seharusnya->diff($datetime_aktual)->days;
            
            $denda = $selisih_hari * $tarif_denda_per_hari;
        }

        $status_denda = $denda > 0 ? 'Belum Lunas' : 'Tidak Ada';
        $stmt_update = mysqli_prepare($koneksi, "UPDATE peminjaman SET tgl_kembali_sebenarnya = ?, denda = ?, status_denda = ?, status = 'Dikembalikan' WHERE id_pinjam = ? AND status = 'Dipinjam'");
        mysqli_stmt_bind_param($stmt_update, 'sisi', $tgl_kembali_sebenarnya, $denda, $status_denda, $id_pinjam);
        $berhasil_update = mysqli_stmt_execute($stmt_update) && mysqli_stmt_affected_rows($stmt_update) === 1;

        $stmt_stok = mysqli_prepare($koneksi, "UPDATE buku SET stok = stok + 1 WHERE id_buku = ?");
        mysqli_stmt_bind_param($stmt_stok, 'i', $id_buku);
        if ($berhasil_update && mysqli_stmt_execute($stmt_stok)) {
            mysqli_commit($koneksi);
            catatAktivitas($koneksi, 'Pengembalian', 'Peminjaman', $id_pinjam, 'Pengembalian buku ' . $id_buku . ' diproses dengan denda Rp ' . number_format($denda, 0, ',', '.') . '.');
            if ($denda > 0) {
                $redirect_riwayat_id = $id_pinjam;
            } else {
                $pesan = "<div class='alert-sukses'>Buku berhasil dikembalikan tepat waktu. Total denda: <b>Rp 0</b>.</div>";
            }
        } else {
            mysqli_rollback($koneksi);
            $pesan = "<div class='alert-gagal'>Gagal memproses pengembalian. Silakan muat ulang halaman dan coba lagi.</div>";
        }
    } else {
        mysqli_rollback($koneksi);
        $pesan = "<div class='alert-gagal'>Peminjaman ini sudah dikembalikan atau tidak ditemukan.</div>";
    }
}

// Ambil daftar buku yang statusnya masih 'Dipinjam' atau tanggal kembalinya masih kosong
$query_daftar_pinjam = mysqli_query($koneksi, "
    SELECT p.*, a.nama AS nama_anggota, b.judul 
    FROM peminjaman p 
    JOIN anggota a ON p.NIM = a.NIM 
    JOIN buku b ON p.id_buku = b.id_buku 
    WHERE p.status = 'Dipinjam'
      AND (p.tgl_kembali_sebenarnya IS NULL OR p.tgl_kembali_sebenarnya = '0000-00-00' OR p.tgl_kembali_sebenarnya = '')
    ORDER BY p.tgl_pinjam DESC
");
?>

<div class="form-container">
                            <div class="form-header">
        <h2><i class="fa-solid fa-rotate-left"></i> Pengembalian Buku & Hitung Denda Otomatis</h2>
        <p>Denda keterlambatan Rp10.000 per hari untuk setiap buku</p>
    </div>

    <div class="form-body">
        <?= $pesan; ?>

        <div style="overflow-x: auto;">
            <table class="tabel-buku">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Pinjam</th>
                        <th>Peminjam (Anggota)</th>
                        <th>Judul Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Tenggat Jatuh Tempo</th>
                        <th>Estimasi Denda Otomatis</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if ($query_daftar_pinjam && mysqli_num_rows($query_daftar_pinjam) > 0) {
                        while ($row = mysqli_fetch_assoc($query_daftar_pinjam)) {
                            $tgl_seharusnya = $row['tgl_kembali_seharusnya'];
                            $tgl_hari_ini = date('Y-m-d');
                            $estimasi_denda = 0;
                            $hari_terlambat = 0;

                            if ($tgl_hari_ini > $tgl_seharusnya) {
                                $dt_seharusnya = new DateTime($tgl_seharusnya);
                                $dt_sekarang = new DateTime($tgl_hari_ini);
                                $hari_terlambat = $dt_seharusnya->diff($dt_sekarang)->days;
                                $estimasi_denda = $hari_terlambat * $tarif_denda_per_hari;
                            }
                    ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><b>#<?= htmlspecialchars($row['id_pinjam']); ?></b></td>
                                <td><?= htmlspecialchars($row['nama_anggota']); ?> (<?= htmlspecialchars($row['NIM']); ?>)</td>
                                <td><span style="color: #ad1457; font-weight: bold;"><?= htmlspecialchars($row['judul']); ?></span></td>
                                <td><?= htmlspecialchars($row['tgl_pinjam']); ?></td>
                                <td><?= htmlspecialchars($tgl_seharusnya); ?></td>
                                <td>
                                    <?php if ($estimasi_denda > 0) { ?>
                                        <span style="background: #ffebee; color: #c62828; padding: 4px 8px; border-radius: 6px; font-weight: bold; font-size: 11px;">
                                            Rp <?= number_format($estimasi_denda, 0, ',', '.'); ?> <small>(<?= $hari_terlambat; ?> hari × Rp10.000)</small>
                                        </span>
                                    <?php } else { ?>
                                        <span style="background: #e8f5e9; color: #2e7d32; padding: 4px 8px; border-radius: 6px; font-weight: bold; font-size: 11px;">
                                            Rp 0 <small>(tepat waktu)</small>
                                        </span>
                                    <?php } ?>
                                </td>
                                <td>
                                    <form action="" method="POST" class="form-pengembalian">
                                        <input type="hidden" name="proses_kembali" value="1">
                                        <input type="hidden" name="id_pinjam" value="<?= $row['id_pinjam']; ?>">
                                        <button type="submit" class="btn-kembalikan">
                                            <i class="fa-solid fa-check"></i> Kembalikan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php } 
                    } else { ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #8a6270; padding: 30px;">
                                Tidak ada buku yang sedang dalam status dipinjam saat ini.
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .form-container {
        max-width: 1180px;
        margin: 0 auto;
        background: #ffffff;
        border-radius: 20px;
        box-shadow: 0 15px 35px rgba(216, 27, 96, 0.12);
        border: 2px solid #fbd7e4;
        overflow: hidden;
    }
    .form-header {
        background: linear-gradient(135deg, #ad1457, #e91e63 60%, #ff4081);
        color: #ffffff;
        padding: 25px 30px;
        text-align: left;
    }
    .form-header h2 { margin: 0; font-size: 22px; font-weight: 700; }
    .form-header p { margin: 6px 0 0 0; font-size: 13px; opacity: 0.9; }
    .form-body { padding: 30px; }
    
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
        white-space: nowrap;
    }
    .tabel-buku td {
        padding: 12px;
        border-bottom: 1px solid #fce4ec;
        color: #4a3038;
        vertical-align: middle;
    }
    .btn-kembalikan {
        background: linear-gradient(135deg, #ad1457, #e91e63);
        color: #ffffff;
        border: 1px solid #c21867;
        padding: 9px 13px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: bold;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .btn-kembalikan:hover {
        box-shadow: 0 5px 14px rgba(194, 24, 103, .22);
        transform: translateY(-1px);
    }
    .alert-sukses {
        background: #fff2f7;
        color: #9f1e56;
        padding: 12px 16px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: bold;
        margin-bottom: 20px;
        border: 1px solid #f2c3d8;
    }
    .alert-gagal {
        background: #ffebee;
        color: #c62828;
        padding: 12px 16px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: bold;
        margin-bottom: 20px;
        border: 1px solid #ffcdd2;
    }
    .form-pengembalian { margin:0; }
    .form-body > div[style*="overflow-x"] { border:1px solid #f2dce6; border-radius:13px; }
    .tabel-buku tbody tr:nth-child(even) { background:#fff8fb; }
    .tabel-buku tbody tr:hover { background:#fff0f6; }
    @media (max-width:700px) {
        .form-container { margin:8px auto 24px; border-radius:16px; }
        .form-header { padding:20px; }
        .form-header h2 { font-size:18px; line-height:1.4; }
        .form-body { padding:18px; }
        .tabel-buku { min-width:980px; }
    }
</style>
<script>
document.querySelectorAll('.form-pengembalian').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (form.dataset.confirmed === 'true') return;
        event.preventDefault();
        Swal.fire({
            title: 'Proses pengembalian?',
            text: 'Tanggal kembali dan denda akan dihitung otomatis untuk transaksi ini.',
            icon: 'question',
            iconColor: '#c21867',
            showCancelButton: true,
            confirmButtonText: 'Ya, kembalikan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#c21867',
            cancelButtonColor: '#9b8790',
            reverseButtons: true,
            customClass: { popup: 'swal-pink' }
        }).then(function (result) {
            if (result.isConfirmed) {
                form.dataset.confirmed = 'true';
                form.requestSubmit();
            }
        });
    });
});
</script>
<?php if ($redirect_riwayat_id > 0): ?>
<script>window.location.href = 'index.php?page=riwayat&baru=<?= (int) $redirect_riwayat_id; ?>';</script>
<?php endif; ?>
