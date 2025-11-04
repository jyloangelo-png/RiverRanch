-- Guest Logging System Database Schema
-- Version: 1.0.0

-- Create database (if running manually)
-- CREATE DATABASE IF NOT EXISTS guest_logging_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE guest_logging_system;

-- Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `role` ENUM('Admin', 'Clerk') NOT NULL DEFAULT 'Clerk',
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_username` (`username`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guests Table
CREATE TABLE IF NOT EXISTS `guests` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `address` TEXT NOT NULL,
  `contact_number` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_name` (`full_name`),
  INDEX `idx_contact` (`contact_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Package Rates Table
CREATE TABLE IF NOT EXISTS `package_rates` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `package_name` VARCHAR(50) NOT NULL,
  `rate` DECIMAL(10,2) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bookings Table
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `guest_id` INT(11) NOT NULL,
  `package_id` INT(11) NOT NULL,
  `booking_date` DATE NOT NULL,
  `check_in_time` TIME DEFAULT NULL,
  `check_out_time` TIME DEFAULT NULL,
  `payment_method` ENUM('Cash', 'GCash', 'PayMaya') NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `reference_id` VARCHAR(100) DEFAULT NULL,
  `payment_status` ENUM('Pending', 'Paid', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `payment_date` DATETIME DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_by` INT(11) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_guest` (`guest_id`),
  INDEX `idx_package` (`package_id`),
  INDEX `idx_booking_date` (`booking_date`),
  INDEX `idx_payment_status` (`payment_status`),
  INDEX `idx_created_by` (`created_by`),
  FOREIGN KEY (`guest_id`) REFERENCES `guests`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`package_id`) REFERENCES `package_rates`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit Trail Table
CREATE TABLE IF NOT EXISTS `audit_trail` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `action` ENUM('CREATE', 'UPDATE', 'DELETE') NOT NULL,
  `table_name` VARCHAR(50) NOT NULL,
  `record_id` INT(11) NOT NULL,
  `old_values` JSON DEFAULT NULL,
  `new_values` JSON DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user` (`user_id`),
  INDEX `idx_table` (`table_name`),
  INDEX `idx_record` (`record_id`),
  INDEX `idx_created` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Access Logs Table
CREATE TABLE IF NOT EXISTS `access_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `username` VARCHAR(50) DEFAULT NULL,
  `action` VARCHAR(50) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `status` ENUM('Success', 'Failed') NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user` (`user_id`),
  INDEX `idx_username` (`username`),
  INDEX `idx_action` (`action`),
  INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Views for Reporting

-- Daily Arrivals View
CREATE OR REPLACE VIEW `v_daily_arrivals` AS
SELECT 
    b.id AS booking_id,
    b.booking_date,
    b.check_in_time,
    b.check_out_time,
    g.id AS guest_id,
    g.full_name,
    g.contact_number,
    g.address,
    p.package_name,
    b.payment_method,
    b.amount,
    b.payment_status,
    b.created_at
FROM bookings b
INNER JOIN guests g ON b.guest_id = g.id
INNER JOIN package_rates p ON b.package_id = p.id
ORDER BY b.booking_date DESC, b.check_in_time DESC;

-- Daily Collections View
CREATE OR REPLACE VIEW `v_daily_collections` AS
SELECT 
    DATE(b.payment_date) AS collection_date,
    b.payment_method,
    COUNT(b.id) AS transaction_count,
    SUM(b.amount) AS total_amount
FROM bookings b
WHERE b.payment_status = 'Paid'
AND b.payment_date IS NOT NULL
GROUP BY DATE(b.payment_date), b.payment_method
ORDER BY collection_date DESC, payment_method;

-- Booking Summary View
CREATE OR REPLACE VIEW `v_booking_summary` AS
SELECT 
    DATE(b.booking_date) AS booking_date,
    p.package_name,
    COUNT(b.id) AS booking_count,
    SUM(CASE WHEN b.payment_status = 'Paid' THEN 1 ELSE 0 END) AS paid_count,
    SUM(CASE WHEN b.payment_status = 'Paid' THEN b.amount ELSE 0 END) AS total_amount
FROM bookings b
INNER JOIN package_rates p ON b.package_id = p.id
GROUP BY DATE(b.booking_date), p.id, p.package_name
ORDER BY booking_date DESC;

-- Frequent Guests View
CREATE OR REPLACE VIEW `v_frequent_guests` AS
SELECT 
    g.id,
    g.full_name,
    g.contact_number,
    g.address,
    COUNT(b.id) AS visit_count,
    SUM(CASE WHEN b.payment_status = 'Paid' THEN b.amount ELSE 0 END) AS total_spent,
    MAX(b.booking_date) AS last_visit
FROM guests g
INNER JOIN bookings b ON g.id = b.guest_id
GROUP BY g.id, g.full_name, g.contact_number, g.address
ORDER BY visit_count DESC, total_spent DESC;

-- Guest List with Stats View
CREATE OR REPLACE VIEW `v_guest_stats` AS
SELECT 
    g.*,
    COUNT(b.id) AS total_bookings,
    MAX(b.booking_date) AS last_visit,
    SUM(CASE WHEN b.payment_status = 'Paid' THEN b.amount ELSE 0 END) AS total_spent
FROM guests g
LEFT JOIN bookings b ON g.id = b.guest_id
GROUP BY g.id;

-- Booking Details View
CREATE OR REPLACE VIEW `v_booking_details` AS
SELECT 
    b.*,
    g.full_name AS guest_name,
    g.contact_number,
    g.address AS guest_address,
    p.package_name,
    p.rate AS package_rate,
    u.full_name AS created_by_name
FROM bookings b
INNER JOIN guests g ON b.guest_id = g.id
INNER JOIN package_rates p ON b.package_id = p.id
INNER JOIN users u ON b.created_by = u.id;
