-- =============================================================
-- Secure Web Login System — Database Schema
-- Database: secure_login_system
-- Engine: MySQL / MariaDB (XAMPP compatible)
-- =============================================================

CREATE DATABASE IF NOT EXISTS `secure_login_system`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `secure_login_system`;

-- =============================================================
-- users
-- Stores login credentials, face dataset reference, and typing baseline.
-- user_id  = the student/login number shown on the login form
-- id       = auto-increment PK used internally for all foreign keys
-- =============================================================

CREATE TABLE IF NOT EXISTS `users` (
    `id`                INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `user_id`           VARCHAR(50)     NOT NULL,               -- e.g. "1003", shown on login form
    `name`              VARCHAR(100)    NOT NULL DEFAULT '',
    `email`             VARCHAR(150)    NOT NULL DEFAULT '',
    `password`          VARCHAR(255)    NOT NULL,               -- bcrypt hash
    `failed_attempts`   TINYINT         NOT NULL DEFAULT 0,
    `lock_until`        DATETIME                 DEFAULT NULL,

    -- Keystroke dynamics baseline (set by train_typing.php)
    `dwell_min`         FLOAT                    DEFAULT NULL,
    `dwell_max`         FLOAT                    DEFAULT NULL,
    `flight_min`        FLOAT                    DEFAULT NULL,
    `flight_max`        FLOAT                    DEFAULT NULL,
    `speed_min`         FLOAT                    DEFAULT NULL,
    `speed_max`         FLOAT                    DEFAULT NULL,
    `behaviour_trained` TINYINT(1)      NOT NULL DEFAULT 0,
    `last_trained_at`   DATETIME                 DEFAULT NULL,

    `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =============================================================
-- sessions
-- Tracks active login sessions.  is_active = 0 means terminated.
-- =============================================================

CREATE TABLE IF NOT EXISTS `sessions` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED  NOT NULL,
    `session_id` VARCHAR(128)  NOT NULL,
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_user_active` (`user_id`, `is_active`),
    KEY `idx_session_id`  (`session_id`),
    CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =============================================================
-- security_logs
-- Audit log for all notable security events (login, lockout, anomaly, etc.)
-- =============================================================

CREATE TABLE IF NOT EXISTS `security_logs` (
    `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED           DEFAULT NULL,
    `event`       VARCHAR(100)  NOT NULL,
    `details`     TEXT                   DEFAULT NULL,
    `severity`    ENUM('LOW','MEDIUM','HIGH') NOT NULL DEFAULT 'MEDIUM',
    `ip_address`  VARCHAR(45)            DEFAULT NULL,
    `user_agent`  TEXT                   DEFAULT NULL,
    `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_security_user`  (`user_id`),
    KEY `idx_security_event` (`event`),
    CONSTRAINT `fk_security_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =============================================================
-- behaviour_logs
-- One row per keystroke analysis cycle run by behaviour.php
-- =============================================================

CREATE TABLE IF NOT EXISTS `behaviour_logs` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`         INT UNSIGNED  NOT NULL,
    `typing_speed`    FLOAT                  DEFAULT NULL,
    `avg_flight_time` FLOAT                  DEFAULT NULL,
    `avg_dwell_time`  FLOAT                  DEFAULT NULL,
    `error_rate`      FLOAT                  DEFAULT NULL,
    `is_anomaly`      TINYINT(1)   NOT NULL  DEFAULT 0,
    `mode`            ENUM('DETECT','TRAIN') NOT NULL DEFAULT 'DETECT',
    `reason`          VARCHAR(255)           DEFAULT 'NORMAL',
    `created_at`      DATETIME     NOT NULL  DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_behaviour_user`    (`user_id`),
    KEY `idx_behaviour_anomaly` (`is_anomaly`),
    CONSTRAINT `fk_behaviour_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =============================================================
-- alerts
-- Stores Telegram alert messages that were sent (or attempted).
-- =============================================================

CREATE TABLE IF NOT EXISTS `alerts` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED           DEFAULT NULL,
    `alert_type` VARCHAR(50)   NOT NULL DEFAULT 'ANOMALY',
    `message`    TEXT          NOT NULL,
    `sent_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_alerts_user` (`user_id`),
    CONSTRAINT `fk_alerts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =============================================================
-- Sample test user (password: "Test@1234")
-- Run this ONCE to create a test account.
-- Generate your own hash with: php -r "echo password_hash('Test@1234', PASSWORD_DEFAULT);"
-- =============================================================

-- INSERT INTO `users` (`user_id`, `name`, `email`, `password`)
-- VALUES ('1003', 'Test User', 'test@example.com',
--         '$2y$10$examplehashreplacethiswithrealone000000000000000000000000');
