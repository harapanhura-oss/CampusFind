CREATE DATABASE IF NOT EXISTS campusfind_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE campusfind_db;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  nim VARCHAR(30) NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  prodi VARCHAR(100) NULL,
  fakultas VARCHAR(100) NULL,
  telepon VARCHAR(20) NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS laporan_barang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  kategori_id INT NULL,
  jenis_laporan ENUM('Kehilangan','Ditemukan') NOT NULL,
  nama_barang VARCHAR(100) NOT NULL,
  merek VARCHAR(100) NULL,
  warna VARCHAR(50) NULL,
  deskripsi TEXT NULL,
  lokasi VARCHAR(150) NULL,
  tanggal_kejadian DATE NULL,
  foto VARCHAR(255) NULL,
  status VARCHAR(50) NOT NULL DEFAULT 'Menunggu Verifikasi',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS klaim_barang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  laporan_id INT NOT NULL,
  user_id INT NOT NULL,
  keterangan TEXT NOT NULL,
  status ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (laporan_id) REFERENCES laporan_barang(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pesan_bantuan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  pesan TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS nim VARCHAR(30) NULL AFTER nama,
  ADD COLUMN IF NOT EXISTS prodi VARCHAR(100) NULL AFTER password,
  ADD COLUMN IF NOT EXISTS fakultas VARCHAR(100) NULL AFTER prodi,
  ADD COLUMN IF NOT EXISTS telepon VARCHAR(20) NULL AFTER fakultas;

ALTER TABLE laporan_barang
  ADD COLUMN IF NOT EXISTS merek VARCHAR(100) NULL AFTER nama_barang,
  ADD COLUMN IF NOT EXISTS warna VARCHAR(50) NULL AFTER merek,
  MODIFY status VARCHAR(50) NOT NULL DEFAULT 'Menunggu Verifikasi';

UPDATE laporan_barang SET status='Diproses' WHERE status='Proses';
ALTER TABLE laporan_barang
  MODIFY status ENUM('Menunggu Verifikasi','Diproses','Selesai') NOT NULL DEFAULT 'Menunggu Verifikasi';

INSERT IGNORE INTO kategori (nama_kategori) VALUES
('Elektronik'), ('Dokumen'), ('Pakaian'), ('Tas & Dompet'),
('Kunci'), ('Alat Tulis'), ('Lainnya');
