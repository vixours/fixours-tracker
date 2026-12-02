<?php
// Samakan zona waktu dengan WIB (server hosting biasanya memakai UTC)
date_default_timezone_set('Asia/Jakarta');

// Tampung output di buffer sendiri (selalu, walau hosting sudah punya buffer)
// supaya header()/redirect tetap bisa dipakai setelah HTML tercetak.
ob_start();

require_once __DIR__ . '/../config/koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ===================== HELPER UMUM ===================== */

function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Pengganti mb_strlen: tetap jalan walau ekstensi mbstring tidak aktif di hosting
function panjang_teks($teks)
{
    $teks = (string) $teks;
    if (function_exists('mb_strlen')) {
        return mb_strlen($teks, 'UTF-8');
    }
    return (int) preg_match_all('/./us', $teks);
}

function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function redirect($url)
{
    if (!headers_sent()) {
        // Buang output yang sudah tertampung agar tidak ikut terkirim
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Location: ' . $url);
        exit;
    }
    // Cadangan: header sudah terlanjur terkirim, pakai redirect via HTML/JS
    $u = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    echo '<meta http-equiv="refresh" content="0;url=' . $u . '">'
       . '<script>location.replace(' . json_encode($url) . ');</script>'
       . '<p>Mengalihkan... <a href="' . $u . '">klik di sini</a> jika tidak otomatis.</p>';
    exit;
}

function set_flash($tipe, $pesan)
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambil_flash()
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid()
{
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']);
}

/* ===================== AKSES DATABASE (MySQLi + PREPARED STATEMENT) ===================== */

function eksekusi($sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare(koneksi(), $sql);
    if (!$stmt) {
        // Detail error hanya masuk log server, tidak ditampilkan ke pengunjung
        error_log('Query error: ' . mysqli_error(koneksi()));
        http_response_code(500);
        die('Terjadi kesalahan pada database.');
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

function ambil_semua($sql, $types = '', $params = [])
{
    $stmt = eksekusi($sql, $types, $params);
    $hasil = mysqli_stmt_get_result($stmt);
    $baris = $hasil ? mysqli_fetch_all($hasil, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $baris;
}

function ambil_satu($sql, $types = '', $params = [])
{
    $baris = ambil_semua($sql, $types, $params);
    return $baris[0] ?? null;
}

function jalankan($sql, $types = '', $params = [])
{
    $stmt = eksekusi($sql, $types, $params);
    $berhasil = mysqli_stmt_errno($stmt) === 0;
    mysqli_stmt_close($stmt);
    return $berhasil;
}

/* ===================== AUTENTIKASI ===================== */

function sudah_login()
{
    return isset($_SESSION['user_id']);
}

function uid()
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function adalah_admin()
{
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

function wajib_login()
{
    if (!sudah_login()) {
        redirect('login.php');
    }
}

function wajib_admin()
{
    wajib_login();
    if (!adalah_admin()) {
        set_flash('error', 'Halaman ini hanya untuk admin.');
        redirect('index.php');
    }
}

function proses_login($username, $password)
{
    $u = ambil_satu('SELECT id, nama, password, role FROM pengguna WHERE username = ?', 's', [$username]);
    if ($u && password_verify($password, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $u['id'];
        $_SESSION['user_nama'] = $u['nama'];
        $_SESSION['user_role'] = $u['role'];
        return true;
    }
    return false;
}

function proses_logout()
{
    $_SESSION = [];
    session_destroy();
}

/* ===================== PENGGUNA ===================== */

function semua_pengguna()
{
    return ambil_semua(
        'SELECT p.id, p.username, p.nama, p.role, p.created_at, COUNT(t.id) AS jml_transaksi
         FROM pengguna p LEFT JOIN transaksi t ON t.user_id = p.id
         GROUP BY p.id ORDER BY p.role, p.nama'
    );
}

function pengguna_by_id($id)
{
    return ambil_satu('SELECT id, username, nama, role FROM pengguna WHERE id = ?', 'i', [$id]);
}

function jumlah_admin()
{
    return (int) ambil_satu("SELECT COUNT(*) AS n FROM pengguna WHERE role = 'admin'")['n'];
}

/**
 * Validasi tambah/ubah pengguna. $id = 0 untuk pengguna baru.
 * Saat ubah, password boleh kosong (artinya tidak diganti).
 */
function validasi_pengguna($data, $id = 0)
{
    $error = [];
    $username = $data['username'] ?? '';
    $nama = trim($data['nama'] ?? '');
    $password = $data['password'] ?? '';

    if (!$id) {
        if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
            $error['username'] = 'Username 3-30 karakter: huruf, angka, titik, atau garis bawah.';
        } elseif (ambil_satu('SELECT id FROM pengguna WHERE username = ?', 's', [$username])) {
            $error['username'] = 'Username sudah dipakai.';
        }
    }
    if ($nama === '' || panjang_teks($nama) > 80) {
        $error['nama'] = 'Nama wajib diisi (maksimal 80 karakter).';
    }
    if (!in_array($data['role'] ?? '', ['admin', 'user'], true)) {
        $error['role'] = 'Peran tidak valid.';
    }
    if (!$id || $password !== '') {
        if (strlen($password) < 6) {
            $error['password'] = 'Password minimal 6 karakter.';
        } elseif (strlen($password) > 72) {
            $error['password'] = 'Password maksimal 72 karakter.';
        }
    }
    // Admin terakhir tidak boleh diturunkan menjadi user
    if ($id && !isset($error['role']) && $data['role'] !== 'admin') {
        $lama = pengguna_by_id($id);
        if ($lama && $lama['role'] === 'admin' && jumlah_admin() <= 1) {
            $error['role'] = 'Minimal harus ada satu admin.';
        }
    }
    return $error;
}

// Mengembalikan array error (kosong jika valid)
function validasi_ganti_password($lama, $baru, $konfirmasi)
{
    $error = [];
    $u = ambil_satu('SELECT password FROM pengguna WHERE id = ?', 'i', [uid()]);
    if (!$u || !password_verify($lama, $u['password'])) {
        $error['lama'] = 'Password lama salah.';
    }
    if (strlen($baru) < 6) {
        $error['baru'] = 'Password baru minimal 6 karakter.';
    } elseif (strlen($baru) > 72) {
        $error['baru'] = 'Password baru maksimal 72 karakter.';
    } elseif ($baru === $lama) {
        $error['baru'] = 'Password baru harus berbeda dari password lama.';
    }
    if ($baru !== $konfirmasi) {
        $error['konfirmasi'] = 'Konfirmasi password tidak sama.';
    }
    return $error;
}

function ganti_password($baru)
{
    return jalankan('UPDATE pengguna SET password = ? WHERE id = ?', 'si', [password_hash($baru, PASSWORD_DEFAULT), uid()]);
}

function tambah_pengguna($data)
{
    return jalankan(
        'INSERT INTO pengguna (username, password, nama, role) VALUES (?, ?, ?, ?)',
        'ssss',
        [$data['username'], password_hash($data['password'], PASSWORD_DEFAULT), trim($data['nama']), $data['role']]
    );
}

function ubah_pengguna($id, $data)
{
    if (($data['password'] ?? '') !== '') {
        return jalankan(
            'UPDATE pengguna SET nama = ?, role = ?, password = ? WHERE id = ?',
            'sssi',
            [trim($data['nama']), $data['role'], password_hash($data['password'], PASSWORD_DEFAULT), $id]
        );
    }
    return jalankan('UPDATE pengguna SET nama = ?, role = ? WHERE id = ?', 'ssi', [trim($data['nama']), $data['role'], $id]);
}

// Mengembalikan true atau pesan error
function hapus_pengguna($id)
{
    $p = pengguna_by_id($id);
    if (!$p) {
        return 'Pengguna tidak ditemukan.';
    }
    if ($id === uid()) {
        return 'Anda tidak bisa menghapus akun yang sedang dipakai.';
    }
    if ($p['role'] === 'admin' && jumlah_admin() <= 1) {
        return 'Admin terakhir tidak bisa dihapus.';
    }
    $pakai = ambil_satu('SELECT COUNT(*) AS n FROM transaksi WHERE user_id = ?', 'i', [$id]);
    if ($pakai['n'] > 0) {
        return 'Pengguna tidak bisa dihapus karena masih memiliki ' . $pakai['n'] . ' transaksi.';
    }
    return jalankan('DELETE FROM pengguna WHERE id = ?', 'i', [$id]) ? true : 'Gagal menghapus pengguna.';
}

/* ===================== KATEGORI ===================== */

function semua_kategori($jenis = '')
{
    if ($jenis !== '') {
        return ambil_semua('SELECT * FROM kategori WHERE jenis = ? ORDER BY jenis, nama', 's', [$jenis]);
    }
    return ambil_semua('SELECT * FROM kategori ORDER BY jenis, nama');
}

function kategori_dengan_jumlah()
{
    return ambil_semua(
        'SELECT k.*, COUNT(t.id) AS jml_transaksi
         FROM kategori k LEFT JOIN transaksi t ON t.kategori_id = k.id
         GROUP BY k.id ORDER BY k.jenis, k.nama'
    );
}

function kategori_by_id($id)
{
    return ambil_satu('SELECT * FROM kategori WHERE id = ?', 'i', [$id]);
}

function validasi_kategori($nama, $jenis, $id = 0)
{
    $error = [];
    $nama = trim($nama);
    if ($nama === '') {
        $error['nama'] = 'Nama kategori wajib diisi.';
    } elseif (panjang_teks($nama) < 3 || panjang_teks($nama) > 50) {
        $error['nama'] = 'Nama kategori 3-50 karakter.';
    }
    if (!in_array($jenis, ['pemasukan', 'pengeluaran'], true)) {
        $error['jenis'] = 'Jenis kategori tidak valid.';
    }

    // ===== TAMBAHKAN DI SINI =====
    if (!$error && $id) {
        $lama = kategori_by_id($id);
        $pakai = ambil_satu('SELECT COUNT(*) AS n FROM transaksi WHERE kategori_id = ?', 'i', [$id]);
        if ($lama && $lama['jenis'] !== $jenis && $pakai['n'] > 0) {
            $error['jenis'] = 'Jenis tidak bisa diubah karena kategori sudah dipakai transaksi.';
        }
    }
    // ==============================

    if (!$error) {
        $ada = ambil_satu('SELECT id FROM kategori WHERE nama = ? AND jenis = ? AND id <> ?', 'ssi', [$nama, $jenis, $id]);
        if ($ada) {
            $error['nama'] = 'Kategori dengan nama dan jenis yang sama sudah ada.';
        }
    }
    return $error;
}

function tambah_kategori($nama, $jenis)
{
    return jalankan('INSERT INTO kategori (nama, jenis) VALUES (?, ?)', 'ss', [trim($nama), $jenis]);
}

function ubah_kategori($id, $nama, $jenis)
{
    return jalankan('UPDATE kategori SET nama = ?, jenis = ? WHERE id = ?', 'ssi', [trim($nama), $jenis, $id]);
}

function hapus_kategori($id)
{
    $pakai = ambil_satu('SELECT COUNT(*) AS n FROM transaksi WHERE kategori_id = ?', 'i', [$id]);
    if ($pakai['n'] > 0) {
        return 'Kategori tidak bisa dihapus karena sudah dipakai ' . $pakai['n'] . ' transaksi.';
    }
    return jalankan('DELETE FROM kategori WHERE id = ?', 'i', [$id]) ? true : 'Gagal menghapus kategori.';
}

/* ===================== TRANSAKSI ===================== */

function transaksi_by_id($id)
{
    return ambil_satu(
        'SELECT t.*, k.jenis FROM transaksi t JOIN kategori k ON k.id = t.kategori_id
         WHERE t.id = ? AND t.user_id = ?',
        'ii',
        [$id, uid()]
    );
}

function validasi_transaksi($data)
{
    $error = [];
    $tgl = $data['tanggal'] ?? '';
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    if (!$d || $d->format('Y-m-d') !== $tgl) {
        $error['tanggal'] = 'Tanggal tidak valid.';
    } elseif ($tgl > date('Y-m-d')) {
        $error['tanggal'] = 'Tanggal tidak boleh melebihi hari ini.';
    }
    if (!ctype_digit((string) ($data['kategori_id'] ?? '')) || !kategori_by_id((int) $data['kategori_id'])) {
        $error['kategori_id'] = 'Pilih kategori yang valid.';
    }
    $jumlah = $data['jumlah'] ?? '';
    if (!is_numeric($jumlah) || (float) $jumlah <= 0) {
        $error['jumlah'] = 'Jumlah harus berupa angka lebih dari 0.';
    } elseif ((float) $jumlah > 999999999999) {
        $error['jumlah'] = 'Jumlah terlalu besar.';
    }
    $ket = trim($data['keterangan'] ?? '');
    if ($ket === '') {
        $error['keterangan'] = 'Keterangan wajib diisi.';
    } elseif (panjang_teks($ket) > 150) {
        $error['keterangan'] = 'Keterangan maksimal 150 karakter.';
    }
    return $error;
}

function tambah_transaksi($data)
{
    return jalankan(
        'INSERT INTO transaksi (user_id, kategori_id, tanggal, jumlah, keterangan) VALUES (?, ?, ?, ?, ?)',
        'iisds',
        [uid(), (int) $data['kategori_id'], $data['tanggal'], (float) $data['jumlah'], trim($data['keterangan'])]
    );
}

function ubah_transaksi($id, $data)
{
    return jalankan(
        'UPDATE transaksi SET kategori_id = ?, tanggal = ?, jumlah = ?, keterangan = ? WHERE id = ? AND user_id = ?',
        'isdsii',
        [(int) $data['kategori_id'], $data['tanggal'], (float) $data['jumlah'], trim($data['keterangan']), $id, uid()]
    );
}

function hapus_transaksi($id)
{
    return jalankan('DELETE FROM transaksi WHERE id = ? AND user_id = ?', 'ii', [$id, uid()]);
}

/**
 * Pencarian + filter transaksi.
 * $f: q, jenis, kategori_id, dari, sampai
 */
function cari_transaksi($f)
{
    $where = ['t.user_id = ?'];
    $types = 'i';
    $params = [uid()];

    if (($f['q'] ?? '') !== '') {
        $where[] = '(t.keterangan LIKE ? OR k.nama LIKE ?)';
        $like = '%' . $f['q'] . '%';
        $types .= 'ss';
        array_push($params, $like, $like);
    }
    if (in_array($f['jenis'] ?? '', ['pemasukan', 'pengeluaran'], true)) {
        $where[] = 'k.jenis = ?';
        $types .= 's';
        $params[] = $f['jenis'];
    }
    if (ctype_digit((string) ($f['kategori_id'] ?? ''))) {
        $where[] = 't.kategori_id = ?';
        $types .= 'i';
        $params[] = (int) $f['kategori_id'];
    }
    if (($f['dari'] ?? '') !== '') {
        $where[] = 't.tanggal >= ?';
        $types .= 's';
        $params[] = $f['dari'];
    }
    if (($f['sampai'] ?? '') !== '') {
        $where[] = 't.tanggal <= ?';
        $types .= 's';
        $params[] = $f['sampai'];
    }

    $sql = 'SELECT t.*, k.nama AS kategori, k.jenis
            FROM transaksi t JOIN kategori k ON k.id = t.kategori_id';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY t.tanggal DESC, t.id DESC';
    return ambil_semua($sql, $types, $params);
}

/* ===================== PROSES BISNIS: PERHITUNGAN SALDO ===================== */

// Saldo = total pemasukan - total pengeluaran (opsional: abaikan 1 transaksi)
function hitung_saldo($abaikan_id = 0)
{
    $r = ambil_satu(
        "SELECT COALESCE(SUM(CASE WHEN k.jenis = 'pemasukan' THEN t.jumlah ELSE -t.jumlah END), 0) AS saldo
         FROM transaksi t JOIN kategori k ON k.id = t.kategori_id
         WHERE t.id <> ? AND t.user_id = ?",
        'ii',
        [$abaikan_id, uid()]
    );
    return (float) $r['saldo'];
}

/**
 * Aturan bisnis: saldo tidak boleh negatif.
 * Dipakai saat tambah & ubah transaksi. Mengembalikan pesan error atau null.
 */
function cek_saldo_transaksi($kategori_id, $jumlah, $abaikan_id = 0)
{
    $kat = kategori_by_id((int) $kategori_id);
    $efek = $kat['jenis'] === 'pemasukan' ? (float) $jumlah : -(float) $jumlah;
    $saldo_akhir = hitung_saldo($abaikan_id) + $efek;
    if ($saldo_akhir < 0) {
        return 'Saldo tidak mencukupi. Saldo setelah transaksi ini menjadi ' . rupiah($saldo_akhir) . '.';
    }
    return null;
}

// Aturan bisnis: menghapus pemasukan tidak boleh membuat saldo negatif.
function cek_saldo_hapus($id)
{
    $t = transaksi_by_id($id);
    if ($t && $t['jenis'] === 'pemasukan' && hitung_saldo() - (float) $t['jumlah'] < 0) {
        return 'Transaksi pemasukan tidak bisa dihapus karena saldo akan menjadi negatif.';
    }
    return null;
}

/* ===================== LAPORAN / REKAPITULASI ===================== */

function total_per_jenis($dari = '', $sampai = '')
{
    $hasil = ['pemasukan' => 0.0, 'pengeluaran' => 0.0];
    $rows = ambil_semua(
        'SELECT k.jenis, SUM(t.jumlah) AS total
         FROM transaksi t JOIN kategori k ON k.id = t.kategori_id
         WHERE t.user_id = ? AND (? = "" OR t.tanggal >= ?) AND (? = "" OR t.tanggal <= ?)
         GROUP BY k.jenis',
        'issss',
        [uid(), $dari, $dari, $sampai, $sampai]
    );
    foreach ($rows as $r) {
        $hasil[$r['jenis']] = (float) $r['total'];
    }
    return $hasil;
}

function rekap_per_kategori($dari, $sampai)
{
    return ambil_semua(
        'SELECT k.nama, k.jenis, COUNT(t.id) AS jml, SUM(t.jumlah) AS total
         FROM transaksi t JOIN kategori k ON k.id = t.kategori_id
         WHERE t.user_id = ? AND t.tanggal BETWEEN ? AND ?
         GROUP BY k.id ORDER BY k.jenis, total DESC',
        'iss',
        [uid(), $dari, $sampai]
    );
}

function rekap_bulanan($tahun)
{
    $rows = ambil_semua(
        "SELECT MONTH(t.tanggal) AS bulan,
                SUM(CASE WHEN k.jenis = 'pemasukan' THEN t.jumlah ELSE 0 END) AS pemasukan,
                SUM(CASE WHEN k.jenis = 'pengeluaran' THEN t.jumlah ELSE 0 END) AS pengeluaran
         FROM transaksi t JOIN kategori k ON k.id = t.kategori_id
         WHERE t.user_id = ? AND YEAR(t.tanggal) = ?
         GROUP BY MONTH(t.tanggal)",
        'ii',
        [uid(), $tahun]
    );
    $data = [];
    for ($b = 1; $b <= 12; $b++) {
        $data[$b] = ['pemasukan' => 0.0, 'pengeluaran' => 0.0];
    }
    foreach ($rows as $r) {
        $data[(int) $r['bulan']] = [
            'pemasukan' => (float) $r['pemasukan'],
            'pengeluaran' => (float) $r['pengeluaran'],
        ];
    }
    return $data;
}

function nama_bulan($n)
{
    $b = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $b[$n] ?? '';
}
