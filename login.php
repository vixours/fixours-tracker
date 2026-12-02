<?php
require_once __DIR__ . '/includes/functions.php';

if (sudah_login()) {
    redirect('index.php');
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!csrf_valid()) {
        $error = 'Sesi tidak valid, muat ulang halaman.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (proses_login($username, $password)) {
        redirect('index.php');
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Catatan Keuangan Pribadi</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="halaman-login">
<div class="kartu login-box">
    <h1>Catatan Keuangan</h1>
    <p class="muted">Silakan masuk dengan akun Anda</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <label>Username</label>
        <input type="text" name="username" value="<?= e($username) ?>" required>
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit" class="btn">Masuk</button>
    </form>
    <p class="muted tengah">Belum punya akun? <a href="daftar.php">Daftar</a></p>
</div>
</body>
</html>
