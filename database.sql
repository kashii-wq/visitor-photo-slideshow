-- =====================================================================
-- Visitor Photo Slideshow - database.sql
-- Import in phpMyAdmin (Import tab) or with:
--   mysql -u root -p < database.sql
-- Creates the database, 4 tables, relationships, indexes and seed data.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `visitor_photo_slideshow`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `visitor_photo_slideshow`;

-- Drop in child-first order so the script can be re-run during development.
-- WARNING: this deletes existing data. Remove these lines on a live system.
DROP TABLE IF EXISTS `photos`;
DROP TABLE IF EXISTS `visitors`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `settings`;

-- ---------------------------------------------------------------------
-- visitors: one row per person, identified by a unique email address.
-- A returning visitor is found by looking up this email.
-- ---------------------------------------------------------------------
CREATE TABLE `visitors` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(100) NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `visit_count`   INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_visit_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_visitors_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- photos: metadata only. The image file itself lives in /uploads.
--   stored_name    = random unique file name on disk (never the original)
--   consent_public = 1 only if the visitor ticked the privacy consent
--                    box at upload time; only consented, active photos
--                    are ever shown in the public slideshow.
--   status         = 'active' (shown) or 'hidden' (admin hid it)
-- Deleting a visitor deletes their photo rows (ON DELETE CASCADE);
-- the PHP code must also delete the files from disk.
-- ---------------------------------------------------------------------
CREATE TABLE `photos` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visitor_id`     INT UNSIGNED NOT NULL,
  `original_name`  VARCHAR(255) NOT NULL,
  `stored_name`    VARCHAR(100) NOT NULL,
  `mime_type`      VARCHAR(50)  NOT NULL,
  `file_size`      INT UNSIGNED NOT NULL,
  `consent_public` TINYINT(1) NOT NULL DEFAULT 0,
  `status`         ENUM('active','hidden') NOT NULL DEFAULT 'active',
  `uploaded_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_photos_stored_name` (`stored_name`),
  KEY `idx_photos_visitor` (`visitor_id`),
  KEY `idx_photos_slideshow` (`status`, `consent_public`, `uploaded_at`),
  CONSTRAINT `fk_photos_visitor`
    FOREIGN KEY (`visitor_id`) REFERENCES `visitors` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- admins: administrators who can log in to /admin.
-- Only a password HASH is stored (created with PHP password_hash()).
-- ---------------------------------------------------------------------
CREATE TABLE `admins` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- settings: simple key/value store for admin-configurable options.
-- ---------------------------------------------------------------------
CREATE TABLE `settings` (
  `setting_key`   VARCHAR(50)  NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL,
  `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Seed data
-- ---------------------------------------------------------------------

-- Slideshow: seconds each photo is shown (admin can change 2-60).
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('slideshow_duration', '5');

-- SAMPLE admin account for local development ONLY:
--   username: admin
--   password: Admin@12345
-- The value below is a bcrypt hash, not the password. CHANGE THE PASSWORD
-- before showing or deploying the project anywhere public.
INSERT INTO `admins` (`username`, `password_hash`) VALUES
  ('admin', '$2y$10$JkGQOCH9ALmSRA6N2br0QeOuyiINUfanKRP8obsvnibseyCED1vqy');
