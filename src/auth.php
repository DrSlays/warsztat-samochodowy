<?php
// ========================================
// ОБЩИЕ ФУНКЦИИ АУТЕНТИФИКАЦИИ
// ========================================

/**
 * Читает всех пользователей из файла.
 * Возвращает массив пользователей.
 */
function readUsers(): array {
    $file = __DIR__ . "/../data/users.jsonl";
    if (!file_exists($file)) {
        return [];
    }

    $users = [];
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $user = json_decode($line, true);
        if ($user !== null) {
            $users[] = $user;
        }
    }
    return $users;
}

/**
 * Ищет пользователя по логину.
 * Возвращает массив пользователя или null.
 */
function findUserByUsername(string $username): ?array {
    foreach (readUsers() as $user) {
        if ($user["username"] === $username) {
            return $user;
        }
    }
    return null;
}

/**
 * Добавляет нового пользователя в файл.
 * Возвращает id созданного пользователя.
 */
function addUser(string $username, string $email, string $passwordHash, string $role = "client"): int {
    $users = readUsers();
    $nextId = 1;
    foreach ($users as $u) {
        if ($u["id"] >= $nextId) {
            $nextId = $u["id"] + 1;
        }
    }

    $newUser = [
        "id"            => $nextId,
        "username"      => $username,
        "email"         => $email,
        "password_hash" => $passwordHash,
        "role"          => $role,
    ];

    $line = json_encode($newUser, JSON_UNESCAPED_UNICODE) . "\n";
    file_put_contents(__DIR__ . "/../data/users.jsonl", $line, FILE_APPEND);

    return $nextId;
}