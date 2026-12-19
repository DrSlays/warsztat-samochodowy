-- ============================================================
--  Baza danych: warsztat (AutoSerwis Kowalski)
--  Silnik: MySQL / MariaDB (XAMPP), kodowanie utf8mb4
--  Import: phpMyAdmin -> Import -> warsztat.sql
--          albo: mysql -u root < warsztat.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS `warsztat`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `warsztat`;

CREATE TABLE IF NOT EXISTS `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`      VARCHAR(30)  NOT NULL,
    `email`         VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role`          ENUM('client', 'admin') NOT NULL DEFAULT 'client',
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appointments` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NULL,
    `name`        VARCHAR(100) NOT NULL,
    `email`       VARCHAR(150) NOT NULL,
    `phone`       VARCHAR(25)  NOT NULL,
    `visit_date`  DATE         NOT NULL,
    `description` TEXT         NULL,
    `status`      ENUM('new', 'in_progress', 'done', 'cancelled') NOT NULL DEFAULT 'new',
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_appointments_user_id` (`user_id`),
    KEY `idx_appointments_visit_date` (`visit_date`),
    KEY `idx_appointments_status` (`status`),
    KEY `idx_appointments_created_at` (`created_at`),
    CONSTRAINT `fk_appointments_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;
