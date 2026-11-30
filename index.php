<?php
$judul = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$awal = date('Y-m-01');
$akhir = date('Y-m-t');
$bulan_ini = total_per_jenis($awal, $akhir);
$saldo = hitung_saldo();
$terakhir = array_slice(cari_transaksi([]), 0, 5);
?>
<h1>Dashboard</h1>
<div class="grid-3">
    <div class="kartu"><span class="muted">Saldo saat ini</span><strong class="angka <?= $saldo < 0 ? 'minus' : '' ?>"><?= rupiah($saldo) ?></strong></div>
    <div class="kartu"><span class="muted">Pemasukan bulan ini</span><strong class="angka plus"><?= rupiah($bulan_ini['pemasukan']) ?></strong></div>
    <div class="kartu"><span class="muted">Pengeluaran bulan ini</span><strong class="angka minus"><?= rupiah($bulan_ini['pengeluaran']) ?></strong></div>
</div>

<div class="kartu">
    <div class="baris-judul">
        <h2>5 Transaksi Terakhir</h2>
        <a class="btn" href="transaksi_form.php">+ Tambah Transaksi</a>
    </div>
    <table>
        <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="kanan">Jumlah</th></tr></thead>
        <tbody>
        <?php foreach ($terakhir as $t): ?>
            <tr>
                <td><?= e(date('d/m/Y', strtotime($t['tanggal']))) ?></td>
                <td><span class="badge <?= e($t['jenis']) ?>"><?= e($t['kategori']) ?></span></td>
                <td><?= e($t['keterangan']) ?></td>
                <td class="kanan <?= $t['jenis'] === 'pemasukan' ? 'plus' : 'minus' ?>">
                    <?= $t['jenis'] === 'pemasukan' ? '+' : '-' ?> <?= rupiah($t['jumlah']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$terakhir): ?><tr><td colspan="4" class="kosong">Belum ada transaksi.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
