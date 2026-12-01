CREATE DATABASE IF NOT EXISTS helpdesk_sarpras CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE helpdesk_sarpras;

CREATE TABLE IF NOT EXISTS users (
  id_user INT(11) NOT NULL AUTO_INCREMENT,
  nama_lengkap VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','pelapor','teknisi','kepala_sarpras') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kategori (
  id_kategori INT(11) NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(50) NOT NULL,
  PRIMARY KEY (id_kategori)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tiket (
  id_tiket INT(11) NOT NULL AUTO_INCREMENT,
  id_pelapor INT(11) NOT NULL,
  id_kategori INT(11) NOT NULL,
  id_teknisi INT(11) NULL,
  judul VARCHAR(150) NOT NULL,
  deskripsi TEXT NOT NULL,
  lokasi VARCHAR(100) NOT NULL,
  foto_bukti VARCHAR(255) NULL,
  status ENUM('baru','diproses','selesai') NOT NULL DEFAULT 'baru',
  tanggal_lapor DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tanggal_selesai DATETIME NULL,
  PRIMARY KEY (id_tiket),
  CONSTRAINT fk_tiket_pelapor FOREIGN KEY (id_pelapor) REFERENCES users(id_user),
  CONSTRAINT fk_tiket_kategori FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori),
  CONSTRAINT fk_tiket_teknisi FOREIGN KEY (id_teknisi) REFERENCES users(id_user)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS riwayat_status (
  id_riwayat INT(11) NOT NULL AUTO_INCREMENT,
  id_tiket INT(11) NOT NULL,
  id_user INT(11) NOT NULL,
  status ENUM('baru','diproses','selesai') NOT NULL,
  catatan TEXT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_riwayat),
  CONSTRAINT fk_riwayat_tiket FOREIGN KEY (id_tiket) REFERENCES tiket(id_tiket),
  CONSTRAINT fk_riwayat_user FOREIGN KEY (id_user) REFERENCES users(id_user)
) ENGINE=InnoDB;

-- Data awal: semua akun memakai password "helpdesk123"
INSERT INTO users (nama_lengkap, username, password, role) VALUES
('Administrator', 'admin',   '$2b$10$H4ZuSHeu/8AVB/xDd.YwoufFQUWS/yHuYiAUjodY4nCGmDR54CYVa', 'admin'),
('Siswa Pelapor', 'pelapor', '$2b$10$p4/Lg6dwU57jqd/mYkGnbehWwdT/96EJxqBY3FEXGIQgHlXdIquoS', 'pelapor'),
('Budi Teknisi',  'teknisi', '$2b$10$3ZFYmkPfRjhLuHJyHsm/lekrVoPYJM2cpNmXjLCgYvNChDIfoJRsO', 'teknisi'),
('Kepala Sarpras','sarpras', '$2b$10$VE/iXXDSa6Gx/moEUxUyxe7EBHlMnOg2saTErrDsqyy.vCeuF88NO', 'kepala_sarpras');

INSERT INTO kategori (nama_kategori) VALUES ('Komputer'), ('Proyektor'), ('AC'), ('Jaringan');