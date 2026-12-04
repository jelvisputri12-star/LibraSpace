<?php
// cek_login.php - otorisasi: halaman hanya bisa dibuka setelah login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["login"])) {
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(160deg, #fff5f8 0%, #fdeef3 100%);
            font-family: Arial, Helvetica, sans-serif;
        }
        .swal-pink {
            border-radius: 20px !important;
            border-top: 6px solid #e91e63;
        }
        .swal-pink .swal2-title { color: #ad1457; font-size: 22px; }
        .swal-pink .swal2-html-container { color: #8a6270; font-size: 14px; }
    </style>
</head>
<body>
<script>
    if (typeof Swal === 'undefined') {
        // cadangan jika internet mati (SweetAlert gagal dimuat)
        alert('Harap login lebih dulu!');
        window.location.replace('login.php');
    } else {
        Swal.fire({
            title: 'Akses Ditolak',
            text: 'Harap login lebih dulu!',
            icon: 'warning',
            iconColor: '#e91e63',
            confirmButtonText: 'Ke Halaman Login',
            confirmButtonColor: '#e91e63',
            allowOutsideClick: false,
            allowEscapeKey: false,
            customClass: { popup: 'swal-pink' }
        }).then(function () {
            window.location.replace('login.php');
        });
    }
</script>
</body>
</html>
<?php
    die();
}