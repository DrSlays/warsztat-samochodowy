USE `warsztat`;

ALTER TABLE `appointments`
    ADD COLUMN `user_id` INT UNSIGNED NULL AFTER `id`,
    ADD KEY `idx_appointments_user_id` (`user_id`),
    ADD CONSTRAINT `fk_appointments_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE;
