<?php
// file: tampil_anggota.php

// 1. Panggil file koneksi database
include __DIR__ . '/koneksi.php';

// Cek notifikasi status jika ada
if (isset($_GET['status']) && $_GET['status'] === 'edit_sukses'): ?>
    <div style="max-width:600px; margin:10px auto; padding:10px 15px;
                background:#fce4ec; border:1px solid #f48fb1; border-radius:6px;
                color:#c2185b; text-align:center;">
        Data anggota berhasil diperbarui.
    </div>
<?php endif;

// 2. Tangkap kata kunci pencarian jika ada
$kata_kunci = isset($_GET['cari']) ? trim($_GET['cari']) : '';

// 3. Susun query SQL
if ($kata_kunci != '') {
    // Bersihkan input untuk mencegah SQL Injection
    $cari_aman = $mysqli->real_escape_string($kata_kunci);
    $query = "SELECT * FROM ANGGOTA
              WHERE Nama LIKE '%$cari_aman%' OR NIM LIKE '%$cari_aman%'
              ORDER BY NIM ASC";
} else {
    // Ambil semua baris
    $query = "SELECT * FROM ANGGOTA ORDER BY NIM ASC";
}

// 4. Eksekusi query
$result = $mysqli->query($query);

// Ubah kode L/P menjadi teks lengkap (jika sudah teks lengkap, dibiarkan)
function tampil_jk($jk) {
    $jk = trim($jk);
    if (strtoupper($jk) === 'L') return 'Laki-laki';
    if (strtoupper($jk) === 'P') return 'Perempuan';
    return $jk;
}
?>

<style>
    :root {
        --pink-tua: #ad1457;
        --pink-utama: #e91e63;
        --pink-sedang: #f48fb1;
        --pink-muda: #fce4ec;
        --pink-bg: #fff5f8;
        --teks: #4a2c3a;
    }

    .kartu-anggota {
        font-family: 'Segoe UI', Arial, sans-serif;
        color: var(--teks);
        background: #fff;
        margin: 30px auto;
        padding: 28px 30px 32px;
        border-top: 6px solid var(--pink-utama);
        border-radius: 22px;
        box-shadow: 0 10px 30px rgba(233, 30, 99, 0.15);
    }

    .kartu-anggota h2 {
        margin: 0 0 20px;
        color: var(--pink-tua);
    }

    /* Bar atas: form cari + tombol tambah */
    .bar-atas {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 20px;
    }

    .form-cari form {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }

    .form-cari input[type="text"] {
        padding: 9px 14px;
        width: 250px;
        border: 2px solid var(--pink-sedang);
        border-radius: 10px;
        outline: none;
    }

    .form-cari input[type="text"]:focus { border-color: var(--pink-utama); }

    .btn-cari {
        padding: 9px 18px;
        background: var(--pink-utama);
        color: #fff;
        border: none;
        border-radius: 10px;
        font-weight: 700;
        cursor: pointer;
    }

    .btn-cari:hover { background: var(--pink-tua); }

    .btn-reset {
        color: var(--pink-utama);
        font-weight: 600;
        text-decoration: none;
    }

    .btn-tambah {
        padding: 9px 18px;
        background: #fff;
        color: var(--pink-tua);
        border: 2px solid var(--pink-sedang);
        border-radius: 10px;
        font-weight: 700;
        font-size: 14px;
        text-decoration: none;
    }

    .btn-tambah:hover { background: var(--pink-muda); }

    /* Tabel */
    #tabelAnggota { width: 100%; border-collapse: collapse; }

    #tabelAnggota thead th {
        background: var(--pink-tua);
        color: #fff;
        padding: 12px;
        text-align: left;
        border-bottom: none;
    }

    #tabelAnggota tbody td {
        padding: 11px 12px;
        border-bottom: 1px solid var(--pink-muda);
        vertical-align: middle;
    }

    #tabelAnggota tbody tr:nth-child(even) { background: var(--pink-bg); }
    #tabelAnggota tbody tr:hover { background: var(--pink-muda); }

    /* Styling Gambar Foto */
    .img-foto-anggota {
        width: 60px;
        height: 80px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid var(--pink-sedang);
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    /* Link aksi */
    .aksi a {
        font-weight: 700;
        font-size: 13px;
        text-decoration: none;
    }
    .aksi .edit  { color: #1976d2; }
    .aksi .hapus { color: #c0392b; }
    .aksi a:hover { text-decoration: underline; }

    /* Penyesuaian DataTables ke tema pink */
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_info {
        color: var(--teks);
        margin: 10px 0;
    }

    .dataTables_wrapper input,
    .dataTables_wrapper select {
        border: 2px solid var(--pink-sedang);
        border-radius: 8px;
        padding: 4px 8px;
        outline: none;
    }

    .dataTables_wrapper .dataTables_paginate .paginate_button { border-radius: 8px; }

    .dataTables_wrapper .dataTables_paginate .paginate_button.current,
    .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
        background: var(--pink-utama) !important;
        color: #fff !important;
        border: 1px solid var(--pink-utama) !important;
    }

    .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
        background: var(--pink-muda) !important;
        color: var(--pink-tua) !important;
        border: 1px solid var(--pink-sedang) !important;
    }

    table.dataTable.no-footer { border-bottom: 1px solid var(--pink-muda); }
</style>

<div class="kartu-anggota">
    <h2>👥 Data Anggota Perpustakaan</h2>

    <div class="bar-atas">
        <!-- Form Pencarian -->
        <div class="form-cari">
            <form action="" method="GET">
                <input type="hidden" name="page" value="anggota">

                <input type="text" name="cari" placeholder="Cari NIM atau Nama..."
                       value="<?php echo htmlspecialchars($kata_kunci); ?>">

                <button type="submit" class="btn-cari">Cari Data</button>

                <?php if ($kata_kunci != ''): ?>
                    <a href="index.php?page=anggota" class="btn-reset">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <a href="index.php?page=tambah_anggota" class="btn-tambah">+ Tambah Anggota</a>
    </div>

    <!-- Tabel Data -->
    <table id="tabelAnggota" class="display">
        <thead>
            <tr>
                <th>No</th>
                <th>Foto</th> <!-- TAMBAHAN HEADER FOTO -->
                <th>NIM</th>
                <th>Nama Lengkap</th>
                <th>Jenis Kelamin</th>
                <th>Prodi</th>
                <th>Alamat</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    
                    <!-- TAMBAHAN KOLOM FOTO DENGAN TAMPIL_FOTO.PHP -->
                    <td>
                        <img src="tampil_foto.php?nim=<?php echo urlencode($row['NIM']); ?>" 
                             alt="Foto" 
                             class="img-foto-anggota">
                    </td>

                    <td><?php echo htmlspecialchars($row['NIM']); ?></td>
                    <td><?php echo htmlspecialchars($row['Nama']); ?></td>
                    <td><?php echo htmlspecialchars(tampil_jk($row['JenisKelamin'])); ?></td>
                    <td><?php echo htmlspecialchars($row['Prodi']); ?></td>
                    <td><?php echo htmlspecialchars($row['Alamat']); ?></td>
                    <td class="aksi">
                        <a class="edit"
                           href="index.php?page=edit_anggota&nim=<?php echo urlencode($row['NIM']); ?>">Edit</a>
                        |
                        <a class="hapus konfirmasi-hapus-anggota"
                           href="hapus_anggota.php?nim=<?php echo urlencode($row['NIM']); ?>"
                           data-nama="<?php echo htmlspecialchars($row['Nama'], ENT_QUOTES, 'UTF-8'); ?>">Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script>
document.querySelectorAll('.konfirmasi-hapus-anggota').forEach(function (link) {
    link.addEventListener('click', function (event) {
        event.preventDefault();
        Swal.fire({title:'Hapus anggota?',text:'Data ' + (link.dataset.nama || 'anggota ini') + ' akan dihapus dari daftar.',icon:'warning',iconColor:'#c21867',showCancelButton:true,confirmButtonText:'Ya, hapus',cancelButtonText:'Batal',confirmButtonColor:'#c21867',cancelButtonColor:'#9b8790',reverseButtons:true,customClass:{popup:'swal-pink'}}).then(function(result){
            if (result.isConfirmed) window.location.href = link.href;
        });
    });
});
</script>

<!-- Aktifkan DataTables -->
<script>
    $(document).ready(function () {
        $('#tabelAnggota').DataTable({
            pageLength: 5,
            lengthMenu: [5, 10, 25, 50],
            // Kolom Foto (indeks 1) dan Aksi (indeks 7) tidak di-sort
            columnDefs: [{ orderable: false, targets: [1, 7] }], 
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data per halaman",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                infoEmpty: "Tidak ada data",
                infoFiltered: "(difilter dari _MAX_ data)",
                zeroRecords: "Tidak ada data yang ditemukan",
                paginate: { previous: "‹", next: "›" }
            }
        });
    });
</script>
