<?php
include_once 'cek_login.php';
include_once 'catat_aktivitas.php';
$koneksi = mysqli_connect("localhost", "root", "", "perpustakan");
$pesan_pinjam = null;

// Proses simpan data peminjaman jika tombol diklik
if (isset($_POST['simpan_pinjam'])) {
    $NIM = trim($_POST['NIM'] ?? '');
    $id_buku = trim($_POST['id_buku'] ?? '');
    $tgl_pinjam = $_POST['tgl_pinjam'] ?? '';
    $tgl_kembali_seharusnya = $_POST['tgl_kembali_seharusnya'] ?? '';
    $petugas = trim($_POST['petugas'] ?? '');
    $tgl_valid = static function ($tanggal) {
        $dt = DateTime::createFromFormat('!Y-m-d', $tanggal);
        return $dt && $dt->format('Y-m-d') === $tanggal;
    };

    if ($NIM === '' || $id_buku === '' || $petugas === '' || !$tgl_valid($tgl_pinjam) || !$tgl_valid($tgl_kembali_seharusnya) || $tgl_kembali_seharusnya < $tgl_pinjam) {
        $pesan_pinjam = ['tipe' => 'error', 'teks' => 'Lengkapi data dengan benar. Tanggal jatuh tempo harus sama atau setelah tanggal pinjam.'];
    } else {
        mysqli_begin_transaction($koneksi);
        try {
            $cek_buku = $koneksi->prepare('SELECT stok FROM buku WHERE id_buku = ? FOR UPDATE');
            $cek_buku->bind_param('s', $id_buku);
            $cek_buku->execute();
            $data_buku = $cek_buku->get_result()->fetch_assoc();
            if (!$data_buku || (int) $data_buku['stok'] < 1) {
                mysqli_rollback($koneksi);
                $pesan_pinjam = ['tipe' => 'error', 'teks' => 'Buku tidak tersedia atau stoknya sudah habis. Pilih buku lain.'];
            } else {
                $status = 'Dipinjam';
                $insert = $koneksi->prepare('INSERT INTO peminjaman (NIM, id_buku, tgl_pinjam, tgl_kembali_seharusnya, status, petugas) VALUES (?, ?, ?, ?, ?, ?)');
                $insert->bind_param('ssssss', $NIM, $id_buku, $tgl_pinjam, $tgl_kembali_seharusnya, $status, $petugas);
                $insert->execute();
                $update_stok = $koneksi->prepare('UPDATE buku SET stok = stok - 1 WHERE id_buku = ? AND stok > 0');
                $update_stok->bind_param('s', $id_buku);
                $update_stok->execute();
                if ($update_stok->affected_rows !== 1) {
                    throw new RuntimeException('Stok buku berubah saat transaksi diproses.');
                }
                mysqli_commit($koneksi);
                catatAktivitas($koneksi, 'Peminjaman', 'Peminjaman', $insert->insert_id, 'Anggota ' . $NIM . ' meminjam buku ' . $id_buku . ', jatuh tempo ' . $tgl_kembali_seharusnya . '.');
                $pesan_pinjam = ['tipe' => 'success', 'teks' => 'Peminjaman berhasil disimpan. Stok berkurang satu dan tidak dapat menjadi minus.'];
            }
        } catch (Throwable $e) {
            mysqli_rollback($koneksi);
            $pesan_pinjam = ['tipe' => 'error', 'teks' => 'Peminjaman gagal disimpan. Periksa anggota, buku, dan tanggal transaksi.'];
        }
    }
}
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    .form-container {
        max-width: 920px;
        margin: 18px auto 40px;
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
        text-align: left;
        display: flex;
        align-items: center;
        gap: 16px;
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
        padding: 26px 30px 30px;
    }

    .form-intro-icon { width: 52px; height: 52px; flex: 0 0 52px; display:flex; align-items:center; justify-content:center; border-radius:16px; background:rgba(255,255,255,.18); font-size:22px; }
    .form-header-copy { min-width: 0; }
    .form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap: 0 18px; }
    .form-group { min-width:0; }
    .form-group-wide { grid-column:1/-1; }
    .form-help { margin: 0 0 20px; color:#8a6270; font-size:13px; line-height:1.6; }
    .form-control { min-height:46px; }
    .form-actions { display:flex; justify-content:flex-end; padding-top:4px; }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        font-size: 13px;
        color: #ad1457;
    }

    .form-control {
        width: 100%;
        min-width: 0;
        padding: 12px 15px;
        border: 2px solid #fce4ec;
        border-radius: 10px;
        font-size: 14px;
        color: #4a3038;
        background-color: #fff9fb;
        box-sizing: border-box;
        outline: none;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        border-color: #e91e63;
        background-color: #ffffff;
        box-shadow: 0 0 0 4px rgba(233, 30, 99, 0.12);
    }

    .btn-submit {
        background: linear-gradient(135deg, #ad1457, #e91e63);
        color: white;
        border: none;
        padding: 12px 24px;
        font-size: 14px;
        font-weight: bold;
        border-radius: 10px;
        cursor: pointer;
        width: auto;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(233, 30, 99, 0.3);
    }
    .pinjam-error { margin: 0 0 18px; padding:13px 16px; border:1px solid #f2bccd; border-radius:12px; background:#fff2f6; color:#a51d4d; font-size:13px; line-height:1.5; }
    @media (max-width: 640px) {
        .form-container { margin: 8px auto 24px; border-radius:16px; }
        .form-header { padding:20px; align-items:flex-start; }
        .form-header h2 { font-size:18px; line-height:1.35; }
        .form-body { padding:20px; }
        .form-grid { grid-template-columns:1fr; }
        .form-group-wide { grid-column:auto; }
        .form-actions .btn-submit { width:100%; min-width:0; }
    }
</style>

<div class="form-container">
    <div class="form-header">
        <span class="form-intro-icon"><i class="fa-solid fa-book-open-reader"></i></span>
        <div class="form-header-copy"><h2>Peminjaman Buku</h2>
        <p>Catat transaksi peminjaman dan tentukan tanggal pengembaliannya.</p></div>
    </div>

    <div class="form-body">
        <?php if ($pesan_pinjam && $pesan_pinjam['tipe'] === 'error'): ?>
            <div class="pinjam-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($pesan_pinjam['teks'], ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <p class="form-help">Lengkapi data anggota, buku yang tersedia, serta tanggal transaksi. Stok buku akan diperbarui setelah penyimpanan berhasil.</p>
        <form action="" method="POST" id="formPeminjaman">
            <div class="form-grid">
            <!-- 1. Dropdown Anggota -->
            <div class="form-group">
                <label><i class="fa-solid fa-user"></i> Pilih Anggota (Peminjam)</label>
                <select name="NIM" class="form-control" required>
                    <option value="">-- Pilih Anggota Terdaftar --</option>
                    <?php
                    $q_anggota = mysqli_query($koneksi, "SELECT NIM, Nama FROM anggota ORDER BY Nama ASC");
                    while ($mhs = mysqli_fetch_assoc($q_anggota)) {
                        echo "<option value='" . htmlspecialchars($mhs['NIM'], ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($mhs['NIM'] . ' - ' . $mhs['Nama'], ENT_QUOTES, 'UTF-8') . "</option>";
                    }
                    ?>
                </select>
            </div>

            <!-- 2. Dropdown Buku (Hanya menampilkan buku yang stoknya > 0) -->
            <div class="form-group">
                <label><i class="fa-solid fa-book"></i> Pilih Buku yang Tersedia</label>
                <select name="id_buku" class="form-control" required>
                    <option value="">-- Pilih Buku --</option>
                    <?php
                    $q_buku = mysqli_query($koneksi, "SELECT id_buku, judul FROM buku WHERE stok > 0 ORDER BY judul ASC");
                    while ($bk = mysqli_fetch_assoc($q_buku)) {
                        echo "<option value='" . htmlspecialchars($bk['id_buku'], ENT_QUOTES, 'UTF-8') . "'>[ID: " . htmlspecialchars($bk['id_buku'], ENT_QUOTES, 'UTF-8') . '] ' . htmlspecialchars($bk['judul'], ENT_QUOTES, 'UTF-8') . "</option>";
                    }
                    ?>
                </select>
            </div>

            <!-- 3. Tanggal Pinjam -->
            <div class="form-group">
                <label><i class="fa-solid fa-calendar-days"></i> Tanggal Pinjam</label>
                <input type="date" name="tgl_pinjam" class="form-control" value="<?= date('Y-m-d'); ?>" required>
            </div>

            <!-- 4. Tanggal Kembali Seharusnya -->
            <div class="form-group">
                <label><i class="fa-solid fa-calendar-check"></i> Batas Tanggal Kembali</label>
                <input type="date" name="tgl_kembali_seharusnya" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')); ?>" required>
            </div>

            <!-- 5. Petugas -->
            <div class="form-group form-group-wide">
                <label><i class="fa-solid fa-user-shield"></i> Nama Petugas</label>
                <input type="text" name="petugas" class="form-control" placeholder="Masukkan nama petugas perpustakaan" required>
            </div>

            </div>
            <div class="form-actions"><button type="submit" name="simpan_pinjam" class="btn-submit">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Transaksi Peminjaman
            </button></div>
        </form>
    </div>
</div>
<?php if ($pesan_pinjam && $pesan_pinjam['tipe'] === 'success'): ?>
<script>
Swal.fire({title:'Peminjaman berhasil',text:<?= json_encode($pesan_pinjam['teks']); ?>,icon:'success',iconColor:'#c21867',confirmButtonText:'Selesai',confirmButtonColor:'#c21867',customClass:{popup:'swal-pink'}}).then(function(){window.location.href='index.php?page=pinjam';});
</script>
<?php endif; ?>
<script>
document.getElementById('formPeminjaman').addEventListener('submit', function (event) {
    if (this.dataset.confirmed === 'true') return;
    event.preventDefault();
    var form = this;
    Swal.fire({title:'Simpan peminjaman?',text:'Pastikan anggota, buku, dan tanggal transaksi sudah benar.',icon:'question',iconColor:'#c21867',showCancelButton:true,confirmButtonText:'Ya, simpan',cancelButtonText:'Periksa lagi',confirmButtonColor:'#c21867',cancelButtonColor:'#9b8790',reverseButtons:true,customClass:{popup:'swal-pink'}}).then(function(result){
        if (result.isConfirmed) {
            form.dataset.confirmed = 'true';
            form.requestSubmit(event.submitter);
        }
    });
});
</script>
