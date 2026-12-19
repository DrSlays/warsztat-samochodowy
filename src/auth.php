<?php
// ========================================
// ОБЩИЕ ФУНКЦИИ АУТЕНТИФИКАЦИИ
// ========================================

/**
 * Разбирает одну строку файла пользователей в массив записей.
 * Поддерживает и нормальные строки JSONL, и склеенные объекты
 * вида {"id":1,...}{"id":2,...} (на случай старых данных).
 */
function parseUserLine(string $line): array {
    $line = trim($line);
    if ($line === "") {
        return [];
    }

    $decoded = json_decode($line, true);
    if (is_array($decoded) && isset($decoded["id"], $decoded["username"])) {
        return [$decoded];
    }

    // Если в строке склеено несколько JSON-объектов — разделяем их
    $parts = preg_split('/}(?=\s*{)/', $line);
    if ($parts === false || count($parts) < 2) {
        return [];
    }

    $users = [];
    foreach ($parts as $index => $part) {
        $piece = $index < count($parts) - 1 ? $part . "}" : $part;
        $user = json_decode(trim($piece), true);
        if (is_array($user) && isset($user["id"], $user["username"])) {
            $users[] = $user;
        }
    }
    return $users;
}

/**
 * Читает всех пользователей из файла.
 * Возвращает массив пользователей.
 */
function readUsers(): array {
    $file = __DIR__ . "/../data/users.jsonl";
    if (!is_file($file)) {
        return [];
    }

    $handle = @fopen($file, "rb");
    if ($handle === false) {
        return [];
    }

    $users = [];

    // LOCK_SH — не даём читать файл, пока в него идёт запись
    if (flock($handle, LOCK_SH)) {
        while (($line = fgets($handle)) !== false) {
            foreach (parseUserLine($line) as $user) {
                $users[] = $user;
            }
        }
        flock($handle, LOCK_UN);
    }

    fclose($handle);
    return $users;
}

/**
 * Ищет пользователя по логину (без учёта регистра).
 * Возвращает массив пользователя или null.
 */
function findUserByUsername(string $username): ?array {
    foreach (readUsers() as $user) {
        if (strcasecmp($user["username"], $username) === 0) {
            return $user;
        }
    }
    return null;
}

/**
 * Ищет пользователя по e-mail (без учёта регистра).
 * Возвращает массив пользователя или null.
 */
function findUserByEmail(string $email): ?array {
    foreach (readUsers() as $user) {
        if (isset($user["email"]) && strcasecmp($user["email"], $email) === 0) {
            return $user;
        }
    }
    return null;
}

/**
 * Добавляет нового пользователя в файл.
 * Возвращает id созданного пользователя.
 * Бросает RuntimeException, если не удалось сохранить данные
 * или логин/e-mail уже заняты.
 */
function addUser(string $username, string $email, string $passwordHash, string $role = "client"): int {
    $file = __DIR__ . "/../data/users.jsonl";
    $dir  = dirname($file);

    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException("Nie udało się utworzyć katalogu danych.");
    }

    // "c+b" — открыть на чтение и запись, создать файл, если его нет,
    // и НЕ обрезать существующее содержимое
    $handle = @fopen($file, "c+b");
    if ($handle === false) {
        throw new RuntimeException("Nie udało się otworzyć pliku użytkowników.");
    }

    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        throw new RuntimeException("Nie udało się zablokować pliku użytkowników.");
    }

    try {
        // Читаем и проверяем существующих пользователей под блокировкой,
        // чтобы исключить одновременное создание одинаковых аккаунтов
        $nextId = 1;
        $needsNewline = false;

        while (($line = fgets($handle)) !== false) {
            // Если файл не заканчивается переводом строки — добавим его перед новой записью
            $lastChar = substr($line, -1);
            $needsNewline = $line !== "" && $lastChar !== "\n" && $lastChar !== "\r";

            foreach (parseUserLine($line) as $user) {
                if (isset($user["username"]) && strcasecmp($user["username"], $username) === 0) {
                    throw new RuntimeException("Ta nazwa użytkownika jest już zajęta.");
                }

                if (isset($user["email"]) && strcasecmp($user["email"], $email) === 0) {
                    throw new RuntimeException("Ten adres e-mail jest już używany.");
                }

                if (isset($user["id"]) && $user["id"] >= $nextId) {
                    $nextId = (int)$user["id"] + 1;
                }
            }
        }

        $newUser = [
            "id"            => $nextId,
            "username"      => $username,
            "email"         => $email,
            "password_hash" => $passwordHash,
            "role"          => $role,
        ];

        $line = json_encode($newUser, JSON_UNESCAPED_UNICODE);
        if ($line === false) {
            throw new RuntimeException("Nie udało się zapisać danych użytkownika.");
        }
        $line = ($needsNewline ? "\n" : "") . $line . "\n";

        fseek($handle, 0, SEEK_END);
        $written = fwrite($handle, $line);
        fflush($handle);

        if ($written === false || $written !== strlen($line)) {
            throw new RuntimeException("Nie udało się zapisać danych użytkownika.");
        }

        return $nextId;
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}
