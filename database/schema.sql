-- ============================================================
--  HyperShorts — MySQL Schema (DEMO / Phase 1)
--  Compatible: MySQL 5.7+
--  Database: ai-voice  (MAMP localhost)
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ── TENANTS (บริษัท/องค์กร) ───────────────────────────────
CREATE TABLE IF NOT EXISTS `tenants` (
  `id`          CHAR(36)      NOT NULL,
  `name`        VARCHAR(255)  NOT NULL,
  `slug`        VARCHAR(100)  NOT NULL,
  `plan`        ENUM('free','starter','pro','enterprise') DEFAULT 'free',
  `status`      ENUM('active','suspended','cancelled') DEFAULT 'active',
  `logo_url`    VARCHAR(500)  NULL,
  `settings`    JSON          NULL,
  `created_at`  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── USERS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`            CHAR(36)      NOT NULL,
  `tenant_id`     CHAR(36)      NOT NULL,
  `email`         VARCHAR(255)  NOT NULL,
  `password_hash` VARCHAR(255)  NOT NULL,
  `name`          VARCHAR(255)  NOT NULL,
  `role`          ENUM('owner','admin','editor','viewer') DEFAULT 'editor',
  `avatar_url`    VARCHAR(500)  NULL,
  `is_active`     TINYINT(1)    DEFAULT 1,
  `last_login_at` TIMESTAMP     NULL,
  `created_at`    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tenant_email` (`tenant_id`, `email`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── PLANS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `plans` (
  `id`              CHAR(36)       NOT NULL,
  `name`            VARCHAR(100)   NOT NULL,
  `price_monthly`   DECIMAL(10,2)  DEFAULT 0.00,
  `price_yearly`    DECIMAL(10,2)  DEFAULT 0.00,
  `video_quota`     INT            DEFAULT 5,
  `storage_gb`      INT            DEFAULT 1,
  `voice_cloning`   TINYINT(1)     DEFAULT 0,
  `max_users`       INT            DEFAULT 1,
  `features`        JSON           NULL,
  `created_at`      TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── PROJECTS ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `projects` (
  `id`            CHAR(36)      NOT NULL,
  `tenant_id`     CHAR(36)      NOT NULL,
  `created_by`    CHAR(36)      NOT NULL,
  `title`         VARCHAR(255)  NOT NULL,
  `description`   TEXT          NULL,
  `status`        ENUM('draft','processing','completed','failed') DEFAULT 'draft',
  `thumbnail_url` VARCHAR(500)  NULL,
  `created_at`    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── SCRIPTS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `scripts` (
  `id`          CHAR(36)      NOT NULL,
  `project_id`  CHAR(36)      NOT NULL,
  `tenant_id`   CHAR(36)      NOT NULL,
  `content`     TEXT          NOT NULL,
  `language`    VARCHAR(10)   DEFAULT 'th',
  `version`     INT           DEFAULT 1,
  `created_at`  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── VOICE PROFILES ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS `voice_profiles` (
  `id`          CHAR(36)      NOT NULL,
  `tenant_id`   CHAR(36)      NOT NULL,
  `name`        VARCHAR(255)  NOT NULL,
  `sample_path` VARCHAR(500)  NOT NULL,
  `gender`      ENUM('male','female','neutral') NULL,
  `language`    VARCHAR(10)   DEFAULT 'th',
  `is_default`  TINYINT(1)    DEFAULT 0,
  `created_at`  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── VIDEO JOBS ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `video_jobs` (
  `id`            CHAR(36)      NOT NULL,
  `project_id`    CHAR(36)      NOT NULL,
  `tenant_id`     CHAR(36)      NOT NULL,
  `status`        ENUM('queued','tts','subtitling','rendering','encoding','done','failed') DEFAULT 'queued',
  `progress`      INT           DEFAULT 0,
  `audio_path`    VARCHAR(500)  NULL,
  `subtitle_path` VARCHAR(500)  NULL,
  `video_path`    VARCHAR(500)  NULL,
  `error_msg`     TEXT          NULL,
  `started_at`    TIMESTAMP     NULL,
  `finished_at`   TIMESTAMP     NULL,
  `created_at`    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── AUDIT LOGS ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id`          BIGINT        NOT NULL AUTO_INCREMENT,
  `tenant_id`   CHAR(36)      NOT NULL,
  `user_id`     CHAR(36)      NULL,
  `action`      VARCHAR(100)  NOT NULL,
  `resource`    VARCHAR(100)  NULL,
  `resource_id` CHAR(36)      NULL,
  `ip_address`  VARCHAR(45)   NULL,
  `meta`        JSON          NULL,
  `created_at`  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_tenant` (`tenant_id`),
  INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── SEED DATA ─────────────────────────────────────────────
INSERT IGNORE INTO `plans` (`id`,`name`,`price_monthly`,`price_yearly`,`video_quota`,`storage_gb`,`voice_cloning`,`max_users`) VALUES
  ('plan-free-0001', 'free',       0,    0,    5,   1, 0,   1),
  ('plan-strt-0001', 'starter',  499, 4990,   30,   5, 0,   3),
  ('plan-pro--0001', 'pro',      999, 9990,  100,  20, 1,  10),
  ('plan-ent--0001', 'enterprise', 0,    0,  999, 100, 1, 999);

INSERT IGNORE INTO `tenants` (`id`,`name`,`slug`,`plan`) VALUES
  ('11111111-1111-1111-1111-111111111111', 'Demo Company', 'demo', 'pro');

INSERT IGNORE INTO `users` (`id`,`tenant_id`,`email`,`password_hash`,`name`,`role`) VALUES
  ('22222222-2222-2222-2222-222222222222',
   '11111111-1111-1111-1111-111111111111',
   'admin@demo.com',
   '$2b$10$demo.hash.replace.in.production.xxxxxxxxxxxxx',
   'Admin Demo',
   'owner');

SET FOREIGN_KEY_CHECKS = 1;
