USE `warsztat`;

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
