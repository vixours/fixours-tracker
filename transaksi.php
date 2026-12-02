<?php
// Proses hapus SEBELUM ada output HTML, supaya redirect() tidak bergantung pada output buffering
require_once __DIR__ . '/includes/functions.php';
wajib_login();

$judul = 'Transaksi';

// Hapus transaksi (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    if (!csrf_valid()) {
        die('Token CSRF tidak valid.');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $tolak = cek_saldo_hapus($id);
    if ($tolak) {
        set_flash('error', $tolak);
    } else {
        hapus_transaksi($id);
        set_flash('sukses', 'Transaksi berhasil dihapus.');
    }
    redirect('transaksi.php');
}

// Filter & pencarian (GET)
$filter = [
    'q' => trim($_GET['q'] ?? ''),
    'jenis' => $_GET['jenis'] ?? '',
    'kategori_id' => $_GET['kategori_id'] ?? '',
    'dari' => $_GET['dari'] ?? '',
    'sampai' => $_GET['sampai'] ?? '',
];
$daftar = cari_transaksi($filter);
$kategori = semua_kategori();

$total_in = 0;
$total_out = 0;
foreach ($daftar as $t) {
    if ($t['jenis'] === 'pemasukan') {
        $total_in += $t['jumlah'];
    } else {
        $total_out += $t['jumlah'];
    }
}

// Baru setelah semua proses selesai, tampilkan HTML
require_once __DIR__ . '/includes/header.php';
?>
<div class="baris-judul">
    <h1>Transaksi</h1>
    <a class="btn" href="transaksi_form.php">+ Tambah Transaksi</a>
</div>

<div class="kartu">
    <form method="get" class="form-inline">
        <div><label>Cari</label><input type="text" name="q" value="<?= e($filter['q']) ?>" placeholder="Keterangan / kategori"></div>
        <div><label>Jenis</label>
            <select name="jenis">
                <option value="">Semua</option>
                <option value="pemasukan" <?= $filter['jenis'] === 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
                <option value="pengeluaran" <?= $filter['jenis'] === 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
            </select></div>
        <div><label>Kategori</label>
            <select name="kategori_id">
                <option value="">Semua</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= (string) $filter['kategori_id'] === (string) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?> (<?= e($k['jenis']) ?>)</option>
                <?php endforeach; ?>
            </select></div>
        <div><label>Dari</label><input type="date" name="dari" value="<?= e($filter['dari']) ?>"></div>
        <div><label>Sampai</label><input type="date" name="sampai" value="<?= e($filter['sampai']) ?>"></div>
        <div class="aksi-form">
            <button class="btn" type="submit">Terapkan</button>
            <a class="btn abu" href="transaksi.php">Reset</a>
        </div>
    </form>
</div>

<div class="kartu">
    <table>
        <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="kanan">Jumlah</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($daftar as $t): ?>
            <tr>
                <td><?= e(date('d/m/Y', strtotime($t['tanggal']))) ?></td>
                <td><span class="badge <?= e($t['jenis']) ?>"><?= e($t['kategori']) ?></span></td>
                <td><?= e($t['keterangan']) ?></td>
                <td class="kanan <?= $t['jenis'] === 'pemasukan' ? 'plus' : 'minus' ?>">
                    <?= $t['jenis'] === 'pemasukan' ? '+' : '-' ?> <?= rupiah($t['jumlah']) ?>
                </td>
                <td class="aksi">
                    <a class="btn kecil" href="transaksi_form.php?id=<?= (int) $t['id'] ?>">Ubah</a>
                    <form method="post" onsubmit="return confirm('Hapus transaksi ini?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                        <button class="btn kecil merah" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$daftar): ?><tr><td colspan="5" class="kosong">Tidak ada transaksi yang cocok.</td></tr><?php endif; ?>
        </tbody>
        <?php if ($daftar): ?>
        <tfoot>
            <tr><td colspan="3">Total pemasukan (hasil filter)</td><td class="kanan plus"><?= rupiah($total_in) ?></td><td></td></tr>
            <tr><td colspan="3">Total pengeluaran (hasil filter)</td><td class="kanan minus"><?= rupiah($total_out) ?></td><td></td></tr>
        </tfoot>
        <?php endif; ?>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
