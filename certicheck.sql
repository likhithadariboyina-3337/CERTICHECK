-- CertiCheck – Digital Certificate Verification Portal
-- MySQL Database Schema & Initial Seed

CREATE DATABASE IF NOT EXISTS `certicheck`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `certicheck`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `organization` VARCHAR(160) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `status` ENUM('active', 'disabled') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(80) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `certificates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `certificate_id` VARCHAR(64) NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `holder_name` VARCHAR(150) NOT NULL,
  `holder_email` VARCHAR(160) DEFAULT NULL,
  `course_title` VARCHAR(200) NOT NULL,
  `issuer_name` VARCHAR(160) NOT NULL DEFAULT 'CertiCheck Verified Academy',
  `issue_date` DATE NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `file_original_name` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `uploaded_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_certificates_code` (`certificate_id`),
  KEY `idx_certificates_status` (`status`),
  KEY `idx_certificates_user` (`user_id`),
  CONSTRAINT `fk_certificates_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_certificates_admin` FOREIGN KEY (`uploaded_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `verification_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `certificate_code` VARCHAR(64) NOT NULL,
  `certificate_ref_id` INT UNSIGNED DEFAULT NULL,
  `result_status` ENUM('valid', 'pending', 'rejected', 'invalid') NOT NULL,
  `verification_method` ENUM('id', 'qr') NOT NULL DEFAULT 'id',
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `verified_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_verifications_code` (`certificate_code`),
  KEY `idx_verifications_date` (`verified_at`),
  CONSTRAINT `fk_verifications_cert` FOREIGN KEY (`certificate_ref_id`) REFERENCES `certificates`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default Administrator (Password: Admin@123)
INSERT INTO `admins` (`full_name`, `username`, `email`, `password_hash`)
VALUES ('System Administrator', 'admin', 'admin@certicheck.local', '$2y$10$zPaLuyv6iL.H5rOCkDNZAeBLbytKmsg74El8WB9PnkYR1G4NVa3pS')
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);

-- Sample User (Password: User@123)
INSERT INTO `users` (`full_name`, `email`, `organization`, `password_hash`, `status`)
VALUES ('Alex Morgan', 'alex.morgan@certicheck.local', 'Northbridge Institute', '$2y$10$eyNpv83pr3uNAuM8i4iJ/ePEHgMHQva9s//JwVxJ4UqVpjHPpMuwW', 'active')
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);

-- Sample Certificates across all three stored states (approved, pending, rejected)
INSERT INTO `certificates` (`certificate_id`, `user_id`, `holder_name`, `holder_email`, `course_title`, `issuer_name`, `issue_date`, `status`, `remarks`, `uploaded_by`)
SELECT 'CC-2026-1042', u.id, 'Alex Morgan', 'alex.morgan@certicheck.local', 'Full-Stack Web Engineering', 'CertiCheck Verified Academy', '2026-08-15', 'approved', 'Verified against institutional registry.', a.id
FROM `users` u CROSS JOIN `admins` a
WHERE u.email = 'alex.morgan@certicheck.local' AND a.username = 'admin'
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`);

INSERT INTO `certificates` (`certificate_id`, `user_id`, `holder_name`, `holder_email`, `course_title`, `issuer_name`, `issue_date`, `status`, `remarks`, `uploaded_by`)
SELECT 'CC-2026-1043', u.id, 'Alex Morgan', 'alex.morgan@certicheck.local', 'Cloud Security Fundamentals', 'CertiCheck Verified Academy', '2026-10-02', 'pending', 'Awaiting final registrar confirmation.', a.id
FROM `users` u CROSS JOIN `admins` a
WHERE u.email = 'alex.morgan@certicheck.local' AND a.username = 'admin'
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`);

INSERT INTO `certificates` (`certificate_id`, `user_id`, `holder_name`, `holder_email`, `course_title`, `issuer_name`, `issue_date`, `status`, `remarks`, `uploaded_by`)
SELECT 'CC-2026-1044', NULL, 'Jordan Taylor', 'jordan.taylor@example.com', 'Data Analytics Professional', 'CertiCheck Verified Academy', '2026-06-20', 'rejected', 'Submitted document did not match official transcript.', a.id
FROM `admins` a
WHERE a.username = 'admin'
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`);
