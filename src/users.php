<?php
// ============================================================
//  Użytkownicy — walidacja i operacje administracyjne
//  Wszystkie zapytania korzystają z prepared statements (PDO).
// ============================================================

require_once __DIR__ . "/auth.php";

function userRoleLabels(): array {
    return [
        "admin"  => "Administrator",
        "client" => "Klient",
    ];
}

function isValidUserRole(string $role): bool {
    return array_key_exists($role, userRoleLabels());
}

/**
 * Buduje warunek WHERE dla listy użytkowników.
 */
function userListFilter(string $search, string $role): array {
    $where  = [];
    $params = [];

    if ($search !== "") {
        $where[] = "(`username` LIKE ? OR `email` LIKE ?)";
        $like    = "%" . $search . "%";
        array_push($params, $like, $like);
    }

    if ($role !== "" && isValidUserRole($role)) {
        $where[]  = "`role` = ?";
        $params[] = $role;
    }

    return [empty($where) ? "" : " WHERE " . implode(" AND ", $where), $params];
}

/**
 * Lista użytkowników z liczbą zgłoszeń — P.A.
 */
function listAdminUsers(string $search = "", string $role = ""): array {
    [$whereSql, $params] = userListFilter($search, $role);

    try {
        $stmt = getDb()->prepare(
            "SELECT u.id, u.username, u.email, u.role, u.created_at,
                    (SELECT COUNT(*) FROM appointments a WHERE a.user_id = u.id) AS appointments_count
             FROM users u" . $whereSql . "
             ORDER BY u.created_at DESC, u.id DESC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("DB listAdminUsers error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się odczytać listy użytkowników. Spróbuj ponownie.");
    }
}

/**
 * Liczba użytkowników spełniających filtr listy.
 */
function countAdminUsers(string $search = "", string $role = ""): int {
    [$whereSql, $params] = userListFilter($search, $role);

    try {
        $stmt = getDb()->prepare("SELECT COUNT(*) FROM users" . $whereSql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("DB countAdminUsers error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się policzyć użytkowników. Spróbuj ponownie.");
    }
}

function countAdmins(): int {
    try {
        return (int)getDb()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    } catch (PDOException $e) {
        error_log("DB countAdmins error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się policzyć administratorów. Spróbuj ponownie.");
    }
}

/**
 * Liczba zgłoszeń przypisanych do konta.
 */
function countUserAppointments(int $userId): int {
    try {
        $stmt = getDb()->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ?");
        $stmt->execute([$userId]);

        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("DB countUserAppointments error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się policzyć zgłoszeń użytkownika. Spróbuj ponownie.");
    }
}

/**
 * Walidacja danych konta w panelu administratora.
 */
function validateAdminUserData(array $input, bool $isEdit, int $userId = 0): array {
    $scalar = static function ($value): string {
        return is_scalar($value) ? trim((string)$value) : "";
    };

    $data = [
        "username"  => $scalar($input["username"] ?? ""),
        "email"     => $scalar($input["email"] ?? ""),
        "role"      => $scalar($input["role"] ?? "client"),
        "password"  => is_string($input["password"] ?? null) ? (string)$input["password"] : "",
        "password2" => is_string($input["password2"] ?? null) ? (string)$input["password2"] : "",
    ];

    $errors = [];

    $username = $data["username"];
    if ($username === "") {
        $errors["username"] = "Podaj nazwę użytkownika";
    } elseif (mb_strlen($username) < 3) {
        $errors["username"] = "Nazwa musi mieć co najmniej 3 znaki";
    } elseif (mb_strlen($username) > 30) {
        $errors["username"] = "Nazwa może mieć maksymalnie 30 znaków";
    } else {
        $existing = findUserByUsername($username);
        if ($existing !== null && (int)$existing["id"] !== $userId) {
            $errors["username"] = "Ta nazwa jest już zajęta";
        }
    }

    $email = $data["email"];
    if ($email === "") {
        $errors["email"] = "Podaj adres e-mail";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors["email"] = "Nieprawidłowy adres e-mail";
    } elseif (mb_strlen($email) > 150) {
        $errors["email"] = "Adres e-mail jest zbyt długi";
    } else {
        $existing = findUserByEmail($email);
        if ($existing !== null && (int)$existing["id"] !== $userId) {
            $errors["email"] = "Ten adres e-mail jest już używany";
        }
    }

    if (!isValidUserRole($data["role"])) {
        $errors["role"] = "Wybierz prawidłową rolę";
    }

    $password = $data["password"];
    if (!$isEdit || $password !== "") {
        if ($password === "") {
            $errors["password"] = "Podaj hasło";
        } elseif (mb_strlen($password) < 6) {
            $errors["password"] = "Hasło musi mieć co najmniej 6 znaków";
        } elseif (mb_strlen($password) > 200) {
            $errors["password"] = "Hasło może mieć maksymalnie 200 znaków";
        }
    }

    if ($password !== "" || ($isEdit && $data["password2"] !== "")) {
        if ($data["password2"] !== $password) {
            $errors["password2"] = "Hasła nie są identyczne";
        }
    }

    return [$data, $errors];
}

/**
 * Mapuje błąd unikalności na czytelny komunikat.
 */
function userUniqueErrorMessage(PDOException $e): ?string {
    if ($e->getCode() !== "23000") {
        return null;
    }

    $message = $e->getMessage();
    if (stripos($message, "username") !== false) {
        return "Ta nazwa użytkownika jest już zajęta.";
    }
    if (stripos($message, "email") !== false) {
        return "Ten adres e-mail jest już używany.";
    }

    return "Konto z takimi danymi już istnieje.";
}

/**
 * Aktualizuje dane konta.
 */
function updateAdminUser(int $id, string $username, string $email, string $role): void {
    if (!isValidUserRole($role)) {
        throw new RuntimeException("Nieprawidłowa rola użytkownika.");
    }

    try {
        $stmt = getDb()->prepare(
            "UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?"
        );
        $stmt->execute([$username, $email, $role, $id]);

        if ($stmt->rowCount() === 0) {
            // MySQL zwraca 0 również przy braku zmian — sprawdzamy, czy konto istnieje
            if (findUserById($id) === null) {
                throw new RuntimeException("Nie znaleziono konta o podanym identyfikatorze.");
            }
        }
    } catch (PDOException $e) {
        $uniqueError = userUniqueErrorMessage($e);
        if ($uniqueError !== null) {
            throw new RuntimeException($uniqueError);
        }

        error_log("DB updateAdminUser error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się zapisać zmian. Spróbuj ponownie.");
    }
}

/**
 * Ustawia nowe hasło konta.
 */
function updateAdminUserPassword(int $id, string $passwordHash): void {
    try {
        $stmt = getDb()->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$passwordHash, $id]);
    } catch (PDOException $e) {
        error_log("DB updateAdminUserPassword error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się zapisać nowego hasła. Spróbuj ponownie.");
    }
}

/**
 * Usuwa konto. Zgłoszenia zostają (FK ON DELETE SET NULL → gość).
 */
function deleteAdminUser(int $id): bool {
    try {
        $stmt = getDb()->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("DB deleteAdminUser error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się usunąć konta. Spróbuj ponownie.");
    }
}
