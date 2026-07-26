-- ============================================================
-- IT Asset Management - Complete Database Schema
-- 
-- SAFE: Uses IF NOT EXISTS everywhere
--   - Fresh install: creates everything
--   - Production: adds only missing tables, zero data loss
--
-- Usage:
--   1. phpMyAdmin: Import this file
--   2. CLI: mysql -u root it_assets_management < migration.sql
--   3. Setup GUI: http://localhost/it_asset/setup/install.php
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- CORE TABLES
-- ============================================================

-- 1. Users
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `full_name` VARCHAR(100) DEFAULT NULL,
    `role` ENUM('admin','user') DEFAULT 'user',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Laptops
CREATE TABLE IF NOT EXISTS `laptops` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `asset_tag` VARCHAR(50) NOT NULL,
    `serial_number` VARCHAR(100) DEFAULT NULL,
    `brand` VARCHAR(100) DEFAULT NULL,
    `model` VARCHAR(100) DEFAULT NULL,
    `processor` VARCHAR(50) DEFAULT NULL,
    `ram` VARCHAR(20) DEFAULT NULL,
    `storage` VARCHAR(50) DEFAULT NULL,
    `storage_type` VARCHAR(20) DEFAULT 'SSD',
    `operating_system` VARCHAR(50) DEFAULT NULL,
    `status` VARCHAR(20) DEFAULT 'In Stock',
    `department` VARCHAR(50) DEFAULT NULL,
    `assigned_to` VARCHAR(100) DEFAULT NULL,
    `assigned_user_id` INT(11) DEFAULT NULL,
    `location` VARCHAR(100) DEFAULT NULL,
    `purchase_date` DATE DEFAULT NULL,
    `warranty_expiry` DATE DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Desktops
CREATE TABLE IF NOT EXISTS `desktops` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `asset_tag` VARCHAR(50) NOT NULL,
    `serial_number` VARCHAR(100) DEFAULT NULL,
    `brand` VARCHAR(100) DEFAULT NULL,
    `model` VARCHAR(100) DEFAULT NULL,
    `processor` VARCHAR(50) DEFAULT NULL,
    `ram` VARCHAR(20) DEFAULT NULL,
    `storage` VARCHAR(50) DEFAULT NULL,
    `storage_type` VARCHAR(20) DEFAULT 'SSD',
    `operating_system` VARCHAR(50) DEFAULT NULL,
    `status` VARCHAR(20) DEFAULT 'In Stock',
    `department` VARCHAR(50) DEFAULT NULL,
    `assigned_to` VARCHAR(100) DEFAULT NULL,
    `assigned_user_id` INT(11) DEFAULT NULL,
    `location` VARCHAR(100) DEFAULT NULL,
    `purchase_date` DATE DEFAULT NULL,
    `warranty_expiry` DATE DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Printers
CREATE TABLE IF NOT EXISTS `printers` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `asset_tag` VARCHAR(50) NOT NULL,
    `serial_number` VARCHAR(100) DEFAULT NULL,
    `brand` VARCHAR(100) DEFAULT NULL,
    `model` VARCHAR(100) DEFAULT NULL,
    `printer_type` VARCHAR(50) DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `department` VARCHAR(50) DEFAULT NULL,
    `assigned_to` VARCHAR(100) DEFAULT NULL,
    `assigned_user_id` INT(11) DEFAULT NULL,
    `location` VARCHAR(100) DEFAULT NULL,
    `status` VARCHAR(20) DEFAULT 'In Stock',
    `purchase_date` DATE DEFAULT NULL,
    `warranty_expiry` DATE DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Network Devices
CREATE TABLE IF NOT EXISTS `networks` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `asset_tag` VARCHAR(50) NOT NULL,
    `brand` VARCHAR(100) DEFAULT NULL,
    `model` VARCHAR(100) DEFAULT NULL,
    `device_type` VARCHAR(50) DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `mac_address` VARCHAR(17) DEFAULT NULL,
    `port_count` INT(11) DEFAULT NULL,
    `location` VARCHAR(100) DEFAULT NULL,
    `assigned_to_user_id` INT(11) DEFAULT NULL,
    `department` VARCHAR(50) DEFAULT NULL,
    `status` VARCHAR(20) DEFAULT 'In Stock',
    `purchase_date` DATE DEFAULT NULL,
    `warranty_expiry` DATE DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `firmware_version` VARCHAR(50) DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 6. AV Systems
CREATE TABLE IF NOT EXISTS `av_systems` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `asset_tag` VARCHAR(50) NOT NULL,
    `brand` VARCHAR(100) DEFAULT NULL,
    `model` VARCHAR(100) DEFAULT NULL,
    `av_type` VARCHAR(50) DEFAULT NULL,
    `screen_size` VARCHAR(20) DEFAULT NULL,
    `resolution` VARCHAR(20) DEFAULT NULL,
    `department` VARCHAR(50) DEFAULT NULL,
    `location` VARCHAR(100) DEFAULT NULL,
    `assigned_to_user_id` INT(11) DEFAULT NULL,
    `status` VARCHAR(20) DEFAULT 'In Stock',
    `purchase_date` DATE DEFAULT NULL,
    `warranty_expiry` DATE DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- NEW FEATURE TABLES
-- ============================================================

-- 7. Asset Assignments (who has what)
CREATE TABLE IF NOT EXISTS `asset_assignments` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `asset_type` ENUM('laptop','desktop','printer','network','av') NOT NULL,
    `asset_id` INT(11) NOT NULL,
    `asset_tag` VARCHAR(50) NOT NULL,
    `assigned_to` INT(11) NOT NULL,
    `assigned_by` INT(11) NOT NULL,
    `status` ENUM('pending','accepted','rejected','returned','cancelled') DEFAULT 'pending',
    `token` VARCHAR(64) DEFAULT NULL,
    `token_expires` DATETIME DEFAULT NULL,
    `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `accepted_at` TIMESTAMP NULL DEFAULT NULL,
    `returned_at` TIMESTAMP NULL DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_asset` (`asset_type`,`asset_id`),
    KEY `idx_assigned_to` (`assigned_to`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 8. Asset Acceptances (condition tracking on handover)
CREATE TABLE IF NOT EXISTS `asset_acceptances` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `assignment_id` INT(11) NOT NULL,
    `asset_type` VARCHAR(20) NOT NULL,
    `asset_id` INT(11) NOT NULL,
    `condition_screen` VARCHAR(20) DEFAULT 'Good',
    `condition_keyboard` VARCHAR(20) DEFAULT 'Good',
    `condition_body` VARCHAR(20) DEFAULT 'Good',
    `condition_ports` VARCHAR(20) DEFAULT 'Good',
    `condition_other` TEXT DEFAULT NULL,
    `accessories_received` TEXT DEFAULT NULL,
    `signature_data` LONGTEXT DEFAULT NULL,
    `accepted_by` INT(11) NOT NULL,
    `accepted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_assignment` (`assignment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 9. Asset Tracking (movement history)
CREATE TABLE IF NOT EXISTS `asset_tracking` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `asset_type` VARCHAR(20) NOT NULL,
    `asset_id` INT(11) NOT NULL,
    `asset_tag` VARCHAR(50) NOT NULL,
    `action` VARCHAR(100) NOT NULL,
    `performed_by` INT(11) DEFAULT NULL,
    `details` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_asset` (`asset_type`,`asset_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 10. Activity Logs (audit trail)
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) DEFAULT NULL,
    `action` VARCHAR(255) DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 11. Notifications
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `type` ENUM('assignment','acceptance','rejection','info') DEFAULT 'info',
    `is_read` TINYINT(1) DEFAULT 0,
    `related_type` VARCHAR(50) DEFAULT NULL,
    `related_id` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_read` (`user_id`,`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 12. Toner Management
CREATE TABLE IF NOT EXISTS `toner_management` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `printer_id` INT(11) DEFAULT NULL,
    `toner_model` VARCHAR(100) DEFAULT NULL,
    `toner_color` VARCHAR(20) DEFAULT NULL,
    `quantity` INT(11) DEFAULT 1,
    `purchase_date` DATE DEFAULT NULL,
    `expiry_date` DATE DEFAULT NULL,
    `cost` DECIMAL(10,2) DEFAULT 0.00,
    `vendor` VARCHAR(100) DEFAULT NULL,
    `status` VARCHAR(20) DEFAULT 'In Stock',
    `notes` TEXT DEFAULT NULL,
    `added_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_printer` (`printer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 13. Import Logs
CREATE TABLE IF NOT EXISTS `import_logs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `module` VARCHAR(50) DEFAULT NULL,
    `filename` VARCHAR(255) DEFAULT NULL,
    `total_records` INT(11) DEFAULT 0,
    `successful` INT(11) DEFAULT 0,
    `failed` INT(11) DEFAULT 0,
    `imported_by` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;
