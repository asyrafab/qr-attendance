-- Phase 3: Assessment Form Module
-- Run after schema.sql and phase2_update.sql

USE `qr_attendance`;

CREATE TABLE IF NOT EXISTS `assessment_questions` (
  `id`             INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
  `session_id`     INT              NOT NULL,
  `question_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `question_text`  TEXT             NOT NULL,
  `question_type`  ENUM('rating','text','radio','checkbox') NOT NULL DEFAULT 'rating',
  `options_json`   TEXT             NULL COMMENT 'JSON array of option strings for radio/checkbox',
  `is_required`    TINYINT(1)       NOT NULL DEFAULT 1,
  `created_at`     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_session` (`session_id`),
  FOREIGN KEY (`session_id`) REFERENCES `sessions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assessment_responses` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `attendance_id` INT          NOT NULL,
  `question_id`   INT UNSIGNED NOT NULL,
  `response_text` TEXT         NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_response` (`attendance_id`, `question_id`),
  INDEX `idx_attendance` (`attendance_id`),
  FOREIGN KEY (`attendance_id`) REFERENCES `attendance_records`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`question_id`)   REFERENCES `assessment_questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
