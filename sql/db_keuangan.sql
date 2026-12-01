
-- Database dibuat lewat phpMyAdmin / panel hosting (collation: utf8mb4_general_ci),
-- lalu PILIH database tersebut sebelum meng-import file ini.
-- Catatan: file ini menghapus (DROP) dan membuat ulang tabel, jadi data lama akan hilang.

DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS admin;
DROP TABLE IF EXISTS pengguna;

CREATE TABLE pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama VARCHAR(80) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(50) NOT NULL,
  jenis ENUM('pemasukan','pengeluaran') NOT NULL,
  UNIQUE KEY uq_kategori (nama, jenis)
) ENGINE=InnoDB;

CREATE TABLE transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  kategori_id INT NOT NULL,
  tanggal DATE NOT NULL,
  jumlah DECIMAL(15,2) NOT NULL,
  keterangan VARCHAR(150) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_transaksi_kategori FOREIGN KEY (kategori_id)
    REFERENCES kategori(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_transaksi_pengguna FOREIGN KEY (user_id)
    REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Login awal (WAJIB ganti password admin setelah hosting)
--   admin / admin123  -> role admin (kelola kategori & pengguna)
--   user  / password  -> role user  (pengguna biasa, hanya data sendiri)
INSERT INTO pengguna (username, password, nama, role) VALUES
('admin', '$2y$10$h3MPvvsNwLijNQc/uy4tw.4e48HT9CX22zQJHgEqC81vAan7CvXMS', 'Administrator', 'admin'),
('user', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pengguna Biasa', 'user');

INSERT INTO kategori (nama, jenis) VALUES
('Uang Saku', 'pemasukan'),
('Gaji / Freelance', 'pemasukan'),
('Makan & Minum', 'pengeluaran'),
('Transportasi', 'pengeluaran'),
('Pendidikan', 'pengeluaran'),
('Hiburan', 'pengeluaran');

-- Contoh transaksi milik admin (user_id = 1)
INSERT INTO transaksi (user_id, kategori_id, tanggal, jumlah, keterangan) VALUES
(1, 1, '2026-11-01', 1500000, 'Uang saku bulanan'),
(1, 2, '2026-11-02', 500000, 'Proyek desain poster'),
(1, 3, '2026-11-03', 45000, 'Makan siang kantin'),
(1, 4, '2026-11-04', 20000, 'Bensin motor'),
(1, 5, '2026-11-05', 150000, 'Fotokopi dan buku'),
(1, 6, '2026-11-06', 60000, 'Nonton bioskop');
