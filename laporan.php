<?php
$judul = 'Laporan';
require_once __DIR__ . '/includes/header.php';

// Periode laporan per kategori (default: bulan ini)
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-t');
$d1 = DateTime::createFromFormat('Y-m-d', $dari);
$d2 = DateTime::createFromFormat('Y-m-d', $sampai);
$error = '';
if (!$d1 || !$d2 || $d1->format('Y-m-d') !== $dari || $d2->format('Y-m-d') !== $sampai) {
    $error = 'Format tanggal tidak valid.';
    $dari = date('Y-m-01');
    $sampai = date('Y-m-t');
} elseif ($dari > $sampai) {
    $error = 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.';
    $dari = date('Y-m-01');
    $sampai = date('Y-m-t');
}

$tahun = isset($_GET['tahun']) && ctype_digit($_GET['tahun']) ? (int) $_GET['tahun'] : (int) date('Y');

$total = total_per_jenis($dari, $sampai);
$selisih = $total['pemasukan'] - $total['pengeluaran'];
$per_kategori = rekap_per_kategori($dari, $sampai);
$bulanan = rekap_bulanan($tahun);
?>
<h1>Laporan Keuangan</h1>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<div class="kartu">
    <h2>Rekap per Kategori</h2>
    <form method="get" class="form-inline">
        <input type="hidden" name="tahun" value="<?= $tahun ?>">
        <div><label>Dari</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
        <div><label>Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
        <div class="aksi-form"><button class="btn" type="submit">Tampilkan</button></div>
    </form>

    <div class="grid-3">
        <div class="kartu"><span class="muted">Total pemasukan</span><strong class="angka plus"><?= rupiah($total['pemasukan']) ?></strong></div>
        <div class="kartu"><span class="muted">Total pengeluaran</span><strong class="angka minus"><?= rupiah($total['pengeluaran']) ?></strong></div>
        <div class="kartu"><span class="muted"><?= $selisih >= 0 ? 'Surplus' : 'Defisit' ?></span><strong class="angka <?= $selisih >= 0 ? 'plus' : 'minus' ?>"><?= rupiah(abs($selisih)) ?></strong></div>
    </div>

    <table>
        <thead><tr><th>Kategori</th><th>Jenis</th><th class="kanan">Jml Transaksi</th><th class="kanan">Total</th><th class="kanan">Porsi</th></tr></thead>
        <tbody>
        <?php foreach ($per_kategori as $r):
            $basis = $total[$r['jenis']];
            $persen = $basis > 0 ? ($r['total'] / $basis) * 100 : 0; ?>
            <tr>
                <td><?= e($r['nama']) ?></td>
                <td><span class="badge <?= e($r['jenis']) ?>"><?= e(ucfirst($r['jenis'])) ?></span></td>
                <td class="kanan"><?= (int) $r['jml'] ?></td>
                <td class="kanan"><?= rupiah($r['total']) ?></td>
                <td class="kanan"><?= number_format($persen, 1, ',', '.') ?>%</td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$per_kategori): ?><tr><td colspan="5" class="kosong">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
        </tbody>
    </table>
    <p class="muted">Porsi dihitung terhadap total pemasukan / pengeluaran pada periode yang dipilih.</p>
</div>

<div class="kartu">
    <h2>Rekap Bulanan Tahun <?= $tahun ?></h2>
    <form method="get" class="form-inline">
        <input type="hidden" name="dari" value="<?= e($dari) ?>">
        <input type="hidden" name="sampai" value="<?= e($sampai) ?>">
        <div><label>Tahun</label><input type="number" name="tahun" value="<?= $tahun ?>" min="2000" max="2100"></div>
        <div class="aksi-form"><button class="btn" type="submit">Tampilkan</button></div>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Bulan</th><th class="kanan">Pemasukan</th><th class="kanan">Pengeluaran</th><th class="kanan">Selisih</th></tr></thead>
            <tbody>
            <?php $sum_in = 0; $sum_out = 0;
            foreach ($bulanan as $b => $v):
                $sum_in += $v['pemasukan'];
                $sum_out += $v['pengeluaran'];
                $sel = $v['pemasukan'] - $v['pengeluaran']; ?>
                <tr>
                    <td><?= e(nama_bulan($b)) ?></td>
                    <td class="kanan"><?= rupiah($v['pemasukan']) ?></td>
                    <td class="kanan"><?= rupiah($v['pengeluaran']) ?></td>
                    <td class="kanan <?= $sel >= 0 ? 'plus' : 'minus' ?>"><?= ($sel < 0 ? '-' : '') . rupiah(abs($sel)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <?php $sel_tot = $sum_in - $sum_out; ?>
                <tr><td>Total</td><td class="kanan"><?= rupiah($sum_in) ?></td><td class="kanan"><?= rupiah($sum_out) ?></td>
                    <td class="kanan <?= $sel_tot >= 0 ? 'plus' : 'minus' ?>"><?= ($sel_tot < 0 ? '-' : '') . rupiah(abs($sel_tot)) ?></td></tr>
            </tfoot>
        </table>
        </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
