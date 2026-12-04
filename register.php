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
    <title>Daftar Akun — LibraSpace</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="auth.css">
</head>
<body>
<div class="auth-card">
    <div class="auth-brand"><img src="logo-libra.svg" alt=""><div><strong>LibraSpace</strong><span>SMART LIBRARY MANAGEMENT SYSTEM</span></div></div>
    <div class="auth-header">
        <div class="auth-ikon"><img src="logo-libra.svg" alt=""></div>
        <h2>Buat Akun Baru</h2>
        <p>Daftar untuk mengakses ruang kerja LibraSpace</p>
    </div>

    <div class="auth-body">
        <?php if ($flash): ?>
            <div class="alert <?= htmlspecialchars($flash['type']); ?>"><?= htmlspecialchars($flash['text']); ?></div>
        <?php endif; ?>

        <form action="proses_register.php" method="POST">
            <div class="form-group">
                <label for="email"><i class="fa-solid fa-envelope"></i> Email</label>
                <input type="email" id="email" name="email" maxlength="50" placeholder="nama@email.com" required autofocus>
            </div>

            <div class="form-group">
                <label for="nama"><i class="fa-solid fa-user"></i> Nama</label>
                <input type="text" id="nama" name="nama" maxlength="20" placeholder="Nama panggilan" required>
            </div>

            <div class="form-group">
                <label for="password"><i class="fa-solid fa-lock"></i> Password</label>
                <div class="pw-wrap">
                    <input type="password" id="password" name="password" minlength="8" placeholder="Minimal 8 karakter" required>
                    <button type="button" class="toggle" onclick="togglePw()" aria-label="Tampilkan password">
                        <i class="fa-solid fa-eye" id="ikonMata"></i>
                    </button>
                </div>
                <div class="meter"><span id="bar"></span></div>
                <small id="hint" class="hint">Gunakan huruf besar, angka, dan simbol agar lebih kuat.</small>
            </div>

            <button type="submit" class="btn">Submit</button>
        </form>

        <p class="foot">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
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
document.getElementById('password').addEventListener('input', function (e) {
    var v = e.target.value, s = 0;
    if (v.length >= 8) s++;
    if (/[A-Z]/.test(v)) s++;
    if (/[0-9]/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    var bar = document.getElementById('bar');
    bar.style.width = (s * 25) + '%';
    bar.style.background = ['#ef5350', '#ef5350', '#ffb300', '#66bb6a', '#2e7d32'][s];
    document.getElementById('hint').textContent =
        ['Terlalu pendek', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'][s];
});
</script>
</body>
</html>
