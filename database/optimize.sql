-- ============================================================
--  ОПТИМИЗАЦИЯ БАЗЫ warsztat (MySQL / MariaDB)
--  Скрипт безопасно запускать повторно (IF NOT EXISTS / IF EXISTS).
--  Выполнение: mysql -u root < database/optimize.sql
-- ============================================================

USE `warsztat`;

-- ------------------------------------------------------------
-- 1. Составные индексы под реальные запросы приложения
-- ------------------------------------------------------------
-- Панель пользователя:
--   WHERE user_id = ? ORDER BY created_at DESC
-- Составной индекс (user_id, created_at) позволяет MySQL сразу
-- читать строки пользователя в нужном порядке (без filesort).
ALTER TABLE `appointments`
    ADD INDEX IF NOT EXISTS `idx_appointments_user_created` (`user_id`, `created_at`);

-- Будущие активные заявки и сводка по статусам:
--   WHERE status IN ('new', 'in_progress') AND visit_date >= CURDATE()
--   GROUP BY status
-- Индекс (status, visit_date) покрывает оба условия и группировку по статусу.
ALTER TABLE `appointments`
    ADD INDEX IF NOT EXISTS `idx_appointments_status_visit` (`status`, `visit_date`);

-- ------------------------------------------------------------
-- 2. Удаляем избыточные одиночные индексы
-- ------------------------------------------------------------
-- idx_appointments_user_id   полностью покрывается левым префиксом
--                            idx_appointments_user_created (user_id, ...);
-- idx_appointments_status    покрывается левым префиксом
--                            idx_appointments_status_visit (status, ...).
-- Внешний ключ fk_appointments_user продолжает работать через
-- составной индекс idx_appointments_user_created.
-- Меньше индексов — быстрее INSERT/UPDATE/DELETE и меньше размер БД.
ALTER TABLE `appointments`
    DROP INDEX IF EXISTS `idx_appointments_user_id`,
    DROP INDEX IF EXISTS `idx_appointments_status`;

-- ------------------------------------------------------------
-- 3. Обновление статистики оптимизатора
-- ------------------------------------------------------------
-- ANALYZE TABLE заново рассчитывает распределение данных в индексах,
-- чтобы оптимизатор выбирал правильные индексы и порядок соединения.
ANALYZE TABLE `users`, `appointments`;

-- ------------------------------------------------------------
-- 4. Дефрагментация таблиц InnoDB
-- ------------------------------------------------------------
-- OPTIMIZE TABLE для InnoDB пересобирает таблицу и индексы,
-- освобождая место после удалений и обновлений (аналог rebuild).
-- На большой рабочей БД выполнять в окно обслуживания.
OPTIMIZE TABLE `users`, `appointments`;
