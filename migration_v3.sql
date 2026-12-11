-- Run once in phpMyAdmin on your existing V2 database.
USE Buku;
ALTER TABLE maklumat_baru ADD COLUMN visibility ENUM('visible','hidden') NOT NULL DEFAULT 'visible', ADD COLUMN approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved';
ALTER TABLE `Review` ADD COLUMN moderation_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved';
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
-- Existing books and reviews remain approved; new member contributions require admin approval.
