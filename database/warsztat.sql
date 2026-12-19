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
    KEY `idx_appointments_user_created` (`user_id`, `created_at`),
    KEY `idx_appointments_visit_date` (`visit_date`),
    KEY `idx_appointments_status_visit` (`status`, `visit_date`),
    KEY `idx_appointments_created_at` (`created_at`),
    CONSTRAINT `fk_appointments_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW `v_appointment_details` AS
SELECT
    a.`id`,
    a.`user_id`,
    COALESCE(u.`username`, 'gość') AS `username`,
    u.`email` AS `user_email`,
    a.`name`,
    a.`email`,
    a.`phone`,
    a.`visit_date`,
    a.`description`,
    a.`status`,
    CASE a.`status`
        WHEN 'new'         THEN 'Nowe'
        WHEN 'in_progress' THEN 'W trakcie'
        WHEN 'done'        THEN 'Zakończone'
        WHEN 'cancelled'   THEN 'Anulowane'
        ELSE a.`status`
    END AS `status_label`,
    a.`created_at`
FROM `appointments` AS a
LEFT JOIN `users` AS u ON u.`id` = a.`user_id`;

CREATE OR REPLACE VIEW `v_user_appointment_stats` AS
SELECT
    u.`id` AS `user_id`,
    u.`username`,
    u.`email`,
    u.`role`,
    COUNT(a.`id`) AS `total_appointments`,
    COUNT(CASE WHEN a.`status` = 'new'         THEN 1 END) AS `new_count`,
    COUNT(CASE WHEN a.`status` = 'in_progress' THEN 1 END) AS `in_progress_count`,
    COUNT(CASE WHEN a.`status` = 'done'        THEN 1 END) AS `done_count`,
    COUNT(CASE WHEN a.`status` = 'cancelled'   THEN 1 END) AS `cancelled_count`,
    MAX(a.`visit_date`) AS `last_visit_date`
FROM `users` AS u
LEFT JOIN `appointments` AS a ON a.`user_id` = u.`id`
GROUP BY u.`id`, u.`username`, u.`email`, u.`role`;

CREATE OR REPLACE VIEW `v_appointment_status_summary` AS
SELECT
    a.`status`,
    COUNT(*) AS `total`,
    MIN(a.`visit_date`) AS `earliest_visit`,
    MAX(a.`visit_date`) AS `latest_visit`
FROM `appointments` AS a
GROUP BY a.`status`;

CREATE OR REPLACE VIEW `v_upcoming_appointments` AS
SELECT
    a.`id`,
    a.`user_id`,
    COALESCE(u.`username`, 'gość') AS `username`,
    a.`name`,
    a.`email`,
    a.`phone`,
    a.`visit_date`,
    a.`status`,
    a.`description`
FROM `appointments` AS a
LEFT JOIN `users` AS u ON u.`id` = a.`user_id`
WHERE a.`visit_date` >= CURDATE()
  AND a.`status` IN ('new', 'in_progress');
