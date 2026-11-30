<?php
$judul = 'Kategori';
$butuh_admin = true;
require_once __DIR__ . '/includes/header.php';

$error = [];
$edit = null;
$nama = '';
$jenis = 'pengeluaran';

if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $edit = kategori_by_id((int) $_GET['edit']);
    if ($edit) {
        $nama = $edit['nama'];
        $jenis = $edit['jenis'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        die('Token CSRF tidak valid.');
    }
    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'hapus') {
        $hasil = hapus_kategori($id);
        if ($hasil === true) {
            set_flash('sukses', 'Kategori berhasil dihapus.');
        } else {
            set_flash('error', $hasil);
        }
        redirect('kategori.php');
    }

    $nama = trim($_POST['nama'] ?? '');
    $jenis = $_POST['jenis'] ?? '';
    $error = validasi_kategori($nama, $jenis, $aksi === 'ubah' ? $id : 0);

    if (!$error) {
        if ($aksi === 'ubah') {
            ubah_kategori($id, $nama, $jenis);
            set_flash('sukses', 'Kategori berhasil diubah.');
        } else {
            tambah_kategori($nama, $jenis);
            set_flash('sukses', 'Kategori berhasil ditambahkan.');
        }
        redirect('kategori.php');
    }
    if ($aksi === 'ubah') {
        $edit = ['id' => $id];
    }
}

$daftar = kategori_dengan_jumlah();
?>
<h1>Kategori Transaksi</h1>
<div class="kartu">
    <h2><?= $edit ? 'Ubah Kategori' : 'Tambah Kategori' ?></h2>
    <form method="post" class="form-inline">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
        <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
        <div>
            <label>Nama kategori</label>
            <input type="text" name="nama" value="<?= e($nama) ?>" maxlength="50">
            <?php if (isset($error['nama'])): ?><small class="err"><?= e($error['nama']) ?></small><?php endif; ?>
        </div>
        <div>
            <label>Jenis</label>
            <select name="jenis">
                <option value="pemasukan" <?= $jenis === 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
                <option value="pengeluaran" <?= $jenis === 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
            </select>
            <?php if (isset($error['jenis'])): ?><small class="err"><?= e($error['jenis']) ?></small><?php endif; ?>
        </div>
        <div class="aksi-form">
            <button class="btn" type="submit"><?= $edit ? 'Simpan' : 'Tambah' ?></button>
            <?php if ($edit): ?><a class="btn abu" href="kategori.php">Batal</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="kartu">
    <table>
        <thead><tr><th>#</th><th>Nama</th><th>Jenis</th><th class="kanan">Jumlah Transaksi</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($daftar as $i => $k): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($k['nama']) ?></td>
                <td><span class="badge <?= e($k['jenis']) ?>"><?= e(ucfirst($k['jenis'])) ?></span></td>
                <td class="kanan"><?= (int) $k['jml_transaksi'] ?></td>
                <td class="aksi">
                    <a class="btn kecil" href="kategori.php?edit=<?= (int) $k['id'] ?>">Ubah</a>
                    <form method="post" onsubmit="return confirm('Hapus kategori ini?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                        <button class="btn kecil merah" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$daftar): ?><tr><td colspan="5" class="kosong">Belum ada kategori.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
