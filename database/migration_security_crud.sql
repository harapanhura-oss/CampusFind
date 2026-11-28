-- Safe incremental migration for CampusFind.
-- Run once after the existing database dump has been imported.

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS nim VARCHAR(30) NULL AFTER nama,
  ADD COLUMN IF NOT EXISTS prodi VARCHAR(100) NULL AFTER password,
  ADD COLUMN IF NOT EXISTS fakultas VARCHAR(100) NULL AFTER prodi,
  ADD COLUMN IF NOT EXISTS telepon VARCHAR(20) NULL AFTER fakultas,
  ADD COLUMN IF NOT EXISTS foto_profil VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS wajib_ganti_password TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS status ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif';

ALTER TABLE laporan_barang
  ADD COLUMN IF NOT EXISTS merek VARCHAR(100) NULL AFTER nama_barang,
  ADD COLUMN IF NOT EXISTS warna VARCHAR(50) NULL AFTER merek,
  MODIFY status VARCHAR(50) NOT NULL DEFAULT 'Menunggu Verifikasi';

UPDATE laporan_barang SET status = 'Diproses' WHERE status = 'Proses';

ALTER TABLE laporan_barang
  MODIFY status ENUM(
    'Menunggu Verifikasi',
    'Terverifikasi',
    'Diproses',
    'Dalam Proses',
    'Selesai',
    'Ditolak',
    'Diarsipkan'
  ) NOT NULL DEFAULT 'Menunggu Verifikasi';

CREATE TABLE IF NOT EXISTS klaim_barang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  laporan_id INT NOT NULL,
  user_id INT NOT NULL,
  keterangan TEXT NOT NULL,
  status ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_klaim_laporan (laporan_id),
  INDEX idx_klaim_user (user_id),
  CONSTRAINT fk_klaim_laporan FOREIGN KEY (laporan_id)
    REFERENCES laporan_barang(id) ON DELETE CASCADE,
  CONSTRAINT fk_klaim_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE klaim_barang
  MODIFY status ENUM(
    'Menunggu',
    'Menunggu Verifikasi',
    'Disetujui',
    'Ditolak',
    'Dalam Proses Pengembalian',
    'Selesai'
  ) NOT NULL DEFAULT 'Menunggu',
  ADD COLUMN IF NOT EXISTS alasan TEXT NULL AFTER keterangan,
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS remember_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  selector CHAR(24) NOT NULL UNIQUE,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_remember_user (user_id),
  INDEX idx_remember_expiry (expires_at),
  CONSTRAINT fk_remember_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_password_reset_user (user_id),
  INDEX idx_password_reset_expiry (expires_at),
  CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_reset_limits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip_hash CHAR(64) NOT NULL,
  requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_password_reset_ip_time (ip_hash, requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifikasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  pesan VARCHAR(255) NOT NULL,
  dibaca TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifikasi_user (user_id),
  CONSTRAINT fk_notifikasi_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS riwayat_status (
  id INT AUTO_INCREMENT PRIMARY KEY,
  laporan_id INT NOT NULL,
  status VARCHAR(50) NOT NULL,
  alasan TEXT NULL,
  admin_id INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_riwayat_laporan (laporan_id),
  CONSTRAINT fk_riwayat_laporan FOREIGN KEY (laporan_id)
    REFERENCES laporan_barang(id) ON DELETE CASCADE,
  CONSTRAINT fk_riwayat_admin FOREIGN KEY (admin_id)
    REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS aktivitas_admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NOT NULL,
  aksi VARCHAR(100) NOT NULL,
  keterangan TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_aktivitas_admin (admin_id),
  CONSTRAINT fk_aktivitas_admin FOREIGN KEY (admin_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
