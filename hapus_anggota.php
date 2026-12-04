<?php
// file: hapus_anggota.php (Praktikum 7.5 - Hapus Data & File Foto Fisik)
include_once 'cek_login.php';
include 'koneksi.php';
include_once 'catat_aktivitas.php';

if (isset($_GET['nim'])) { // Pastikan ada parameter 'nim' di URL
    // Tangkap dan bersihkan parameter NIM untuk mencegah SQL Injection
    $nim = $mysqli->real_escape_string($_GET['nim']);
    $eksekusi = false;
    $pesanError = 'Data anggota tidak dapat dihapus.';
    $nama_foto = '';

    try {
        // Riwayat peminjaman terhubung dengan anggota melalui foreign key.
        $cekRiwayat = $mysqli->prepare('SELECT id_pinjam FROM peminjaman WHERE NIM = ? LIMIT 1');
        $cekRiwayat->bind_param('s', $_GET['nim']);
        $cekRiwayat->execute();
        $adaRiwayat = $cekRiwayat->get_result()->num_rows > 0;
        $cekRiwayat->close();

        if ($adaRiwayat) {
            $pesanError = 'Anggota ini masih memiliki riwayat peminjaman. Data tidak dihapus agar riwayat transaksi perpustakaan tetap tersimpan.';
        } else {
            // Ambil nama foto terlebih dahulu. File baru dihapus setelah query anggota berhasil.
            $query_foto = "SELECT Foto FROM ANGGOTA WHERE NIM = '$nim'";
            $hasil_foto = $mysqli->query($query_foto);
            if ($hasil_foto && $hasil_foto->num_rows > 0) {
                $row = $hasil_foto->fetch_assoc();
                $nama_foto = $row['Foto'] ?? '';
            }

            $query = "DELETE FROM ANGGOTA WHERE NIM = '$nim'";
            $eksekusi = $mysqli->query($query);

            if ($eksekusi && $mysqli->affected_rows === 1) {
                catatAktivitas($mysqli, 'Hapus Anggota', 'Anggota', $_GET['nim'], 'Menghapus data anggota dari daftar.');
            }

            if ($eksekusi && !empty($nama_foto) && is_file('uploads/' . $nama_foto)) {
                unlink('uploads/' . $nama_foto);
            }
        }
    } catch (mysqli_sql_exception $exception) {
        if ((int) $exception->getCode() === 1451) {
            $pesanError = 'Anggota ini masih terhubung dengan riwayat transaksi. Hapus tidak dapat dilakukan agar data peminjaman tetap utuh.';
        } else {
            $pesanError = 'Data anggota belum berhasil dihapus. Silakan coba lagi.';
        }
    }

    // 3. CETAK HALAMAN DENGAN SWEETALERT (UI/UX Konsisten Tema Pink)
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Menghapus Data...</title>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <style>
            body { margin:0; min-height:100vh; display:grid; place-items:center; background:linear-gradient(160deg,#fff5f8,#fdeef3); font-family:Arial,sans-serif; }
            .swal-pink { border-radius:20px!important; border-top:6px solid #e91e63; }
            .swal-pink .swal2-title { color:#ad1457; }
            .swal-pink .swal2-html-container { color:#765e69; }
        </style>
    </head>
    <body>
    <script>
    <?php if ($eksekusi): ?>
        // JIKA HAPUS SUKSES
        Swal.fire({
            title: 'Terhapus!',
            text: 'Data anggota berhasil dihapus dari sistem.',
            icon: 'success',
            confirmButtonText: 'Ke Daftar Anggota',
            confirmButtonColor: '#e91e63', // Disesuaikan dengan tombol tema pink aplikasi kamu
            allowOutsideClick: false,
            customClass: { popup: 'swal-pink' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.replace('index.php?page=anggota');
            }
        }); 
    <?php else: ?>
        // JIKA HAPUS GAGAL
        var pesanError = <?php echo json_encode($pesanError, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
        Swal.fire({
            title: 'Gagal Menghapus!',
            text: pesanError,
            icon: 'error',
            confirmButtonText: 'Kembali',
            confirmButtonColor: '#c2185b',
            allowOutsideClick: false,
            customClass: { popup: 'swal-pink' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.replace('index.php?page=anggota');
            }
        });
    <?php endif; ?>
    </script>
    </body> 
    </html>
    <?php

} else {
    // Jika file diakses langsung dari URL tanpa menyertakan ?nim=...
    header("Location: index.php?page=anggota");
    exit();
}
$mysqli->close();
?>
