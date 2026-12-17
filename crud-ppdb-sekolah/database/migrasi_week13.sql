USE db_ppdb;

-- Mengatur tiga role pengguna
ALTER TABLE users
MODIFY role ENUM('admin','petugas','siswa')
NOT NULL DEFAULT 'siswa';

-- Menambahkan status aktif dan waktu pembaruan akun
ALTER TABLE users
ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1,
ADD COLUMN updated_at TIMESTAMP NULL
DEFAULT CURRENT_TIMESTAMP
ON UPDATE CURRENT_TIMESTAMP;

-- Menambahkan catatan dari petugas pada data siswa
ALTER TABLE biodata_siswa
ADD COLUMN catatan_petugas TEXT NULL;

-- Membuat tabel pencatatan aktivitas pengguna
CREATE TABLE activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    aktivitas VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_log_user (user_id),

    CONSTRAINT fk_log_user
    FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON DELETE SET NULL
) ENGINE=InnoDB;