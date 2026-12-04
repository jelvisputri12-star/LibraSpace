<?php
$page = isset($_GET['page']) ? $_GET['page'] : 'beranda';

$menu = [
    'Beranda'                => 'beranda',
    'Data Anggota'           => 'anggota',
    'Riwayat Anggota'        => 'riwayat_anggota',
    'Tambah Anggota'         => 'tambah_anggota',
    'Tambah Buku'            => 'buku',
    'Peminjaman'             => 'pinjam',
    'Pengembalian'           => 'kembali',
    'Riwayat Keterlambatan'  => 'riwayat',
    'Pengingat Jatuh Tempo'  => 'pengingat',
    'Status Koleksi'         => 'status_koleksi',
    'Laporan Bulanan'        => 'laporan_bulanan',
    'Cari Buku'              => 'cari_buku',
    'Daftar Buku'            => 'daftar_buku',
    'Audit Aktivitas'        => 'audit',
];
?>

<!-- Tombol Toggle Melayang Saat Sidebar Ditutup (Tergeser ke Luar) -->
<button class="sidebar-toggle-btn-outside" onclick="toggleSidebar()" title="Buka Menu">
    <i class="fa-solid fa-bars"></i>
</button>
<button class="sidebar-scrim" type="button" onclick="toggleSidebar()" aria-label="Tutup menu"></button>

<div class="sidebar" id="appSidebar">
    <div class="logo-area">
        <div class="logo">
            <!-- Tombol Toggle di Dalam Header Sidebar -->
            <button class="btn-toggle-inside" onclick="toggleSidebar()" title="Sembunyikan Menu" aria-label="Sembunyikan menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <img class="sidebar-brand-image" src="logo-libra.svg" alt="Logo LibraSpace">
            <span class="logo-brand"><span class="logo-text">LibraSpace</span><small>SMART LIBRARY</small></span>
        </div>
    </div>

    <ul class="menu-list">
        <?php foreach ($menu as $label => $key): ?>
            <li>
                <a href="index.php?page=<?= $key; ?>" class="<?= ($page == $key) ? 'active' : ''; ?>">
                    <i class="<?= ['beranda'=>'fa-solid fa-house','anggota'=>'fa-solid fa-users','riwayat_anggota'=>'fa-solid fa-clock-rotate-left','tambah_anggota'=>'fa-solid fa-user-plus','buku'=>'fa-solid fa-book-medical','pinjam'=>'fa-solid fa-arrow-right-arrow-left','kembali'=>'fa-solid fa-rotate-left','riwayat'=>'fa-solid fa-clock-rotate-left','pengingat'=>'fa-solid fa-bell','status_koleksi'=>'fa-solid fa-boxes-stacked','audit'=>'fa-solid fa-clipboard-list','laporan_bulanan'=>'fa-solid fa-chart-column','cari_buku'=>'fa-solid fa-magnifying-glass','daftar_buku'=>'fa-solid fa-book-open'][$key] ?? 'fa-solid fa-circle'; ?>"></i><span><?= $label; ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <!-- Info pengguna & tombol logout -->
    <div class="user-box">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['nama'] ?? '?', 0, 1)); ?></div>
        <div class="user-info">
            <b><?= htmlspecialchars($_SESSION['nama'] ?? ''); ?></b>
            <a href="logout.php" onclick="konfirmasiLogout(event)"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </div>
</div>

<style>
    .sidebar {
        width: 260px;
        background: #ffffff;
        border-right: 2px solid #fbd7e4;
        box-shadow: 4px 0 20px rgba(216, 27, 96, 0.05);
        display: flex;
        flex-direction: column;
        transition: all 0.3s ease;
        position: relative;
        z-index: 100;
        box-sizing: border-box;
        padding: 20px;
    }

    /* Saat Sidebar Ditutup */
    .sidebar.collapsed {
        margin-left: -260px;
    }

    .logo-area {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 12px;
        border-bottom: 1px solid #fce4ec;
    }

    .logo {
        font-size: 18px;
        font-weight: bold;
        color: #ad1457;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* Tombol Toggle di Dalam Sidebar (Di Sebelah Ikon Logo) */
    .btn-toggle-inside {
        background: #fff0f5;
        color: #ad1457;
        border: 1px solid #fbd7e4;
        width: 34px;
        height: 34px;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        transition: all 0.2s ease;
    }

    .btn-toggle-inside:hover {
        background: #ad1457;
        color: white;
    }

    /* Tombol Toggle Melayang Hanya Muncul Saat Sidebar Ditutup */
    .sidebar-toggle-btn-outside {
        position: fixed;
        top: 20px;
        left: 20px;
        z-index: 90;
        background: linear-gradient(135deg, #ad1457, #e91e63);
        color: white;
        border: none;
        width: 40px;
        height: 40px;
        border-radius: 10px;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(233, 30, 99, 0.3);
        display: none; /* Default tersembunyi */
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }

    /* Tampilkan tombol melayang jika sidebar tertutup */
    .sidebar.collapsed ~ .sidebar-toggle-btn-outside,
    body:has(.sidebar.collapsed) .sidebar-toggle-btn-outside {
        display: flex;
    }

    .menu-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .menu-list li a {
        display: block;
        padding: 12px 16px;
        color: #4a3038;
        text-decoration: none;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 600;
        border: 2px solid transparent;
        transition: all 0.2s ease;
    }

    .menu-list li a:hover {
        background-color: #fff0f5;
        color: #ad1457;
        border-color: #fbd7e4;
    }

    .menu-list li a.active {
        background: linear-gradient(135deg, #ad1457, #e91e63);
        color: white;
        box-shadow: 0 4px 12px rgba(233, 30, 99, 0.25);
    }

    /* Kotak pengguna & logout di bagian bawah sidebar */
    .user-box {
        margin-top: auto;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        background: #fff0f5;
        border: 2px solid #fbd7e4;
        border-radius: 12px;
    }

    .user-avatar {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border-radius: 50%;
        background: linear-gradient(135deg, #ad1457, #e91e63);
        color: #fff;
        font-weight: bold;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .user-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
        font-size: 13px;
        color: #4a3038;
        min-width: 0;
    }

    .user-info b {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .user-info a {
        color: #e91e63;
        font-weight: bold;
        font-size: 12px;
        text-decoration: none;
    }

    .user-info a:hover {
        text-decoration: underline;
    }

    /* Styling SweetAlert2 tema pink */
    .swal-pink {
        border-radius: 20px !important;
        border-top: 6px solid #e91e63;
        font-family: Arial, Helvetica, sans-serif;
    }

    .swal-pink .swal2-title {
        color: #ad1457;
        font-size: 22px;
    }

    .swal-pink .swal2-html-container {
        color: #8a6270;
        font-size: 14px;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function toggleSidebar() {
        var sidebar = document.getElementById('appSidebar');
        if (window.matchMedia('(max-width: 768px)').matches) {
            sidebar.classList.toggle('mobile-open');
            document.body.classList.toggle('mobile-menu-open');
        } else {
            sidebar.classList.toggle('collapsed');
        }
    }

    function konfirmasiLogout(e) {
        e.preventDefault();
        var tujuan = e.currentTarget.href;

        Swal.fire({
            title: 'Keluar dari akun?',
            text: 'Anda harus login lagi untuk mengakses LibraSpace.',
            icon: 'question',
            iconColor: '#e91e63',
            showCancelButton: true,
            confirmButtonText: 'Ya, Logout',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#e91e63',
            cancelButtonColor: '#b0a0a8',
            reverseButtons: true,
            focusCancel: true,
            customClass: { popup: 'swal-pink' }
        }).then(function (hasil) {
            if (hasil.isConfirmed) {
                window.location.href = tujuan;
            }
        });
    }
</script>
