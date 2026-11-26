-- Database AlatDB - Aplikasi Peminjaman Alat
-- Import lewat phpMyAdmin: tab Import -> pilih file ini -> Go
-- PERINGATAN: file ini menghapus tabel lama (DROP TABLE) lalu membuatnya ulang.

CREATE DATABASE IF NOT EXISTS alatdb
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE alatdb;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS log_aktivitas;
DROP TABLE IF EXISTS pengembalian;
DROP TABLE IF EXISTS detail_peminjaman;
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS alat;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id_user   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama      VARCHAR(100) NOT NULL,
  username  VARCHAR(50)  NOT NULL,
  password  VARCHAR(255) NOT NULL,
  role      ENUM('admin','petugas','peminjam') NOT NULL DEFAULT 'peminjam',
  nik       VARCHAR(20)  DEFAULT NULL,
  alamat    TEXT         DEFAULT NULL,
  no_hp     VARCHAR(20)  DEFAULT NULL,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id_kategori   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_kategori)
) ENGINE=InnoDB;

CREATE TABLE alat (
  id_alat     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_kategori INT UNSIGNED NOT NULL,
  nama_alat   VARCHAR(100) NOT NULL,
  stok        INT UNSIGNED NOT NULL DEFAULT 0,
  kondisi     ENUM('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  foto        VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_alat),
  KEY idx_alat_kategori (id_kategori),
  CONSTRAINT fk_alat_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori (id_kategori) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
  id_peminjaman       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_peminjam         INT UNSIGNED NOT NULL,
  id_petugas          INT UNSIGNED DEFAULT NULL,
  tgl_pengajuan       DATE NOT NULL,
  tgl_pinjam          DATE DEFAULT NULL,
  tgl_rencana_kembali DATE NOT NULL,
  status              ENUM('menunggu','disetujui','ditolak','dipinjam','dikembalikan') NOT NULL DEFAULT 'menunggu',
  PRIMARY KEY (id_peminjaman),
  KEY idx_pinjam_peminjam (id_peminjam),
  KEY idx_pinjam_petugas (id_petugas),
  KEY idx_pinjam_status (status),
  CONSTRAINT fk_pinjam_peminjam FOREIGN KEY (id_peminjam)
    REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pinjam_petugas FOREIGN KEY (id_petugas)
    REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE detail_peminjaman (
  id_detail     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_peminjaman INT UNSIGNED NOT NULL,
  id_alat       INT UNSIGNED NOT NULL,
  jumlah        INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id_detail),
  KEY idx_detail_peminjaman (id_peminjaman),
  KEY idx_detail_alat (id_alat),
  CONSTRAINT fk_detail_peminjaman FOREIGN KEY (id_peminjaman)
    REFERENCES peminjaman (id_peminjaman) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_alat FOREIGN KEY (id_alat)
    REFERENCES alat (id_alat) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE pengembalian (
  id_pengembalian INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_peminjaman   INT UNSIGNED NOT NULL,
  tgl_kembali     DATE NOT NULL,
  hari_terlambat  INT UNSIGNED NOT NULL DEFAULT 0,
  denda           INT UNSIGNED NOT NULL DEFAULT 0,
  kondisi_kembali ENUM('baik','rusak ringan','rusak berat','hilang') NOT NULL DEFAULT 'baik',
  PRIMARY KEY (id_pengembalian),
  UNIQUE KEY uq_pengembalian_peminjaman (id_peminjaman),
  CONSTRAINT fk_kembali_peminjaman FOREIGN KEY (id_peminjaman)
    REFERENCES peminjaman (id_peminjaman) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE log_aktivitas (
  id_log    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user   INT UNSIGNED NOT NULL,
  aktivitas VARCHAR(255) NOT NULL,
  waktu     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_log),
  KEY idx_log_user (id_user),
  CONSTRAINT fk_log_user FOREIGN KEY (id_user)
    REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Data awal ----------
-- Akun contoh (GANTI passwordnya sebelum dipakai sungguhan):
--   admin     / admin123
--   petugas   / petugas123
--   peminjam  / peminjam123
INSERT INTO users (nama, username, password, role, nik, alamat, no_hp) VALUES
  ('Admin AlatDB',  'admin',    '$2y$10$9eY00JVF0Headzjjq/e8LeyloVKcQmL1DvWfyZEUeG6wHKPipWyAS', 'admin',    NULL, NULL, NULL),
  ('Petugas Satu',  'petugas',  '$2y$10$fuJe0TQeB0OFa8u3Y6R7T.rhfNpNSaSYZmyv1nLy23xUjBFqJktre', 'petugas',  NULL, NULL, NULL),
  ('Peminjam Satu', 'peminjam', '$2y$10$qCO8ZFkErNTsIzqBizSykeT48ylOV.cayejc.PUZ9fYKcfbO74186', 'peminjam', '3201010101010001', 'Jl. Contoh No. 1', '081234567890');

INSERT INTO kategori (nama_kategori) VALUES ('Elektronik'), ('Perkakas'), ('Olahraga');

INSERT INTO alat (id_kategori, nama_alat, stok, kondisi) VALUES
  (1, 'Laptop',      10, 'baik'),
  (1, 'Proyektor',    3, 'baik'),
  (1, 'Kamera',       4, 'baik'),
  (2, 'Obeng Set',   15, 'baik'),
  (2, 'Bor Listrik',  2, 'baik'),
  (3, 'Bola Basket',  6, 'baik');
