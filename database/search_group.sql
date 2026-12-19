USE `warsztat`;

START TRANSACTION;

-- Демо-заявки: привязаны к test/admin и одна гостевая
INSERT INTO `appointments`
    (`user_id`, `name`, `email`, `phone`, `visit_date`, `description`, `status`)
VALUES
    ((SELECT `id` FROM `users` WHERE `username` = 'test'),
     'Anna Nowak', 'anna@example.com', '+48 501 100 200', '2026-12-22',
     'Wymiana klocków hamulcowych', 'new'),
    ((SELECT `id` FROM `users` WHERE `username` = 'test'),
     'Anna Nowak', 'anna@example.com', '+48 501 100 200', '2026-12-10',
     'Przegląd okresowy', 'done'),
    ((SELECT `id` FROM `users` WHERE `username` = 'admin'),
     'Piotr Zieliński', 'piotr@example.com', '+48 502 300 400', '2026-12-28',
     'Diagnostyka komputerowa', 'new'),
    (NULL,
     'Marek Gość', 'marek@example.com', '+48 503 500 600', '2026-12-15',
     'Wymiana oleju i filtra', 'cancelled'),
    ((SELECT `id` FROM `users` WHERE `username` = 'admin'),
     'Piotr Zieliński', 'piotr@example.com', '+48 502 300 400', '2027-01-05',
     'Serwis klimatyzacji', 'in_progress');


SELECT '1. Szukanie frazy "olej"' AS query_name;
SELECT `id`, `name`, `email`, `status`, `description`
FROM `appointments`
WHERE `description` LIKE '%olej%'
   OR `name` LIKE '%olej%'
   OR `email` LIKE '%olej%';


SELECT '2. Aktywne zgloszenia na najblizsze 30 dni' AS query_name;
SELECT `id`, `name`, `visit_date`, `status`
FROM `appointments`
WHERE `status` IN ('new', 'in_progress')
  AND `visit_date` BETWEEN CURDATE() AND CURDATE() + INTERVAL 30 DAY
ORDER BY `visit_date` ASC
LIMIT 10;

SELECT '3. Zgloszenia uzytkownika test' AS query_name;
SELECT a.`id`, a.`visit_date`, a.`status`, a.`description`
FROM `appointments` AS a
JOIN `users` AS u ON u.`id` = a.`user_id`
WHERE u.`username` = 'test'
ORDER BY a.`visit_date` DESC;

SELECT '4. Podsumowanie wedlug statusu' AS query_name;
SELECT `status`,
       COUNT(*) AS `total`,
       MIN(`visit_date`) AS `earliest_visit`,
       MAX(`visit_date`) AS `latest_visit`
FROM `appointments`
GROUP BY `status`
HAVING COUNT(*) >= 1
ORDER BY `total` DESC;

SELECT '5. Uzytkownicy z liczba zgloszen' AS query_name;
SELECT u.`username`,
       COUNT(a.`id`) AS `total`,
       SUM(a.`status` = 'new') AS `new_count`
FROM `users` AS u
LEFT JOIN `appointments` AS a ON a.`user_id` = u.`id`
GROUP BY u.`id`, u.`username`
HAVING COUNT(a.`id`) >= 1
ORDER BY `total` DESC, u.`username` ASC;

SELECT '6. Zgloszenia wedlug miesiaca' AS query_name;
SELECT DATE_FORMAT(`created_at`, '%Y-%m') AS `month`,
       COUNT(*) AS `total`
FROM `appointments`
GROUP BY DATE_FORMAT(`created_at`, '%Y-%m')
ORDER BY `month`;

SELECT '7a. v_appointment_details' AS query_name;
SELECT `id`, `username`, `name`, `visit_date`, `status_label`
FROM `v_appointment_details`
ORDER BY `visit_date`;

SELECT '7b. v_user_appointment_stats' AS query_name;
SELECT `username`, `role`, `total_appointments`, `new_count`, `done_count`, `last_visit_date`
FROM `v_user_appointment_stats`
ORDER BY `total_appointments` DESC;

SELECT '7c. v_appointment_status_summary' AS query_name;
SELECT * FROM `v_appointment_status_summary` ORDER BY `status`;

SELECT '7d. v_upcoming_appointments' AS query_name;
SELECT `id`, `username`, `name`, `visit_date`, `status`
FROM `v_upcoming_appointments`
ORDER BY `visit_date`;

ROLLBACK;
