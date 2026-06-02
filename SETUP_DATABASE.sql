-- Complete Database Setup for Numismatic Encyclopedia
-- Run this in phpMyAdmin to restore all tables

-- Create Database
CREATE DATABASE IF NOT EXISTS `user_system` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `user_system`;

-- Users Table (Main Authentication)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` VARCHAR(50) DEFAULT 'user',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Remember Login Tokens
CREATE TABLE IF NOT EXISTS `remember_logins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_email` VARCHAR(100) NOT NULL,
    `token_hash` CHAR(64) NOT NULL UNIQUE,
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_remember_user_email` (`user_email`),
    INDEX `idx_remember_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password Reset Tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_email` VARCHAR(100) NOT NULL,
    `token_hash` CHAR(64) NOT NULL UNIQUE,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_reset_user_email` (`user_email`),
    INDEX `idx_reset_expires_at` (`expires_at`),
    INDEX `idx_reset_used_at` (`used_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Coin Categories
CREATE TABLE IF NOT EXISTS `coin_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(80) NOT NULL UNIQUE,
    `name` VARCHAR(80) NOT NULL UNIQUE,
    `icon` VARCHAR(12) NOT NULL DEFAULT 'CN',
    `description` VARCHAR(255) NOT NULL DEFAULT '',
    `source_file` VARCHAR(120) DEFAULT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Coins Table
CREATE TABLE IF NOT EXISTS `coins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `name` VARCHAR(180) NOT NULL,
    `period` VARCHAR(180) NOT NULL DEFAULT '',
    `country` VARCHAR(180) NOT NULL DEFAULT '',
    `origin` VARCHAR(180) NOT NULL DEFAULT '',
    `material` VARCHAR(120) NOT NULL DEFAULT '',
    `year_label` VARCHAR(80) NOT NULL DEFAULT '',
    `estimated_value` VARCHAR(120) NOT NULL DEFAULT '',
    `description` TEXT,
    `significance` TEXT,
    `image` VARCHAR(255) NOT NULL DEFAULT '',
    `image_source` VARCHAR(255) NOT NULL DEFAULT '',
    `image_license` VARCHAR(120) NOT NULL DEFAULT '',
    `image_attribution` VARCHAR(255) NOT NULL DEFAULT '',
    `image_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `source_name` VARCHAR(180) NOT NULL DEFAULT '',
    `source_url` VARCHAR(255) NOT NULL DEFAULT '',
    `source_ref_id` VARCHAR(120) NOT NULL DEFAULT '',
    `data_quality` ENUM('verified','community','draft') NOT NULL DEFAULT 'community',
    `uniqueness_hash` CHAR(40) NOT NULL DEFAULT '',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_category_id` (`category_id`),
    INDEX `idx_name` (`name`),
    INDEX `idx_country` (`country`),
    INDEX `idx_year_label` (`year_label`),
    UNIQUE KEY `uniq_coins_fingerprint` (`uniqueness_hash`),
    CONSTRAINT `fk_coins_category` FOREIGN KEY (`category_id`) REFERENCES `coin_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Coin Source Imports
CREATE TABLE IF NOT EXISTS `coin_source_imports` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `source_file` VARCHAR(120) NOT NULL UNIQUE,
    `checksum` CHAR(32) NOT NULL DEFAULT '',
    `import_count` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contact Messages
CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(190) NOT NULL,
    `subject` VARCHAR(190) NOT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('new','read','replied','closed') NOT NULL DEFAULT 'new',
    `reply_message` TEXT DEFAULT NULL,
    `replied_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_contact_messages_status` (`status`),
    KEY `idx_contact_messages_created_at` (`created_at`),
    KEY `idx_contact_messages_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
