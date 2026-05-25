-- HyperShorts Production Database Schema
-- MySQL 5.7+ / MariaDB 10.3+
-- Character set: utf8mb4 (supports Thai + emoji)
-- Updated: Added ci_sessions table for CodeIgniter 3 database sessions

CREATE DATABASE IF NOT EXISTS `ai_voice` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ai_voice`;

-- -------------------------------------------------------
-- Users
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `email`         VARCHAR(191) UNIQUE NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `name`          VARCHAR(100) NOT NULL,
  `shop_name`     VARCHAR(100) DEFAULT '',
  `plan`          ENUM('free','starter','pro','enterprise') DEFAULT 'pro',
  `quota_used`    INT DEFAULT 0,
  `quota_limit`   INT DEFAULT 50,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Projects
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `projects` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`        INT NOT NULL,
  `title`          VARCHAR(255) NOT NULL,
  `status`         ENUM('uploaded','analyzed','voice_ready','tts_done','merged','exported','failed') DEFAULT 'uploaded',
  `original_video` VARCHAR(512) DEFAULT NULL,
  `original_name`  VARCHAR(255) DEFAULT NULL,
  `video_duration` FLOAT DEFAULT 0,
  `video_width`    INT DEFAULT 0,
  `video_height`   INT DEFAULT 0,
  `script`         TEXT DEFAULT NULL,
  `product_info`   TEXT DEFAULT NULL,          -- JSON: name, price, features, audience, promotion, channel
  `voice_id`       VARCHAR(100) DEFAULT 'th-TH-PremwadeeNeural',
  `voice_rate`     VARCHAR(20) DEFAULT '+0%',
  `voice_pitch`    VARCHAR(20) DEFAULT '+0Hz', -- Character pitch offset e.g. +15Hz, -12Hz
  `audio_path`     VARCHAR(512) DEFAULT NULL,
  `merged_path`    VARCHAR(512) DEFAULT NULL,
  `thumbnail`      VARCHAR(512) DEFAULT NULL,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Exports
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `exports` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `project_id`  INT NOT NULL,
  `platform`    VARCHAR(50) NOT NULL,
  `output_path` VARCHAR(512) DEFAULT NULL,
  `width`       INT DEFAULT 1080,
  `height`      INT DEFAULT 1920,
  `status`      ENUM('queued','processing','done','failed') DEFAULT 'queued',
  `file_size`   BIGINT DEFAULT 0,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- CI Sessions (required for CodeIgniter 3 database session driver)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ci_sessions` (
  `id`         varchar(128) NOT NULL,
  `ip_address` varchar(45)  NOT NULL,
  `timestamp`  int(10) unsigned DEFAULT 0 NOT NULL,
  `data`       blob NOT NULL,
  KEY `ci_sessions_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Demo user  (password = demo1234)
-- hash generated with: password_hash('demo1234', PASSWORD_BCRYPT)
-- -------------------------------------------------------
INSERT IGNORE INTO `users` (`email`, `password_hash`, `name`, `shop_name`, `plan`, `quota_limit`) VALUES
('admin@demo.com',
 '$2y$10$BgSjflnkH1IkWeSq3TKEyO6YjlJ/g/gyADkdZL.EenVDuLp9aV6YC',
 'Admin Demo',
 'Demo Shop',
 'pro',
 50);
