CREATE DATABASE IF NOT EXISTS Buku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE Buku;

CREATE TABLE IF NOT EXISTS maklumat_pengguna (
 id_pengguna INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nama VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 kategori ENUM('member','admin') NOT NULL DEFAULT 'member',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `Login` (
 id_login INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(60) NOT NULL UNIQUE,
 user_password VARCHAR(255) NOT NULL,
 id_pembaca INT UNSIGNED NOT NULL UNIQUE,
 CONSTRAINT fk_login_reader FOREIGN KEY (id_pembaca) REFERENCES maklumat_pengguna(id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS maklumat_baru (
 id_buku INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tajuk_buku VARCHAR(255) NOT NULL,
 penulis VARCHAR(190) NOT NULL,
 penerbit VARCHAR(190) NOT NULL,
 tahun SMALLINT UNSIGNED NOT NULL,
 isbn_issn VARCHAR(32) DEFAULT NULL,
 tempat_diterbitkan VARCHAR(190) NOT NULL,
 cetakan_bil VARCHAR(80) NOT NULL,
 jenis_buku VARCHAR(80) NOT NULL,
 gambar_muka_depan_buku VARCHAR(255) DEFAULT NULL,
 created_by INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 visibility ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
 approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
 CONSTRAINT fk_book_creator FOREIGN KEY (created_by) REFERENCES maklumat_pengguna(id_pengguna)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `Review` (
 id_review INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_buku INT UNSIGNED NOT NULL,
 id_pengguna INT UNSIGNED NOT NULL,
 summary TEXT NOT NULL,
 tahun SMALLINT UNSIGNED NOT NULL,
 masa_review DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 moderation_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
 FOREIGN KEY (id_buku) REFERENCES maklumat_baru(id_buku) ON DELETE CASCADE,
 FOREIGN KEY (id_pengguna) REFERENCES maklumat_pengguna(id_pengguna) ON DELETE CASCADE,
 INDEX idx_review_book_time (id_buku, masa_review)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Rating (
 id_rating INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_buku INT UNSIGNED NOT NULL,
 id_pengguna INT UNSIGNED NOT NULL,
 tarikh_rating DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 score TINYINT UNSIGNED NOT NULL,
 CONSTRAINT chk_rating_score CHECK (score BETWEEN 1 AND 5),
 UNIQUE KEY unique_book_user (id_buku, id_pengguna),
 FOREIGN KEY (id_buku) REFERENCES maklumat_baru(id_buku) ON DELETE CASCADE,
 FOREIGN KEY (id_pengguna) REFERENCES maklumat_pengguna(id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_pengguna INT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (id_pengguna) REFERENCES maklumat_pengguna(id_pengguna) ON DELETE CASCADE,
 INDEX idx_reset_expiry (expires_at)
) ENGINE=InnoDB;
