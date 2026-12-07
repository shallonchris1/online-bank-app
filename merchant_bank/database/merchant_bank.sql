-- Run this script in phpMyAdmin with the merchant_bank database selected.
USE `merchant_bank`;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `first_name` VARCHAR(50) NOT NULL,
    `last_name` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(20),
    `address` TEXT,
    `city` VARCHAR(50),
    `state` VARCHAR(50),
    `zip` VARCHAR(20),
    `country` VARCHAR(50),
    `date_of_birth` DATE,
    `occupation` VARCHAR(100),
    `employee_id` VARCHAR(50) UNIQUE,
    `account_type` VARCHAR(50) DEFAULT 'Premium Checking',
    `account_number` VARCHAR(20) UNIQUE NOT NULL,
    `balance` DECIMAL(15,2) DEFAULT 0.00,
    `savings_balance` DECIMAL(15,2) DEFAULT 0.00,
    `rewards_points` INT DEFAULT 0,
    `profile_picture` VARCHAR(255),
    `bio` TEXT,
    `joined_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `last_login` DATETIME,
    `status` ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    `pin_code` VARCHAR(4) DEFAULT '2233',
    `username` VARCHAR(100),
    `transfer_restricted` BOOLEAN NOT NULL DEFAULT FALSE,
    `site_data` LONGTEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cards` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `card_type` VARCHAR(50) NOT NULL,
    `card_number` VARCHAR(20) UNIQUE NOT NULL,
    `last_four` VARCHAR(4) NOT NULL,
    `expiry_date` VARCHAR(10) NOT NULL,
    `cvv` VARCHAR(4) NOT NULL,
    `card_holder` VARCHAR(100) NOT NULL,
    `card_brand` VARCHAR(20) NOT NULL,
    `card_color` VARCHAR(20) DEFAULT '#1a5c9e',
    `credit_limit` DECIMAL(15,2) DEFAULT 0.00,
    `balance` DECIMAL(15,2) DEFAULT 0.00,
    `available` DECIMAL(15,2) DEFAULT 0.00,
    `is_primary` BOOLEAN DEFAULT FALSE,
    `status` ENUM('active', 'frozen', 'expired', 'pending') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `transaction_type` ENUM('deposit', 'transfer', 'withdrawal', 'payment', 'exchange') NOT NULL,
    `description` TEXT NOT NULL,
    `category` VARCHAR(50),
    `amount` DECIMAL(15,2) NOT NULL,
    `balance_after` DECIMAL(15,2) NOT NULL,
    `currency` VARCHAR(10) DEFAULT 'USD',
    `status` ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    `reference` VARCHAR(100) UNIQUE,
    `recipient` VARCHAR(100),
    `recipient_account` VARCHAR(50),
    `recipient_bank` VARCHAR(100),
    `recipient_swift` VARCHAR(20),
    `transaction_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `investments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `investment_name` VARCHAR(100) NOT NULL,
    `amount_invested` DECIMAL(15,2) NOT NULL,
    `current_value` DECIMAL(15,2) NOT NULL,
    `expected_return` DECIMAL(5,2) NOT NULL,
    `purchase_date` DATE NOT NULL,
    `status` ENUM('active', 'matured', 'cancelled') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contributions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `project_id` INT NOT NULL,
    `project_title` VARCHAR(100) NOT NULL,
    `contributor_name` VARCHAR(100) NOT NULL,
    `contributor_email` VARCHAR(100) NOT NULL,
    `amount` DECIMAL(15,2) NOT NULL,
    `message` TEXT,
    `is_anonymous` BOOLEAN DEFAULT FALSE,
    `status` ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    `contribution_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `imf_projects` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(100) NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `description` TEXT NOT NULL,
    `goal_amount` DECIMAL(15,2) NOT NULL,
    `raised_amount` DECIMAL(15,2) DEFAULT 0.00,
    `donors_count` INT DEFAULT 0,
    `status` ENUM('active', 'coming_soon', 'completed') DEFAULT 'active',
    `image` VARCHAR(50) DEFAULT 'default',
    `location` VARCHAR(100),
    `sdg` VARCHAR(20),
    `impact` VARCHAR(100),
    `start_date` DATE,
    `end_date` DATE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exchange_rates` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `currency_code` VARCHAR(10) UNIQUE NOT NULL,
    `currency_name` VARCHAR(50) NOT NULL,
    `currency_flag` VARCHAR(10) DEFAULT '🌍',
    `rate` DECIMAL(15,6) NOT NULL,
    `base_currency` VARCHAR(10) DEFAULT 'USD',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_migrations` (
    `migration_key` VARCHAR(100) PRIMARY KEY,
    `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
