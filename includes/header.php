<?php
require_once __DIR__ . '/functions.php';
if (!empty($butuh_admin)) {
    wajib_admin();
} else {
    wajib_login();
}
$halaman = basename($_SERVER['PHP_SELF']);
$flash = ambil_flash();
function menu_aktif($file, $halaman)
{
    return in_array($halaman, (array) $file, true) ? 'aktif' : '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? 'Keuangan') ?> - Fixours Tracker</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav class="navbar">
    <span class="brand">Fixours Tracker</span>
    <a class="<?= menu_aktif('index.php', $halaman) ?>" href="index.php">Dashboard</a>
    <a class="<?= menu_aktif(['transaksi.php', 'transaksi_form.php'], $halaman) ?>" href="transaksi.php">Transaksi</a>
    <?php if (adalah_admin()): ?>
        <a class="<?= menu_aktif('kategori.php', $halaman) ?>" href="kategori.php">Kategori</a>
    <?php endif; ?>
    <a class="<?= menu_aktif('laporan.php', $halaman) ?>" href="laporan.php">Laporan</a>
    <?php if (adalah_admin()): ?>
        <a class="<?= menu_aktif('pengguna.php', $halaman) ?>" href="pengguna.php">Pengguna</a>
    <?php endif; ?>
    <span class="spacer"></span>
    <a class="<?= menu_aktif('ganti_password.php', $halaman) ?>" href="ganti_password.php"><?= e($_SESSION['user_nama']) ?> (<?= e($_SESSION['user_role']) ?>)</a>
    <a href="logout.php">Keluar</a>
</nav>
<main class="container">
<?php if ($flash): ?>
    <div class="alert <?= e($flash['tipe']) ?>"><?= e($flash['pesan']) ?></div>
<?php endif; ?>
