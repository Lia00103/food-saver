-- ====================================================
-- FoodSaver Database Schema
-- Import file ini via phpMyAdmin / mysql CLI sebelum menjalankan aplikasi
-- ====================================================

CREATE DATABASE IF NOT EXISTS foodsaver_db;
USE foodsaver_db;

-- ---------------------------
-- Tabel Users (Donatur & Penerima)
-- ---------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('donatur','penerima') NOT NULL,
    usaha_nama VARCHAR(150) DEFAULT NULL,
    usaha_jenis VARCHAR(50) DEFAULT NULL,
    usaha_alamat TEXT DEFAULT NULL,
    usaha_telp VARCHAR(20) DEFAULT NULL,
    remember_token VARCHAR(255) DEFAULT NULL,
    remember_expires DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------
-- Tabel Donasi
-- ---------------------------
CREATE TABLE IF NOT EXISTS donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donatur_id INT NOT NULL,
    nama_makanan VARCHAR(150) NOT NULL,
    jumlah_porsi INT NOT NULL,
    waktu_pengambilan DATETIME NOT NULL,
    alamat_pengambilan TEXT NOT NULL,
    foto VARCHAR(255) DEFAULT NULL,
    status ENUM('Menunggu Klaim','Dalam Proses','Selesai') DEFAULT 'Menunggu Klaim',
    jarak DECIMAL(4,1) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donatur_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------
-- Tabel Klaim
-- ---------------------------
CREATE TABLE IF NOT EXISTS claims (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donasi_id INT NOT NULL,
    penerima_id INT NOT NULL,
    status ENUM('menunggu','diterima','ditolak') DEFAULT 'menunggu',
    tanggal_klaim TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donasi_id) REFERENCES donations(id) ON DELETE CASCADE,
    FOREIGN KEY (penerima_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_claim (donasi_id, penerima_id)
) ENGINE=InnoDB;

-- ---------------------------
-- Data contoh (akun demo)
-- password untuk keduanya: 123456
-- ---------------------------
INSERT INTO users (nama, email, password, role, usaha_nama, usaha_jenis, usaha_alamat, usaha_telp) VALUES
('Restoran Sejahtera', 'donatur@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.YeIQpsUlQIYX0mYT.OTvAEUCG2LNHtcTS', 'donatur', 'Restoran Sejahtera', 'restoran', 'Jl. Merdeka No. 10, Jakarta', '08123456789'),
('Panti Asuhan Harapan', 'penerima@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.YeIQpsUlQIYX0mYT.OTvAEUCG2LNHtcTS', 'penerima', NULL, NULL, NULL, NULL);
-- Catatan: hash di atas adalah contoh untuk password "123456".
-- Disarankan generate ulang hash dengan password_hash() PHP agar sesuai environment Anda.
