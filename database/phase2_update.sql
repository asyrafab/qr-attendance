-- MBSP QR Attendance — Phase 2 Database Update
-- Run: mysql -u root -p qr_attendance < database/phase2_update.sql

USE `qr_attendance`;

-- ============================================================
-- Optional: participant_login_logs
-- Tracks every time a participant identifies themselves via QR scan.
-- ============================================================
CREATE TABLE IF NOT EXISTS `participant_login_logs` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `participant_id` INT          NOT NULL,
  `session_code`   VARCHAR(50)  NOT NULL,
  `login_time`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address`     VARCHAR(100) NULL,
  INDEX `idx_participant_id` (`participant_id`),
  INDEX `idx_session_code`   (`session_code`),
  FOREIGN KEY (`participant_id`) REFERENCES `participants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
