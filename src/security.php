<?php

function startSecureSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");
    ini_set("session.cookie_httponly", "1");

    $isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";

    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => "/",
        "domain"   => "",
        "secure"   => $isHttps,
        "httponly" => true,
        "samesite" => "Lax",
    ]);

    session_start();
}

/**
 * Экранирует строку для вывода в HTML
 */
function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

/**
 * Возвращает CSRF-токен текущей сессии.
 */
function csrfToken(): string {
    if (empty($_SESSION["csrf_token"]) || !is_string($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

/**
 * Скрытое поле с CSRF-токеном для HTML-формы.
 */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Проверяет токен из POST-запроса.
 */
function isValidCsrfToken(?string $token): bool {
    $stored = $_SESSION["csrf_token"] ?? "";

    return is_string($stored)
        && $stored !== ""
        && is_string($token)
        && $token !== ""
        && hash_equals($stored, $token);
}

/**
 * Удаляет старый CSRF-токен.
 */
function rotateCsrfToken(): void {
    unset($_SESSION["csrf_token"]);
}


function destroySession(): void {
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), "", [
            "expires"  => time() - 42000,
            "path"     => $params["path"],
            "domain"   => $params["domain"],
            "secure"   => $params["secure"],
            "httponly" => $params["httponly"],
            "samesite" => $params["samesite"] ?? "Lax",
        ]);
    }

    session_destroy();
}


function setFlash(string $type, string $message): void {
    if (!in_array($type, ["success", "error", "info"], true)) {
        $type = "info";
    }

    $_SESSION["flash"] = [
        "type"    => $type,
        "message" => $message,
    ];
}

function takeFlash(): ?array {
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);

    if (!is_array($flash) || !isset($flash["type"], $flash["message"])) {
        return null;
    }

    return [
        "type"    => (string)$flash["type"],
        "message" => (string)$flash["message"],
    ];
}
