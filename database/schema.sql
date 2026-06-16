-- MBSP QR Attendance & Assessment System
-- Phase 1 Database Schema
-- MySQL 5.7+ / MariaDB 10.3+
-- Run: mysql -u root -p < database/schema.sql

SET NAMES utf8mb4;
SET time_zone = '+08:00';

CREATE DATABASE IF NOT EXISTS `qr_attendance`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `qr_attendance`;

-- ============================================================
-- Table: admin_users
-- ============================================================
CREATE TABLE `admin_users` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `username`      VARCHAR(100)  NOT NULL UNIQUE,
  `password_hash` VARCHAR(255)  NOT NULL,
  `full_name`     VARCHAR(200)  NOT NULL,
  `role`          VARCHAR(50)   NOT NULL DEFAULT 'ADMIN',
  `is_active`     TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: participants
-- ============================================================
CREATE TABLE `participants` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `user_type`     ENUM('INTERNAL','EXTERNAL') NOT NULL,
  `staff_id`      VARCHAR(50)   NULL,
  `full_name`     VARCHAR(200)  NOT NULL,
  `department`    VARCHAR(200)  NULL,
  `unit`          VARCHAR(200)  NULL,
  `agency`        VARCHAR(200)  NULL,
  `position`      VARCHAR(200)  NULL,
  `phone`         VARCHAR(50)   NULL,
  `email`         VARCHAR(200)  NULL,
  `is_active`     TINYINT(1)    NOT NULL DEFAULT 1,
  `last_login_at` DATETIME      NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user_type` (`user_type`),
  INDEX `idx_staff_id`  (`staff_id`),
  INDEX `idx_email`     (`email`),
  INDEX `idx_phone`     (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: sessions
-- ============================================================
CREATE TABLE `sessions` (
  `id`                  INT AUTO_INCREMENT PRIMARY KEY,
  `session_code`        VARCHAR(50)   NOT NULL UNIQUE,
  `title`               VARCHAR(255)  NOT NULL,
  `session_type`        VARCHAR(100)  NULL,
  `session_date`        DATE          NOT NULL,
  `start_time`          TIME          NOT NULL,
  `end_time`            TIME          NOT NULL,
  `venue`               VARCHAR(255)  NULL,
  `organizer`           VARCHAR(255)  NULL,
  `description`         TEXT          NULL,
  `assessment_required` TINYINT(1)    NOT NULL DEFAULT 0,
  `status`              ENUM('ACTIVE','CLOSED','CANCELLED') NOT NULL DEFAULT 'ACTIVE',
  `qr_image_path`       VARCHAR(255)  NULL,
  `created_by`          INT           NULL,
  `created_at`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_session_code` (`session_code`),
  INDEX `idx_session_date` (`session_date`),
  FOREIGN KEY (`created_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: attendance_records
-- ============================================================
CREATE TABLE `attendance_records` (
  `id`                INT AUTO_INCREMENT PRIMARY KEY,
  `session_id`        INT            NOT NULL,
  `participant_id`    INT            NOT NULL,
  `attendance_time`   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `attendance_status` ENUM('PRESENT','CANCELLED') NOT NULL DEFAULT 'PRESENT',
  `ip_address`        VARCHAR(100)   NULL,
  `user_agent`        TEXT           NULL,
  `gps_latitude`      DECIMAL(10,7)  NULL,
  `gps_longitude`     DECIMAL(10,7)  NULL,
  `assessment_status` ENUM('NOT_REQUIRED','PENDING','SUBMITTED') NOT NULL DEFAULT 'NOT_REQUIRED',
  `created_at`        DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_session_participant` (`session_id`, `participant_id`),
  INDEX `idx_session_id`        (`session_id`),
  INDEX `idx_participant_id`    (`participant_id`),
  INDEX `idx_assessment_status` (`assessment_status`),
  FOREIGN KEY (`session_id`)     REFERENCES `sessions`(`id`)     ON DELETE CASCADE,
  FOREIGN KEY (`participant_id`) REFERENCES `participants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Sample Data
-- NOTE: Run setup.php first to create the admin user.
-- ============================================================

-- Sample internal MBSP staff
INSERT INTO `participants` (`user_type`, `staff_id`, `full_name`, `department`, `unit`, `position`, `phone`, `email`) VALUES
('INTERNAL', 'MBSP001', 'Ahmad bin Abdullah', 'Jabatan Teknologi Maklumat', 'Pembangunan Sistem', 'Pegawai Teknologi Maklumat', '0112345678', 'ahmad@mbsp.gov.my');

-- Sample external participant
INSERT INTO `participants` (`user_type`, `agency`, `full_name`, `position`, `phone`, `email`) VALUES
('EXTERNAL', 'Jabatan Kerja Raya', 'Siti binti Mohamed', 'Jurutera', '0197654321', 'siti@jkr.gov.my');
