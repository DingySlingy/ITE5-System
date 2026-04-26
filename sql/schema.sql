-- ============================================================
-- Gamified Web Form — Database Schema
-- Run in phpMyAdmin or: mysql -u root -p < schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS `gamified_form_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `gamified_form_db`;

-- ── users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `username`    VARCHAR(60)      NOT NULL,
  `email`       VARCHAR(120)     NOT NULL,
  `age`         TINYINT UNSIGNED          DEFAULT NULL,
  `location`    VARCHAR(100)              DEFAULT NULL,
  `avatar_seed` VARCHAR(40)      NOT NULL DEFAULT 'default',
  `xp_points`   INT UNSIGNED     NOT NULL DEFAULT 0,
  `level`       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `start_time`  INT UNSIGNED              DEFAULT NULL COMMENT 'Unix timestamp when form started',
  `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email`    (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── form_responses ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `form_responses` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED NOT NULL,
  `question_key` VARCHAR(80)  NOT NULL,
  `answer_value` TEXT         NOT NULL,
  `answered_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `fk_responses_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── achievements ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `achievements` (
  `id`          INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `slug`        VARCHAR(60)       NOT NULL,
  `name`        VARCHAR(100)      NOT NULL,
  `description` VARCHAR(255)      NOT NULL,
  `icon_emoji`  VARCHAR(10)       NOT NULL,
  `xp_reward`   SMALLINT UNSIGNED NOT NULL DEFAULT 50,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── user_achievements ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `user_achievements` (
  `user_id`        INT UNSIGNED NOT NULL,
  `achievement_id` INT UNSIGNED NOT NULL,
  `unlocked_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `achievement_id`),
  CONSTRAINT `fk_ua_user`        FOREIGN KEY (`user_id`)        REFERENCES `users`        (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ua_achievement` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Seed achievements ─────────────────────────────────────────
INSERT INTO `achievements` (`slug`, `name`, `description`, `icon_emoji`, `xp_reward`) VALUES
  ('first_step',    'First Step',    'Completed your first section — the adventure begins!', '🚀', 25),
  ('halfway_there', 'Halfway There', 'You have crossed the halfway point. Keep going!',       '⚡', 50),
  ('almost_done',   'Almost There',  'Just one step away from victory!',                      '🔥', 75),
  ('champion',      'Champion',      'Completed the entire quest — you are legendary!',       '🏆', 200),
  ('speed_runner',  'Speed Runner',  'Finished the quest in under 2 minutes!',                '💨', 150);
