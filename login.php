<?php
session_start();
if (!empty($_SESSION['login'])) { header("Location: index.php"); exit(); }
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — LibraSpace</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="auth.css">
</head>
<body>
<div class="auth-card">
    <div class="auth-brand"><img src="logo-libra.svg" alt=""><div><strong>LibraSpace</strong><span>SMART LIBRARY MANAGEMENT SYSTEM</span></div></div>
    <div class="auth-header">
        <div class="auth-ikon"><img src="logo-libra.svg" alt=""></div>
        <h2>Selamat Datang</h2>
        <p>Masuk untuk melanjutkan ke ruang kerja perpustakaan Anda</p>
    </div>

    <div class="auth-body">
        <?php if ($flash): ?>
            <div class="alert <?= htmlspecialchars($flash['type']); ?>"><?= htmlspecialchars($flash['text']); ?></div>
        <?php endif; ?>

        <form action="proses_login.php" method="POST">
            <div class="form-group">
                <label for="email"><i class="fa-solid fa-envelope"></i> Email</label>
                <input type="email" id="email" name="email" placeholder="nama@email.com" required autofocus>
            </div>

            <div class="form-group">
                <label for="password"><i class="fa-solid fa-lock"></i> Password</label>
                <div class="pw-wrap">
                    <input type="password" id="password" name="password" placeholder="Password Anda" required>
                    <button type="button" class="toggle" onclick="togglePw()" aria-label="Tampilkan password">
                        <i class="fa-solid fa-eye" id="ikonMata"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn">Masuk <i class="fa-solid fa-arrow-right"></i></button>
        </form>

        <p class="foot">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
    </div>
</div>

<script>
function togglePw() {
    var p = document.getElementById('password');
    var i = document.getElementById('ikonMata');
    var tampil = p.type === 'password';
    p.type = tampil ? 'text' : 'password';
    i.className = tampil ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
}
</script>
</body>
</html>
