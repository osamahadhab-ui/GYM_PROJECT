-- =====================================================
-- جم السلام — Database schema (the ONLY place tables are defined)
--
-- Import:  phpMyAdmin → Import → schema.sql
--     or:  mysql -u root < database/schema.sql
-- Optional demo content afterwards: database/seed.sql
--
-- WARNING: importing this file drops and recreates every table.
-- =====================================================

CREATE DATABASE IF NOT EXISTS gym_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gym_db;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS support_tickets;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS Sales;
DROP TABLE IF EXISTS Progress;
DROP TABLE IF EXISTS nutrition_plans;
DROP TABLE IF EXISTS WorkoutPlans;
DROP TABLE IF EXISTS Products;
DROP TABLE IF EXISTS Admin;
DROP TABLE IF EXISTS system_settings;
DROP TABLE IF EXISTS members;          -- old duplicate of subscribers (no longer used)
DROP TABLE IF EXISTS subscribers;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- Subscribers (members who register from the website)
-- Goals are the same three values everywhere:
--   fitness = لياقة, bulking = تضخيم, shredding = تنشيف
-- -----------------------------------------------------
CREATE TABLE subscribers (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    full_name          VARCHAR(250) NOT NULL,
    username           VARCHAR(50)  NOT NULL UNIQUE,
    password           VARCHAR(255) NOT NULL,              -- password_hash()
    age                TINYINT UNSIGNED NULL,
    gender             ENUM('m', 'f') NULL,
    height_cm          DECIMAL(5,1) NULL,
    phone              VARCHAR(20)  NOT NULL DEFAULT '',
    country            VARCHAR(50)  NOT NULL DEFAULT '',
    subscription_type  ENUM('fitness', 'bulking', 'shredding') NOT NULL,
    subscription_start DATE NOT NULL,
    subscription_end   DATE NOT NULL,
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_subscription_end (subscription_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Admin = the coach (login + public profile shown on Coach.php)
-- -----------------------------------------------------
CREATE TABLE Admin (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    username             VARCHAR(50)  NOT NULL UNIQUE,
    password             VARCHAR(255) NOT NULL,            -- password_hash()
    must_change_password TINYINT(1)   NOT NULL DEFAULT 1,  -- forces a change after first login
    name                 VARCHAR(100) NOT NULL,
    bio                  TEXT,
    history              TEXT,
    created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Global settings (single row, id = 1)
-- -----------------------------------------------------
CREATE TABLE system_settings (
    id                   TINYINT PRIMARY KEY DEFAULT 1,
    registration_enabled TINYINT(1) NOT NULL DEFAULT 1,
    store_maintenance    TINYINT(1) NOT NULL DEFAULT 0,
    currency             ENUM('IQD', 'USD') NOT NULL DEFAULT 'IQD'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Weekly workout schedule per subscription type
-- day_of_week uses ISO-8601 numbers: 1 = Monday … 7 = Sunday (PHP date('N'))
-- -----------------------------------------------------
CREATE TABLE WorkoutPlans (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    subscription_type ENUM('fitness', 'bulking', 'shredding') NOT NULL,
    day_of_week       TINYINT UNSIGNED NOT NULL,
    muscle_group      VARCHAR(30)  NOT NULL,               -- key from MUSCLES in includes/functions.php
    exercise_name     VARCHAR(100) NOT NULL,
    sets_reps         VARCHAR(100) NOT NULL,               -- e.g. "4 جولات × 12 تكرار"
    video_url         VARCHAR(255) NULL,                   -- YouTube link, embedded on Training.php
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type_day (subscription_type, day_of_week),
    CONSTRAINT chk_workout_day CHECK (day_of_week BETWEEN 1 AND 7)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Meals per subscription type (day_of_week NULL = every day)
-- -----------------------------------------------------
CREATE TABLE nutrition_plans (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    plan_type   ENUM('fitness', 'bulking', 'shredding') NOT NULL,
    day_of_week TINYINT UNSIGNED NULL,
    meal_name   VARCHAR(100) NOT NULL,
    details     TEXT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type_day (plan_type, day_of_week)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Body measurements (Level.php + weight chart)
-- -----------------------------------------------------
CREATE TABLE Progress (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id   INT NOT NULL,
    weight    DECIMAL(5,2) NOT NULL,
    body_fat  DECIMAL(4,1) NULL,
    waistline DECIMAL(5,1) NULL,
    log_date  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_date (user_id, log_date),
    FOREIGN KEY (user_id) REFERENCES subscribers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Store
-- -----------------------------------------------------
CREATE TABLE Products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    category    ENUM('supplements', 'equipment', 'clothing') NOT NULL DEFAULT 'supplements',
    price       DECIMAL(10,2) NOT NULL,
    stock       INT UNSIGNED  NOT NULL DEFAULT 0,
    description TEXT,
    image_url   VARCHAR(500) NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders. Stock is reserved when the order is placed and returned if it is cancelled.
-- customer_name / product_name are snapshots so history survives deletions.
CREATE TABLE Sales (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NULL,
    product_id       INT NULL,
    customer_name    VARCHAR(250)  NOT NULL,
    product_name     VARCHAR(100)  NOT NULL,
    unit_price       DECIMAL(10,2) NOT NULL,
    quantity         INT UNSIGNED  NOT NULL DEFAULT 1,
    total_price      DECIMAL(10,2) NOT NULL,
    shipping_address VARCHAR(200)  NOT NULL,
    phone            VARCHAR(20)   NOT NULL,
    order_status     ENUM('pending', 'confirmed', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
    order_date       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (order_status),
    FOREIGN KEY (user_id)    REFERENCES subscribers (id) ON DELETE SET NULL,
    FOREIGN KEY (product_id) REFERENCES Products (id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Coach reviews (one review per subscriber; re-submitting updates it)
-- -----------------------------------------------------
CREATE TABLE reviews (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL UNIQUE,
    rating     TINYINT UNSIGNED NOT NULL,
    comment    TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
    FOREIGN KEY (user_id) REFERENCES subscribers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Support tickets (Support.php → admin/Tickets.php)
-- -----------------------------------------------------
CREATE TABLE support_tickets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    subject     VARCHAR(150) NOT NULL,
    details     TEXT NOT NULL,
    status      ENUM('open', 'answered', 'closed') NOT NULL DEFAULT 'open',
    admin_reply TEXT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    replied_at  TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_status (status),
    FOREIGN KEY (user_id) REFERENCES subscribers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Required initial data
-- -----------------------------------------------------
INSERT INTO system_settings (id) VALUES (1);

-- Initial coach account: username "admin", password "admin123".
-- Only the hash is stored; the system forces a password change at first login.
INSERT INTO Admin (username, password, must_change_password, name, bio, history) VALUES (
    'admin',
    '$2y$10$btVx9vbZh8SJkORaDCuxSOJ.PY9Y7jNzjmlhHTTU3dSooAAFyxq7m',
    1,
    'الكابتن أحمد علي',
    'خبير في كمال الأجسام والتغذية الرياضية بخبرة تزيد على 10 سنوات. حاصل على شهادات دولية NASM. هدفه مساعدتك للوصول لأفضل نسخة من نفسك.',
    'درّب في عدة أندية دولية ومحلية، وأشرف على تحويل أجسام أكثر من 500 مشترك.'
);
