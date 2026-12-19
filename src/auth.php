<?php

require_once __DIR__ . "/db.php";

/**
 * Читает всех пользователей из базы данных.
 * Возвращает массив пользователей.
 */
function readUsers(): array {
    $stmt = getDb()->query("SELECT id, username, email, password_hash, role, created_at FROM users ORDER BY id");
    return $stmt->fetchAll();
}

/**
 * Ищет пользователя по логину (без учёта регистра).
 * Возвращает массив пользователя или null.
 */
function findUserByUsername(string $username): ?array {
    $stmt = getDb()->prepare(
        "SELECT id, username, email, password_hash, role, created_at
         FROM users
         WHERE username = ?
         LIMIT 1"
    );
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    return $user === false ? null : $user;
}

/**
 * Ищет пользователя по e-mail (без учёта регистра).
 * Возвращает массив пользователя или null.
 */
function findUserByEmail(string $email): ?array {
    $stmt = getDb()->prepare(
        "SELECT id, username, email, password_hash, role, created_at
         FROM users
         WHERE email = ?
         LIMIT 1"
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    return $user === false ? null : $user;
}

/**
 * Добавляет нового пользователя в базу данных.
 * Возвращает id созданного пользователя.
 * Бросает RuntimeException, если не удалось сохранить данные
 * или логин/e-mail уже заняты.
 */
function addUser(string $username, string $email, string $passwordHash, string $role = "client"): int {
    $allowedRoles = ["client", "admin"];
    if (!in_array($role, $allowedRoles, true)) {
        $role = "client";
    }

    try {
        $stmt = getDb()->prepare(
            "INSERT INTO users (username, email, password_hash, role)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$username, $email, $passwordHash, $role]);

        return (int)getDb()->lastInsertId();
    } catch (PDOException $e) {

        if ($e->getCode() === "23000") {
            if (stripos($e->getMessage(), "username") !== false) {
                throw new RuntimeException("Ta nazwa użytkownika jest już zajęta.");
            }
            if (stripos($e->getMessage(), "email") !== false) {
                throw new RuntimeException("Ten adres e-mail jest już używany.");
            }
            throw new RuntimeException("Konto z takimi danymi już istnieje.");
        }

        error_log("DB addUser error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się zapisać użytkownika. Spróbuj ponownie.");
    }
}
