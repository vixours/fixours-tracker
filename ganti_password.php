<?php
$judul = 'Ganti Password';
require_once __DIR__ . '/includes/header.php';

$error = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        die('Token CSRF tidak valid.');
    }
    $lama = $_POST['lama'] ?? '';
    $baru = $_POST['baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';
    $error = validasi_ganti_password($lama, $baru, $konfirmasi);
    if (!$error) {
        ganti_password($baru);
        session_regenerate_id(true);
        set_flash('sukses', 'Password berhasil diganti.');
        redirect('ganti_password.php');
    }
}
?>
<h1>Ganti Password</h1>
<div class="kartu form-lebar">
    <p class="muted">Akun: <strong><?= e($_SESSION['user_nama']) ?></strong> (<?= e($_SESSION['user_role']) ?>)</p>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <label>Password lama</label>
        <input type="password" name="lama" autocomplete="current-password" required>
        <?php if (isset($error['lama'])): ?><small class="err"><?= e($error['lama']) ?></small><?php endif; ?>

        <label>Password baru</label>
        <input type="password" name="baru" autocomplete="new-password" required>
        <?php if (isset($error['baru'])): ?><small class="err"><?= e($error['baru']) ?></small><?php endif; ?>

        <label>Ulangi password baru</label>
        <input type="password" name="konfirmasi" autocomplete="new-password" required>
        <?php if (isset($error['konfirmasi'])): ?><small class="err"><?= e($error['konfirmasi']) ?></small><?php endif; ?>

        <div class="aksi-form">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn abu" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
