-- Oliy Ta'lim - Elektron Xizmatlar Portali
-- phpMyAdmin orqali import qilish uchun SQL schema

CREATE DATABASE IF NOT EXISTS `oliy_talim_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `oliy_talim_db`;

CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(60) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `services` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(160) NOT NULL,
    `slug` VARCHAR(160) NOT NULL,
    `category` VARCHAR(60) NOT NULL DEFAULT 'Hujjatlar',
    `icon` VARCHAR(60) NOT NULL DEFAULT 'fa-file-lines',
    `short_desc` VARCHAR(280) NOT NULL,
    `full_desc` TEXT NOT NULL,
    `required_docs` TEXT NULL,
    `processing_time` VARCHAR(80) NOT NULL DEFAULT '1 ish kuni',
    `fee_info` VARCHAR(80) NOT NULL DEFAULT 'Bepul',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_service_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_requests` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `reference_code` VARCHAR(32) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `student_id` VARCHAR(40) NOT NULL DEFAULT '',
    `group_name` VARCHAR(40) NOT NULL DEFAULT '',
    `phone` VARCHAR(32) NOT NULL,
    `email` VARCHAR(150) NOT NULL DEFAULT '',
    `service_id` INT UNSIGNED NOT NULL,
    `service_name` VARCHAR(160) NOT NULL,
    `message` TEXT NULL,
    `status` ENUM('yangi','jarayonda','bajarildi','rad_etildi') NOT NULL DEFAULT 'yangi',
    `admin_note` TEXT NULL,
    `active_duplicate_key` VARCHAR(80) NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_reference_code` (`reference_code`),
    UNIQUE KEY `uniq_active_phone_service` (`active_duplicate_key`),
    KEY `idx_requests_status` (`status`),
    KEY `idx_requests_service_id` (`service_id`),
    CONSTRAINT `fk_requests_service`
        FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `news` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(200) NOT NULL,
    `category` VARCHAR(40) NOT NULL DEFAULT 'E\'LON',
    `excerpt` TEXT NOT NULL,
    `content` TEXT NOT NULL,
    `published_at` DATE NOT NULL,
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_news_published` (`is_published`, `published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `schedules` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_name` VARCHAR(40) NOT NULL,
    `day_of_week` ENUM('Dushanba','Seshanba','Chorshanba','Payshanba','Juma','Shanba') NOT NULL,
    `lesson_pair` TINYINT UNSIGNED NOT NULL,
    `time_range` VARCHAR(32) NOT NULL,
    `subject_name` VARCHAR(160) NOT NULL,
    `teacher_name` VARCHAR(120) NOT NULL DEFAULT '',
    `room` VARCHAR(40) NOT NULL DEFAULT '',
    PRIMARY KEY (`id`),
    KEY `idx_schedule_group` (`group_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `library_books` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(200) NOT NULL,
    `author` VARCHAR(150) NOT NULL,
    `category` VARCHAR(80) NOT NULL,
    `pub_year` SMALLINT UNSIGNED NOT NULL DEFAULT 2025,
    `pages` INT UNSIGNED NOT NULL DEFAULT 120,
    `file_format` VARCHAR(12) NOT NULL DEFAULT 'PDF',
    `description` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `academic_results` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_code` VARCHAR(32) NOT NULL,
    `student_name` VARCHAR(150) NOT NULL,
    `group_name` VARCHAR(40) NOT NULL,
    `semester` VARCHAR(40) NOT NULL,
    `subject_name` VARCHAR(160) NOT NULL,
    `credits` TINYINT UNSIGNED NOT NULL DEFAULT 4,
    `score` TINYINT UNSIGNED NOT NULL,
    `grade_label` VARCHAR(12) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_results_student` (`student_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
    `setting_key` VARCHAR(80) NOT NULL,
    `setting_value` TEXT NOT NULL,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Eslatma: Ilk bor sahifa ochilganda config/database.php barcha boshlang'ich
-- xizmatlar, yangiliklar, dars jadvali, kutubxona kitoblari va admin hisobini
-- avtomatik yaratadi.
