<?php
include_once 'cek_login.php';
include_once 'database_updates.php';
$halaman = isset($_GET['page']) ? $_GET['page'] : 'beranda';

// URL export Excel lama diarahkan ke endpoint unduhan langsung.
if ($halaman === 'export_excel') {
    header('Location: export_excel.php');
    exit;
}

$ringkasan = ['anggota' => 0, 'buku' => 0, 'dipinjam' => 0, 'terlambat' => 0, 'akan_jatuh_tempo' => 0, 'stok_rendah' => 0, 'denda_belum_lunas' => 0];
try {
    $db_ringkasan = new mysqli('localhost', 'root', '', 'perpustakan');
    if (!$db_ringkasan->connect_error) {
        foreach ([
            'anggota' => 'SELECT COUNT(*) AS jumlah FROM anggota',
            'buku' => 'SELECT COUNT(*) AS jumlah FROM buku',
            'dipinjam' => "SELECT COUNT(*) AS jumlah FROM peminjaman WHERE status = 'Dipinjam'",
            'terlambat' => "SELECT COUNT(*) AS jumlah FROM peminjaman WHERE status = 'Dipinjam' AND tgl_kembali_seharusnya < CURDATE()",
            'akan_jatuh_tempo' => "SELECT COUNT(*) AS jumlah FROM peminjaman WHERE status = 'Dipinjam' AND tgl_kembali_sebenarnya IS NULL AND tgl_kembali_seharusnya BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)",
            'stok_rendah' => 'SELECT COUNT(*) AS jumlah FROM buku WHERE stok <= 2',
            'denda_belum_lunas' => "SELECT COALESCE(SUM(CASE WHEN p.status_denda = 'Belum Lunas' THEN GREATEST(p.denda - COALESCE(pd.dibayar,0) - COALESCE(pd.dibebaskan,0),0) WHEN p.status = 'Dipinjam' AND p.tgl_kembali_seharusnya < CURDATE() THEN DATEDIFF(CURDATE(), p.tgl_kembali_seharusnya) * 10000 ELSE 0 END), 0) AS jumlah FROM peminjaman p LEFT JOIN (SELECT id_pinjam, SUM(CASE WHEN jenis='Pembayaran' THEN nominal ELSE 0 END) AS dibayar, SUM(CASE WHEN jenis='Pembebasan' THEN nominal ELSE 0 END) AS dibebaskan FROM pembayaran_denda GROUP BY id_pinjam) pd ON pd.id_pinjam=p.id_pinjam",
        ] as $kunci => $sql_ringkasan) {
            $hasil_ringkasan = $db_ringkasan->query($sql_ringkasan);
            if ($hasil_ringkasan) {
                $ringkasan[$kunci] = (int) $hasil_ringkasan->fetch_assoc()['jumlah'];
            }
        }
        $db_ringkasan->close();
    }
} catch (mysqli_sql_exception $e) {
    // Halaman tetap dapat dirender tanpa ringkasan apabila database belum tersedia.
}

$daftar_halaman = [
    'anggota'        => 'anggota.php',        
    'edit_anggota'   => 'edit_anggota.php',  
    'export_excel'   => 'export_excel.php',
    'tambah_anggota' => 'tambah_anggota.php',
    'buku'           => 'buku.php',
    'edit_buku'       => 'edit_buku.php',
    'pinjam'         => 'pinjam.php',         
    'kembali'        => 'kembali.php', 
    'riwayat'        => 'riwayat.php',
    'riwayat_anggota' => 'riwayat_anggota.php',
    'status_koleksi' => 'status_koleksi.php',
    'audit'          => 'audit.php',
    'laporan_bulanan' => 'laporan_bulanan.php',
    'pengingat'      => 'pengingat.php',
    'cari_buku'      => 'cari_buku.php',
    'daftar_buku'    => 'daftar_buku.php', 
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LibraSpace — Smart Library Management System</title>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="app.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

    <style>
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: linear-gradient(160deg, #fff5f8 0%, #fdeef3 100%);
            min-height: 100vh;
        }

        .app-layout {
            display: flex;
            min-height: 100vh;
        }

        .konten-halaman {
            flex: 1;
            padding: 30px 40px;
            max-width: 1100px;
            box-sizing: border-box;
            overflow-x: auto;
        }

        @media (max-width: 768px) {
            .app-layout {
                flex-direction: column;
            }
        }
        .app-layout {
            display: flex;
            min-height: 100vh;
            position: relative;
        }

        .konten-halaman {
             flex: 1;
             padding: 30px 40px;
            box-sizing: border-box;
            overflow-x: auto;
            transition: margin-left 0.3s ease;
        }
    </style>
</head>
<body>

    <div class="app-layout">
        <!-- Panggil Sidebar Menu di Kiri -->
        <?php include 'menu.php'; ?>

        <!-- Bagian Konten Utama di Kanan -->
        <main class="konten-halaman">
            <header class="app-topbar">
                <div class="topbar-identity"><span class="topbar-mark"><img src="logo-libra.svg" alt=""></span><div><small>Selamat datang kembali,</small><strong>di LibraSpace!</strong></div></div>
                <form class="topbar-search" action="index.php?page=cari_buku" method="POST" role="search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="keyword" placeholder="Cari judul buku..." aria-label="Cari judul buku"></form>
                <div class="topbar-user"><span class="topbar-avatar"><?= strtoupper(substr($_SESSION['nama'] ?? '?', 0, 1)); ?></span><span><?= htmlspecialchars($_SESSION['nama'] ?? ''); ?></span></div>
            </header>
            <?php
            if ($halaman === 'beranda') {
                ?>
                <section class="hero-beranda">
                    <div class="hero-copy">
                        <div class="hero-lencana"><i class="fa-solid fa-book-open"></i> SMART LIBRARY MANAGEMENT SYSTEM</div>
                        <h1 class="hero-judul">Selamat datang di LibraSpace</h1>
                        <p class="hero-sub">Kelola koleksi, anggota, dan transaksi perpustakaan dalam satu ruang yang praktis.</p>
                        <a class="hero-action" href="index.php?page=anggota"><i class="fa-solid fa-rocket"></i> Mulai Sekarang <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                    <svg class="hero-illustration" viewBox="0 0 360 250" role="img" aria-label="Ilustrasi tumpukan buku dan buku terbuka">
                        <defs><linearGradient id="bookPink" x1="0" x2="1" y1="0" y2="1"><stop stop-color="#ff9bc5"/><stop offset="1" stop-color="#c30d68"/></linearGradient><linearGradient id="bookLight" x1="0" x2="1"><stop stop-color="#fff"/><stop offset="1" stop-color="#ffd6e8"/></linearGradient></defs>
                        <circle cx="214" cy="124" r="112" fill="#fff" opacity=".12"/><path d="M210 234h130" stroke="#fff" stroke-opacity=".45" stroke-width="3" stroke-linecap="round"/>
                        <g transform="translate(174 54) rotate(4)"><rect x="14" y="0" width="142" height="39" rx="10" fill="url(#bookPink)"/><path d="M28 7h110" stroke="#ffcae1" stroke-width="4" stroke-linecap="round"/><rect x="0" y="35" width="168" height="55" rx="12" fill="#b81265"/><path d="M18 46v32" stroke="#ff9bc5" stroke-width="7"/><path d="M125 48h30M125 57h30M125 66h30" stroke="url(#bookLight)" stroke-width="3" stroke-linecap="round"/></g>
                        <g transform="translate(162 132) rotate(-5)"><rect x="0" y="0" width="180" height="59" rx="13" fill="url(#bookPink)"/><path d="M16 10v37" stroke="#ffb5d3" stroke-width="7"/><path d="M140 13h27M140 22h27M140 31h27M140 40h27" stroke="#ffeaf3" stroke-width="3" stroke-linecap="round"/><path d="M171 9v42" stroke="#a80d57" stroke-width="4"/></g>
                        <g transform="translate(32 116)"><path d="M0 18Q36 2 73 19v79Q37 81 0 96z" fill="url(#bookLight)"/><path d="M73 19Q110 2 146 18v78q-36-15-73 3z" fill="#fff4f9"/><path d="M73 19v80M12 31q24-9 47 1M12 45q24-9 47 1M12 59q24-9 47 1M85 32q23-10 48-1M85 46q23-10 48-1M85 60q23-10 48-1" fill="none" stroke="#ec8db6" stroke-width="3" stroke-linecap="round"/></g>
                        <path d="m53 70 4-12 4 12 12 4-12 4-4 12-4-12-12-4zM118 39l3-8 3 8 8 3-8 3-3 8-3-8-8-3z" fill="#fff" opacity=".9"/>
                    </svg>
                </section>

                <section class="ringkasan-dashboard" aria-label="Ringkasan perpustakaan">
                    <a class="kartu-statistik" href="index.php?page=anggota"><span class="stat-ikon"><i class="fa-solid fa-users"></i></span><div><p>Total Anggota</p><strong><?= number_format($ringkasan['anggota'], 0, ',', '.'); ?></strong></div><i class="stat-arrow fa-solid fa-arrow-right"></i></a>
                    <a class="kartu-statistik" href="index.php?page=daftar_buku"><span class="stat-ikon"><i class="fa-solid fa-book-open"></i></span><div><p>Koleksi Buku</p><strong><?= number_format($ringkasan['buku'], 0, ',', '.'); ?></strong></div><i class="stat-arrow fa-solid fa-arrow-right"></i></a>
                    <a class="kartu-statistik" href="index.php?page=kembali"><span class="stat-ikon"><i class="fa-solid fa-right-left"></i></span><div><p>Sedang Dipinjam</p><strong><?= number_format($ringkasan['dipinjam'], 0, ',', '.'); ?></strong></div><i class="stat-arrow fa-solid fa-arrow-right"></i></a>
                </section>
                <section class="monitoring-section" aria-label="Pemantauan keterlambatan dan denda">
                    <div class="dashboard-section-title monitoring-title"><div><span>PEMANTAUAN</span><h2>Keterlambatan & Denda</h2></div><p>Denda Rp10.000 per hari untuk setiap buku yang terlambat.</p></div>
                    <div class="monitoring-dashboard">
                        <a class="kartu-statistik" href="index.php?page=kembali"><span class="stat-ikon"><i class="fa-solid fa-triangle-exclamation"></i></span><div><p>Buku Terlambat</p><strong><?= number_format($ringkasan['terlambat'], 0, ',', '.'); ?></strong></div><i class="stat-arrow fa-solid fa-arrow-right"></i></a>
                        <a class="kartu-statistik" href="index.php?page=riwayat"><span class="stat-ikon"><i class="fa-solid fa-money-bill-wave"></i></span><div><p>Estimasi Denda Belum Dibayar</p><strong>Rp <?= number_format($ringkasan['denda_belum_lunas'], 0, ',', '.'); ?></strong></div><i class="stat-arrow fa-solid fa-arrow-right"></i></a>
                    </div>
                </section>
                <section class="dashboard-reminder">
                    <span class="dashboard-laporan-label">PENGINGAT PETUGAS</span>
                    <div><h2>Jatuh tempo 7 hari ke depan</h2><p><?= number_format($ringkasan['akan_jatuh_tempo'], 0, ',', '.'); ?> peminjaman perlu dipantau, termasuk buku yang jatuh tempo hari ini.</p></div>
                    <a href="index.php?page=pengingat"><i class="fa-solid fa-bell"></i> Buka Pengingat</a>
                </section>
                <section class="dashboard-reminder dashboard-stok">
                    <span class="dashboard-laporan-label">PEMANTAUAN KOLEKSI</span>
                    <div><h2>Stok buku menipis</h2><p><?= number_format($ringkasan['stok_rendah'], 0, ',', '.'); ?> judul memiliki stok 2 atau kurang. Lihat juga buku yang paling sering dipinjam.</p></div>
                    <a href="index.php?page=status_koleksi"><i class="fa-solid fa-boxes-stacked"></i> Lihat Koleksi</a>
                </section>
                <section class="dashboard-laporan">
                    <div><span class="dashboard-laporan-label">LAPORAN</span><h2>Laporan Bulanan</h2><p>Lihat ringkasan bulanan atau unduh file Excel untuk bulan ini.</p></div>
                    <div class="dashboard-laporan-actions"><a href="index.php?page=laporan_bulanan"><i class="fa-solid fa-chart-column"></i> Buka Laporan</a><a class="dashboard-laporan-download" href="unduh_laporan_bulanan.php?bulan=<?= date('Y-m'); ?>"><i class="fa-solid fa-download"></i> Unduh Bulan Ini</a></div>
                </section>
                <div class="dashboard-section-title"><div><span>RUANG KERJA</span><h2>Akses cepat</h2></div><p>Pilih aktivitas untuk mulai mengelola perpustakaan.</p></div>

                <!-- Menu akses cepat; fitur lainnya tersedia di sidebar. -->
                <div class="grid-menu">
                    <a href="index.php?page=anggota" class="kartu-menu">
                        <div class="ikon-menu"><i class="fa-solid fa-users"></i></div>
                        <div class="teks-menu">
                            <h3>Data Anggota</h3>
                            <p>Lihat & cari seluruh anggota terdaftar</p>
                        </div>
                    </a>
                    <a href="index.php?page=tambah_anggota" class="kartu-menu">
                        <div class="ikon-menu"><i class="fa-solid fa-user-plus"></i></div>
                        <div class="teks-menu">
                            <h3>Tambah Anggota</h3>
                            <p>Daftarkan anggota perpustakaan baru</p>
                        </div>
                    </a>
                    <a href="index.php?page=buku" class="kartu-menu">
                        <div class="ikon-menu"><i class="fa-solid fa-book-open"></i></div>
                        <div class="teks-menu">
                            <h3>Tambah Data Buku</h3>
                            <p>Masukkan koleksi buku ke katalog</p>
                        </div>
                    </a>
                    <a href="index.php?page=pinjam" class="kartu-menu">
                        <div class="ikon-menu"><i class="fa-solid fa-arrow-right-arrow-left"></i></div>
                        <div class="teks-menu">
                            <h3>Peminjaman Buku</h3>
                            <p>Catat transaksi peminjaman buku baru</p>
                        </div>
                    </a>
                    <a href="index.php?page=kembali" class="kartu-menu">
                        <div class="ikon-menu"><i class="fa-solid fa-rotate-left"></i></div>
                        <div class="teks-menu">
                            <h3>Pengembalian Buku</h3>
                            <p>Proses pengembalian & hitung denda</p>
                        </div>
                    </a>
                    <a href="index.php?page=cari_buku" class="kartu-menu">
                        <div class="ikon-menu"><i class="fa-solid fa-magnifying-glass"></i></div>
                        <div class="teks-menu">
                            <h3>Cari Buku</h3>
                            <p>Cari buku berdasarkan judul dengan mudah</p>
                        </div>
                    </a>
                </div>

                <style>
                    .hero-beranda {
                        text-align: center;
                        padding: 45px 20px;
                        color: #ffffff;
                        background: linear-gradient(135deg, #ad1457, #e91e63 55%, #ff4081);
                        border-radius: 20px;
                        box-shadow: 0 14px 34px rgba(216, 27, 96, 0.25);
                    }
                    .hero-lencana {
                        display: inline-block;
                        padding: 6px 16px;
                        background: rgba(255, 255, 255, 0.2);
                        border-radius: 999px;
                        font-size: 13px;
                        font-weight: 700;
                        margin-bottom: 14px;
                    }
                    .hero-judul {
                        margin: 0 0 10px 0;
                        font-size: 28px;
                        line-height: 1.3;
                    }
                    .hero-sub {
                        margin: 0;
                        font-size: 14px;
                        opacity: 0.9;
                    }

                    .grid-menu {
                        display: grid;
                        grid-template-columns: repeat(3, 1fr);
                        gap: 18px;
                        margin-top: 25px;
                    }
                    @media (max-width: 1000px) {
                        .grid-menu { grid-template-columns: repeat(2, 1fr); }
                    }
                    @media (max-width: 650px) {
                        .grid-menu { grid-template-columns: 1fr; }
                    }

                    .kartu-menu {
                        display: flex;
                        align-items: center;
                        gap: 16px;
                        text-decoration: none;
                        background: #ffffff;
                        border: 2px solid #fbd7e4;
                        border-radius: 16px;
                        padding: 20px;
                        color: #4a3038;
                        box-shadow: 0 6px 18px rgba(216, 27, 96, 0.08);
                        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
                    }
                    .kartu-menu:hover {
                        transform: translateY(-4px);
                        box-shadow: 0 10px 24px rgba(233, 30, 99, 0.15);
                        border-color: #e91e63;
                    }
                    .ikon-menu {
                        font-size: 24px;
                        background: #fff0f5;
                        padding: 14px;
                        border-radius: 12px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    }
                    .teks-menu h3 {
                        margin: 0 0 4px 0;
                        font-size: 15px;
                        color: #ad1457;
                    }
                    .teks-menu p {
                        margin: 0;
                        font-size: 12px;
                        color: #8a6270;
                    }
                </style>
                <?php
            } elseif (array_key_exists($halaman, $daftar_halaman)) {
                $nama_file = $daftar_halaman[$halaman];
                $path_file = __DIR__ . '/' . $nama_file;
                if (file_exists($path_file)) {
                    include $path_file;
                } else {
                    http_response_code(404);
                    echo '<h1>404 - Halaman Tidak Ditemukan</h1>';
                }
            } else {
                http_response_code(404);
                echo '<h1>404 - Halaman Tidak Ditemukan</h1>';
            }
            ?>
        </main>
    </div>

</body>
</html>
