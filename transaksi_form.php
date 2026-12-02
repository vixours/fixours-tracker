<?php
// Proses form SEBELUM ada output HTML, supaya redirect() tidak bergantung pada output buffering
require_once __DIR__ . '/includes/functions.php';
wajib_login();

$judul = 'Form Transaksi';

$id = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int) $_GET['id'] : 0;
$data = ['kategori_id' => '', 'tanggal' => date('Y-m-d'), 'jumlah' => '', 'keterangan' => ''];
$error = [];

if ($id) {
    $lama = transaksi_by_id($id);
    if (!$lama) {
        set_flash('error', 'Transaksi tidak ditemukan.');
        redirect('transaksi.php');
    }
    $data = array_intersect_key($lama, $data);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        die('Token CSRF tidak valid.');
    }
    $data = [
        'kategori_id' => $_POST['kategori_id'] ?? '',
        'tanggal' => $_POST['tanggal'] ?? '',
        'jumlah' => trim($_POST['jumlah'] ?? ''),
        'keterangan' => trim($_POST['keterangan'] ?? ''),
    ];
    $error = validasi_transaksi($data);

    // Proses bisnis: saldo tidak boleh negatif
    if (!$error) {
        $tolak = cek_saldo_transaksi($data['kategori_id'], $data['jumlah'], $id);
        if ($tolak) {
            $error['jumlah'] = $tolak;
        }
    }

    if (!$error) {
        if ($id) {
            ubah_transaksi($id, $data);
            set_flash('sukses', 'Transaksi berhasil diubah.');
        } else {
            tambah_transaksi($data);
            set_flash('sukses', 'Transaksi berhasil ditambahkan.');
        }
        redirect('transaksi.php');
    }
}

$kategori = semua_kategori();

// Baru setelah semua proses selesai, tampilkan HTML
require_once __DIR__ . '/includes/header.php';
?>
<h1><?= $id ? 'Ubah' : 'Tambah' ?> Transaksi</h1>
<div class="kartu form-lebar">
    <p class="muted">Saldo saat ini: <strong><?= rupiah(hitung_saldo()) ?></strong>. Pengeluaran tidak boleh melebihi saldo.</p>
    <form method="post">
        <?= csrf_field() ?>
        <label>Tanggal</label>
        <input type="date" name="tanggal" value="<?= e($data['tanggal']) ?>" max="<?= date('Y-m-d') ?>">
        <?php if (isset($error['tanggal'])): ?><small class="err"><?= e($error['tanggal']) ?></small><?php endif; ?>

        <label>Kategori</label>
        <select name="kategori_id">
            <option value="">-- Pilih kategori --</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= (string) $data['kategori_id'] === (string) $k['id'] ? 'selected' : '' ?>>
                    <?= e($k['nama']) ?> (<?= e($k['jenis']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($error['kategori_id'])): ?><small class="err"><?= e($error['kategori_id']) ?></small><?php endif; ?>

        <label>Jumlah (Rp)</label>
        <input type="text" inputmode="decimal" name="jumlah" value="<?= e($data['jumlah']) ?>">
        <?php if (isset($error['jumlah'])): ?><small class="err"><?= e($error['jumlah']) ?></small><?php endif; ?>

        <label>Keterangan</label>
        <input type="text" name="keterangan" value="<?= e($data['keterangan']) ?>" maxlength="150">
        <?php if (isset($error['keterangan'])): ?><small class="err"><?= e($error['keterangan']) ?></small><?php endif; ?>

        <div class="aksi-form">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn abu" href="transaksi.php">Batal</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
