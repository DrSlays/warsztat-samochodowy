<?php

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/security.php";


function isLoggedIn(): bool {
    return isset($_SESSION["user_id"]) && (int)$_SESSION["user_id"] > 0;
}


function isAdmin(): bool {
    return isLoggedIn() && ($_SESSION["role"] ?? "") === "admin";
}


function clearAuthSession(): void {
    unset($_SESSION["user_id"], $_SESSION["username"], $_SESSION["role"]);

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Kończy sesję i przekierowuje użytkownika.
 */
function logoutUser(string $redirect = "index.php"): void {
    destroySession();
    header("Location: " . $redirect);
    exit;
}


function requireLogin(string $loginUrl = "login.php"): void {
    if (!isLoggedIn()) {
        header("Location: " . $loginUrl);
        exit;
    }

    $user = findUserById((int)$_SESSION["user_id"]);

    if ($user === null) {
        clearAuthSession();
        setFlash("error", "Twoje konto zostało usunięte. Zaloguj się ponownie.");
        header("Location: " . $loginUrl);
        exit;
    }

    // Rola i nazwa zawsze odpowiadają stanowi w bazie danych
    $_SESSION["username"] = (string)$user["username"];
    $_SESSION["role"]     = (string)$user["role"];
}

/**
 * Wymaga roli administratora.
 */
function requireAdmin(): void {
    requireLogin();

    if (!isAdmin()) {
        setFlash("error", "Brak uprawnień do panelu administratora.");
        header("Location: panel.php");
        exit;
    }
}

/**
 * Strona tylko dla gości.
 */
function requireGuest(string $redirect = "index.php"): void {
    if (isLoggedIn()) {
        header("Location: " . $redirect);
        exit;
    }
}


function currentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }

    return findUserById((int)$_SESSION["user_id"]);
}



function readUsers(): array {
    $stmt = getDb()->query("SELECT id, username, email, password_hash, role, created_at FROM users ORDER BY id");
    return $stmt->fetchAll();
}


function findUserById(int $id): ?array {
    if ($id <= 0) {
        return null;
    }

    $stmt = getDb()->prepare(
        "SELECT id, username, email, password_hash, role, created_at
         FROM users
         WHERE id = ?
         LIMIT 1"
    );
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    return $user === false ? null : $user;
}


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
