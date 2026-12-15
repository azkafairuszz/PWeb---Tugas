CREATE DATABASE IF NOT EXISTS db_ppdb
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_ppdb;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap  VARCHAR(100) NOT NULL,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password      VARCHAR(255) NOT NULL,
  role          ENUM('siswa','admin') NOT NULL DEFAULT 'siswa',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS biodata_siswa (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id            INT UNSIGNED NOT NULL UNIQUE,
  nisn               CHAR(10) NOT NULL UNIQUE,
  tempat_lahir       VARCHAR(100) NULL,
  tanggal_lahir      DATE NULL,
  jenis_kelamin      ENUM('Laki-laki','Perempuan') NULL,
  asal_sekolah       VARCHAR(150) NULL,
  alamat             TEXT NULL,
  no_hp              VARCHAR(20) NULL,
  jalur_pendaftaran  ENUM('Zonasi','Prestasi','Afirmasi','Pindah Tugas') NULL,
  pas_foto           VARCHAR(255) NULL,
  status_verifikasi  ENUM('Menunggu','Terverifikasi','Ditolak') NOT NULL DEFAULT 'Menunggu',
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_biodata_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;