USE `warsztat`;

START TRANSACTION;

-- 1. INSERT
INSERT INTO `appointments`
    (`user_id`, `name`, `email`, `phone`, `visit_date`, `description`, `status`)
VALUES
    (
        (SELECT `id` FROM `users` WHERE `username` = 'test'),
        'Test Transakcyjny',
        'test@example.com',
        '+48 111 222 333',
        '2026-12-31',
        'DEMO: wymiana oleju',
        'new'
    );

SET @demo_id = LAST_INSERT_ID();

-- 2. UPDATE
UPDATE `appointments`
SET `status` = 'in_progress'
WHERE `id` = @demo_id;

-- 3. UPDATE с JOIN
UPDATE `appointments` AS a
JOIN `users` AS u ON u.`id` = a.`user_id`
SET a.`email` = u.`email`
WHERE a.`id` = @demo_id;

-- 4. DELETE
DELETE FROM `appointments`
WHERE `id` = @demo_id;


SELECT COUNT(*) AS demo_rows_left
FROM `appointments`
WHERE `description` = 'DEMO: wymiana oleju';

ROLLBACK;

-- ------------------------------------------------------------
--  ПОЛЕЗНЫЕ ЗАПРОСЫ ДЛЯ ПРИЛОЖЕНИЯ (для справки)
-- ------------------------------------------------------------

-- Все заявки конкретного пользователя (JOIN не нужен, есть user_id)
-- SELECT * FROM appointments WHERE user_id = ? ORDER BY created_at DESC;

-- Заявки вместе с логином пользователя (LEFT JOIN — гости тоже попадут)
-- SELECT a.id, a.name, a.visit_date, a.status, u.username
-- FROM appointments AS a
-- LEFT JOIN users AS u ON u.id = a.user_id
-- ORDER BY a.created_at DESC;

-- Смена статуса заявки
-- UPDATE appointments SET status = 'done' WHERE id = ?;

-- Удаление отменённых заявок старше 30 дней
-- DELETE FROM appointments
-- WHERE status = 'cancelled' AND created_at < (NOW() - INTERVAL 30 DAY);

-- Количество заявок у каждого пользователя (агрегация + LEFT JOIN)
-- SELECT u.username, COUNT(a.id) AS total
-- FROM users AS u
-- LEFT JOIN appointments AS a ON a.user_id = u.id
-- GROUP BY u.id, u.username
-- ORDER BY total DESC;
