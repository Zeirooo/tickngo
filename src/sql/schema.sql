-- Tick'n Go Database Schema v3.0
-- Complete with region, payment methods, and EO support

CREATE DATABASE IF NOT EXISTS tickngo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tickngo;

-- ============================================
-- USERS TABLE
-- ============================================
DROP TABLE IF EXISTS payment_methods;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS ticket_types;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    nik VARCHAR(512) NOT NULL COMMENT 'Encrypted AES-256, 16 digits',
    phone_number VARCHAR(512) NOT NULL COMMENT 'Encrypted AES-256',
    role ENUM('user', 'eo', 'admin') NOT NULL DEFAULT 'user',
    is_verified BOOLEAN DEFAULT TRUE COMMENT 'For EO approval',
    verification_status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved' COMMENT 'EO account verification',
    eo_profile_doc VARCHAR(500) COMMENT 'Path to EO profile document',
    ktp_doc VARCHAR(500) COMMENT 'Path to EO owner KTP',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_verification (verification_status)
) ENGINE=InnoDB;

-- ============================================
-- PAYMENT_METHODS TABLE
-- ============================================
CREATE TABLE payment_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    card_type VARCHAR(50) DEFAULT 'VISA',
    card_number_masked VARCHAR(20) NOT NULL COMMENT 'e.g., ****1234',
    cardholder_name VARCHAR(255) NOT NULL,
    expiry_date VARCHAR(10) NOT NULL COMMENT 'MM/YY format',
    is_default BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB;

-- ============================================
-- EVENTS TABLE (with region)
-- ============================================
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    creator_id INT NULL COMMENT 'EO who created the event',
    title VARCHAR(255) NOT NULL,
    event_date DATETIME NOT NULL,
    venue VARCHAR(255) NOT NULL,
    region VARCHAR(100) DEFAULT 'Jakarta' COMMENT 'City/Region: Jakarta, Jogja, Bandung, etc.',
    description TEXT,
    banner_image VARCHAR(500),
    is_active BOOLEAN DEFAULT TRUE,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved' COMMENT 'Approval status for EO events',
    terms_accepted BOOLEAN DEFAULT FALSE COMMENT 'EO accepted T&C',
    terms_version VARCHAR(20) DEFAULT 'v1.0' COMMENT 'T&C version',
    sk_document VARCHAR(500) COMMENT 'Path to SK document',
    proposal_document VARCHAR(500) COMMENT 'Path to event proposal',
    responsible_ktp VARCHAR(500) COMMENT 'Path to responsible person KTP',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_event_date (event_date),
    INDEX idx_active (is_active),
    INDEX idx_status (status),
    INDEX idx_creator (creator_id),
    INDEX idx_region (region)
) ENGINE=InnoDB;

-- ============================================
-- TICKET_TYPES TABLE
-- ============================================
CREATE TABLE ticket_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    name VARCHAR(100) NOT NULL COMMENT 'e.g. Presale 1, VIP, Festival',
    price DECIMAL(15, 2) NOT NULL,
    base_price DECIMAL(15, 2) NOT NULL DEFAULT 0, -- NEW: supports DBs that require base_price
    total_quota INT NOT NULL,
    available_stock INT NOT NULL,
    locked_stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    INDEX idx_event_id (event_id),
    INDEX idx_available (available_stock)
) ENGINE=InnoDB;

-- ============================================
-- ORDERS TABLE
-- ============================================
CREATE TABLE orders (
    id CHAR(36) PRIMARY KEY COMMENT 'UUID Order ID',
    user_id INT NOT NULL,
    ticket_type_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    base_price DECIMAL(15, 2) NOT NULL COMMENT 'Base ticket price',
    platform_fee DECIMAL(15, 2) NOT NULL DEFAULT 0 COMMENT '6% platform fee',
    tax_amount DECIMAL(15, 2) NOT NULL DEFAULT 0 COMMENT '11% tax on subtotal',
    total_amount DECIMAL(15, 2) NOT NULL COMMENT 'Final total after fees and tax',
    status ENUM('PENDING', 'PAID', 'EXPIRED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    payment_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expired_at DATETIME NOT NULL COMMENT 'created_at + 10 minutes',
    qr_code_token VARCHAR(100) UNIQUE COMMENT 'Unique string for QR code',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_type_id) REFERENCES ticket_types(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_expired_at (expired_at),
    INDEX idx_qr_token (qr_code_token)
) ENGINE=InnoDB;

-- ============================================
-- SEED DATA: Users
-- Password: admin123 (bcrypt hash)
-- ============================================
INSERT INTO users (email, password_hash, full_name, nik, phone_number, role, is_verified, verification_status) VALUES
('admin@tickngo.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Admin Tick''n Go', 'ENCRYPTED_NIK_ADMIN', 'ENCRYPTED_PHONE_ADMIN', 'admin', TRUE, 'approved'),
('eo@tickngo.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Event Organizer Demo', 'ENCRYPTED_NIK_EO', 'ENCRYPTED_PHONE_EO', 'eo', TRUE, 'approved'),
('user@tickngo.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'John Doe', 'ENCRYPTED_NIK_USER', 'ENCRYPTED_PHONE_USER', 'user', TRUE, 'approved');


-- ============================================
-- MIGRATION SQL FOR EXISTING DATABASES (IDEMPOTENT)
-- Safe to run even if columns/indexes already exist.
-- ============================================

/* USERS.role enum (safe even if already correct) */
ALTER TABLE users MODIFY COLUMN role ENUM('user','eo','admin') NOT NULL DEFAULT 'user';

/* Helper pattern: check existence then conditionally ALTER */
SET @db := DATABASE();

/* users.verification_status */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'users' AND COLUMN_NAME = 'verification_status'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE users ADD COLUMN verification_status ENUM('pending','approved','rejected') DEFAULT 'approved' AFTER is_verified",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* users.eo_profile_doc */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'users' AND COLUMN_NAME = 'eo_profile_doc'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE users ADD COLUMN eo_profile_doc VARCHAR(500) AFTER verification_status",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* users.ktp_doc */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'users' AND COLUMN_NAME = 'ktp_doc'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE users ADD COLUMN ktp_doc VARCHAR(500) AFTER eo_profile_doc",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* users.idx_verification */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_verification'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE users ADD INDEX idx_verification (verification_status)",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* events.region */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'events' AND COLUMN_NAME = 'region'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE events ADD COLUMN region VARCHAR(100) DEFAULT 'Jakarta' AFTER venue",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* events.terms_accepted */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'events' AND COLUMN_NAME = 'terms_accepted'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE events ADD COLUMN terms_accepted BOOLEAN DEFAULT FALSE AFTER status",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* events.terms_version */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'events' AND COLUMN_NAME = 'terms_version'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE events ADD COLUMN terms_version VARCHAR(20) DEFAULT 'v1.0' AFTER terms_accepted",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* events.sk_document */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'events' AND COLUMN_NAME = 'sk_document'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE events ADD COLUMN sk_document VARCHAR(500) AFTER terms_version",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* events.proposal_document */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'events' AND COLUMN_NAME = 'proposal_document'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE events ADD COLUMN proposal_document VARCHAR(500) AFTER sk_document",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* events.responsible_ktp */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'events' AND COLUMN_NAME = 'responsible_ktp'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE events ADD COLUMN responsible_ktp VARCHAR(500) AFTER proposal_document",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* orders.base_price */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'base_price'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE orders ADD COLUMN base_price DECIMAL(15, 2) NOT NULL DEFAULT 0 AFTER quantity",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* orders.platform_fee */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'platform_fee'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE orders ADD COLUMN platform_fee DECIMAL(15, 2) NOT NULL DEFAULT 0 AFTER base_price",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* orders.tax_amount */
SET @exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'tax_amount'
);
SET @sql := IF(@exists = 0,
  "ALTER TABLE orders ADD COLUMN tax_amount DECIMAL(15, 2) NOT NULL DEFAULT 0 AFTER platform_fee",
  "SELECT 1"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

/* payment_methods table (already guarded) */
CREATE TABLE IF NOT EXISTS payment_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    card_type VARCHAR(50) DEFAULT 'VISA',
    card_number_masked VARCHAR(20) NOT NULL,
    cardholder_name VARCHAR(255) NOT NULL,
    expiry_date VARCHAR(10) NOT NULL,
    is_default BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;