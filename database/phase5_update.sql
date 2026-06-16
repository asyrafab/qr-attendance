-- Phase 5: Security Hardening — Audit Log
-- Run after schema.sql, phase2_update.sql, phase3_update.sql

USE `qr_attendance`;

CREATE TABLE IF NOT EXISTS `audit_log` (
  `id`             BIGINT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  `event_type`     VARCHAR(50)      NOT NULL,
  `description`    TEXT             NOT NULL,
  `admin_id`       INT              NULL,
  `participant_id` INT              NULL,
  `ip_address`     VARCHAR(100)     NULL,
  `created_at`     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_event_type` (`event_type`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_admin_id`   (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
