-- Phase 7: MBSP Staff Directory
-- Run after all previous SQL files.

USE `qr_attendance`;

CREATE TABLE IF NOT EXISTS `staff_directory` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `staff_id`    VARCHAR(50)   NOT NULL UNIQUE,
  `full_name`   VARCHAR(200)  NOT NULL,
  `department`  VARCHAR(200)  NULL,
  `unit`        VARCHAR(200)  NULL,
  `position`    VARCHAR(200)  NULL,
  `phone`       VARCHAR(50)   NULL,
  `email`       VARCHAR(200)  NULL,
  `is_active`   TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_staff_id`   (`staff_id`),
  INDEX `idx_department` (`department`(100)),
  INDEX `idx_is_active`  (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample directory entries (mirrors existing sample in schema.sql)
INSERT IGNORE INTO `staff_directory`
  (`staff_id`, `full_name`, `department`, `unit`, `position`, `phone`, `email`)
VALUES
  ('MBSP001', 'Ahmad bin Abdullah', 'Jabatan Teknologi Maklumat', 'Pembangunan Sistem', 'Pegawai Teknologi Maklumat', '0112345678', 'ahmad@mbsp.gov.my');
