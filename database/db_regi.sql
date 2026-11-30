CREATE DATABASE IF NOT EXISTS db_regi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_regi;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS pendaftaran;
DROP TABLE IF EXISTS peserta;
DROP TABLE IF EXISTS kegiatan;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash CHAR(64) NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE kegiatan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_kegiatan VARCHAR(150) NOT NULL,
    tanggal_kegiatan DATE NOT NULL,
    lokasi VARCHAR(100) NOT NULL,
    kuota INT UNSIGNED NOT NULL,
    status ENUM('AKTIF', 'TUTUP') NOT NULL DEFAULT 'AKTIF'
) ENGINE=InnoDB;

CREATE TABLE peserta (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    no_identitas VARCHAR(30) NOT NULL UNIQUE,
    nama VARCHAR(120) NOT NULL,
    email VARCHAR(120) NULL,
    telepon VARCHAR(25) NULL,
    file_identitas VARCHAR(255) NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pendaftaran (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_registrasi VARCHAR(30) NOT NULL UNIQUE,
    kegiatan_id INT UNSIGNED NOT NULL,
    peserta_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    status ENUM('TERDAFTAR', 'HADIR', 'BATAL') NOT NULL DEFAULT 'TERDAFTAR',
    catatan VARCHAR(255) NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_kegiatan_peserta (kegiatan_id, peserta_id),
    CONSTRAINT fk_pendaftaran_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pendaftaran_peserta FOREIGN KEY (peserta_id) REFERENCES peserta(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pendaftaran_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO roles (id, nama) VALUES
(1, 'ADMIN'),
(2, 'PANITIA'),
(3, 'KOORDINATOR');

INSERT INTO users (id, role_id, nama, username, password_hash, aktif) VALUES
(1, 1, 'Administrator', 'admin', SHA2('admin', 256), 1),
(2, 2, 'Petugas Panitia', 'panitia', SHA2('panitia', 256), 1),
(3, 3, 'Koordinator Acara', 'koordinator', SHA2('koordinator', 256), 1);

INSERT INTO kegiatan (id, nama_kegiatan, tanggal_kegiatan, lokasi, kuota, status) VALUES
(1, 'Seminar Nasional AI 2026', '2026-11-28', 'Aula Utama Gedung Rektorat', 100, 'AKTIF'),
(2, 'Workshop Web Security', '2026-12-01', 'Lab Komputasi Terpadu', 40, 'AKTIF'),
(3, 'Pelatihan UI/UX Figma', '2026-12-03', 'Lab Multimedia Lantai 2', 50, 'AKTIF'),
(4, 'Kuliah Tamu Rekayasa Perangkat Lunak', '2026-12-10', 'Auditorium Fakultas Teknik', 80, 'AKTIF');

INSERT INTO peserta (id, no_identitas, nama, email, telepon, file_identitas) VALUES
(1, '250411100008', 'Yohannes Steven Siahaan', 'yohannes@student.utm.ac.id', '081234567890', 'contoh_ktm_1.png'),
(2, '250411100014', 'Nadia Putri Rahmawati', 'nadia.putri@student.utm.ac.id', '085712349876', 'contoh_ktm_2.png'),
(3, '250411100021', 'Rizky Pratama Wijaya', 'rizky.wijaya@student.utm.ac.id', '082198765432', 'contoh_ktm_3.png');

INSERT INTO pendaftaran (id, kode_registrasi, kegiatan_id, peserta_id, user_id, status, catatan) VALUES
(1, 'REG-2026-001', 1, 1, 2, 'TERDAFTAR', NULL),
(2, 'REG-2026-002', 1, 2, 2, 'HADIR', NULL),
(3, 'REG-2026-003', 3, 3, 2, 'BATAL', 'Berhalangan hadir');
