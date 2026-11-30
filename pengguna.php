<?php
$judul = 'Pengguna';
$butuh_admin = true;
require_once __DIR__ . '/includes/header.php';

$error = [];
$edit = null;
$data = ['username' => '', 'nama' => '', 'role' => 'user', 'password' => ''];

if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $edit = pengguna_by_id((int) $_GET['edit']);
    if ($edit) {
        $data = ['username' => $edit['username'], 'nama' => $edit['nama'], 'role' => $edit['role'], 'password' => ''];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        die('Token CSRF tidak valid.');
    }
    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'hapus') {
        $hasil = hapus_pengguna($id);
        if ($hasil === true) {
            set_flash('sukses', 'Pengguna berhasil dihapus.');
        } else {
            set_flash('error', $hasil);
        }
        redirect('pengguna.php');
    }

    $data = [
        'username' => trim($_POST['username'] ?? ''),
        'nama' => trim($_POST['nama'] ?? ''),
        'role' => $_POST['role'] ?? '',
        'password' => $_POST['password'] ?? '',
    ];
    $error = validasi_pengguna($data, $aksi === 'ubah' ? $id : 0);

    if (!$error) {
        if ($aksi === 'ubah') {
            ubah_pengguna($id, $data);
            // Jika mengubah akun sendiri, sinkronkan sesi
            if ($id === uid()) {
                $_SESSION['user_nama'] = trim($data['nama']);
                $_SESSION['user_role'] = $data['role'];
            }
            set_flash('sukses', 'Pengguna berhasil diubah.');
        } else {
            tambah_pengguna($data);
            set_flash('sukses', 'Pengguna berhasil ditambahkan.');
        }
        redirect('pengguna.php');
    }
    if ($aksi === 'ubah') {
        $edit = pengguna_by_id($id);
        $data['username'] = $edit['username'] ?? '';
    }
}

$daftar = semua_pengguna();
?>
<h1>Pengguna</h1>
<div class="kartu">
    <h2><?= $edit ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h2>
    <form method="post" class="form-inline" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
        <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
        <div>
            <label>Username</label>
            <input type="text" name="username" value="<?= e($data['username']) ?>" maxlength="30" <?= $edit ? 'readonly' : '' ?>>
            <?php if (isset($error['username'])): ?><small class="err"><?= e($error['username']) ?></small><?php endif; ?>
        </div>
        <div>
            <label>Nama lengkap</label>
            <input type="text" name="nama" value="<?= e($data['nama']) ?>" maxlength="80">
            <?php if (isset($error['nama'])): ?><small class="err"><?= e($error['nama']) ?></small><?php endif; ?>
        </div>
        <div>
            <label>Peran</label>
            <select name="role">
                <option value="user" <?= $data['role'] === 'user' ? 'selected' : '' ?>>User (pengguna biasa)</option>
                <option value="admin" <?= $data['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
            <?php if (isset($error['role'])): ?><small class="err"><?= e($error['role']) ?></small><?php endif; ?>
        </div>
        <div>
            <label>Password<?= $edit ? ' (kosongkan jika tidak diganti)' : '' ?></label>
            <input type="password" name="password" autocomplete="new-password">
            <?php if (isset($error['password'])): ?><small class="err"><?= e($error['password']) ?></small><?php endif; ?>
        </div>
        <div class="aksi-form">
            <button class="btn" type="submit"><?= $edit ? 'Simpan' : 'Tambah' ?></button>
            <?php if ($edit): ?><a class="btn abu" href="pengguna.php">Batal</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="kartu">
    <table>
        <thead><tr><th>#</th><th>Username</th><th>Nama</th><th>Peran</th><th class="kanan">Transaksi</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($daftar as $i => $p): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($p['username']) ?></td>
                <td><?= e($p['nama']) ?></td>
                <td><span class="badge <?= e($p['role']) ?>"><?= e(ucfirst($p['role'])) ?></span></td>
                <td class="kanan"><?= (int) $p['jml_transaksi'] ?></td>
                <td class="aksi">
                    <a class="btn kecil" href="pengguna.php?edit=<?= (int) $p['id'] ?>">Ubah</a>
                    <?php if ((int) $p['id'] !== uid()): ?>
                    <form method="post" onsubmit="return confirm('Hapus pengguna ini?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button class="btn kecil merah" type="submit">Hapus</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="muted">Pengguna biasa hanya melihat dan mengelola transaksinya sendiri. Pengguna yang sudah punya transaksi tidak bisa dihapus.</p>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
