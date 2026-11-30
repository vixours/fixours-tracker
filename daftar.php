<?php
require_once __DIR__ . '/includes/functions.php';

if (sudah_login()) {
    redirect('index.php');
}

$error = [];
$data = ['username' => '', 'nama' => '', 'password' => '', 'konfirmasi' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'username' => trim($_POST['username'] ?? ''),
        'nama' => trim($_POST['nama'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'konfirmasi' => $_POST['konfirmasi'] ?? '',
    ];
    if (!csrf_valid()) {
        $error['umum'] = 'Sesi tidak valid, muat ulang halaman.';
    } else {
        // Pendaftaran mandiri selalu berperan "user" (tidak bisa memilih admin)
        $error = validasi_pengguna($data + ['role' => 'user'], 0);
        if (!isset($error['password']) && $data['password'] !== $data['konfirmasi']) {
            $error['konfirmasi'] = 'Konfirmasi password tidak sama.';
        }
        if (!$error) {
            if (tambah_pengguna($data + ['role' => 'user'])) {
                proses_login($data['username'], $data['password']);
                set_flash('sukses', 'Pendaftaran berhasil. Selamat datang, ' . $data['nama'] . '!');
                redirect('index.php');
            }
            $error['umum'] = 'Pendaftaran gagal, coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - Catatan Keuangan</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="halaman-login">
<div class="kartu login-box">
    <h1>Daftar Akun</h1>
    <p class="muted">Buat akun untuk mencatat keuangan Anda sendiri</p>
    <?php if (isset($error['umum'])): ?><div class="alert error"><?= e($error['umum']) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <label>Nama lengkap</label>
        <input type="text" name="nama" value="<?= e($data['nama']) ?>" maxlength="80" required>
        <?php if (isset($error['nama'])): ?><small class="err"><?= e($error['nama']) ?></small><?php endif; ?>

        <label>Username</label>
        <input type="text" name="username" value="<?= e($data['username']) ?>" maxlength="30" required>
        <?php if (isset($error['username'])): ?><small class="err"><?= e($error['username']) ?></small><?php endif; ?>

        <label>Password</label>
        <input type="password" name="password" autocomplete="new-password" required>
        <?php if (isset($error['password'])): ?><small class="err"><?= e($error['password']) ?></small><?php endif; ?>

        <label>Ulangi password</label>
        <input type="password" name="konfirmasi" autocomplete="new-password" required>
        <?php if (isset($error['konfirmasi'])): ?><small class="err"><?= e($error['konfirmasi']) ?></small><?php endif; ?>

        <button type="submit" class="btn">Daftar</button>
    </form>
    <p class="muted tengah">Sudah punya akun? <a href="login.php">Masuk</a></p>
</div>
</body>
</html>
