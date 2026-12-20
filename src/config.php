<?php

/**
 * Простой загрузчик файла .env формата KEY=VALUE.
 * Возвращает массив переменных; при отсутствии файла бросает исключение.
 */
function loadEnvFile(string $path): array {
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException("Brak pliku konfiguracji środowiska (.env).");
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        throw new RuntimeException("Nie udało się odczytać pliku .env.");
    }

    $env = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === "" || str_starts_with($line, "#")) {
            continue;
        }

        $pos = strpos($line, "=");
        if ($pos === false) {
            continue;
        }

        $key   = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));

        $length = strlen($value);
        if ($length >= 2) {
            $first = $value[0];
            $last  = $value[$length - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $env[$key] = $value;
    }

    return $env;
}

function envValue(array $env, string $key, ?string $default = null): string {
    $value = getenv($key);
    if ($value === false || $value === "") {
        $value = $env[$key] ?? null;
    }

    if ($value === null || $value === "") {
        if ($default !== null) {
            return $default;
        }
        throw new RuntimeException("Brak wymaganej zmiennej w .env: " . $key);
    }

    return (string)$value;
}

$env = loadEnvFile(__DIR__ . "/../.env");

define("DB_HOST",    envValue($env, "DB_HOST", "127.0.0.1"));
define("DB_PORT",    envValue($env, "DB_PORT", "3306"));
define("DB_NAME",    envValue($env, "DB_NAME", "warsztat"));
define("DB_USER",    envValue($env, "DB_USER"));
define("DB_PASS",    envValue($env, "DB_PASS", ""));
define("DB_CHARSET", envValue($env, "DB_CHARSET", "utf8mb4"));

// ============================================================
//  Tryb pracy aplikacji: APP_ENV=local (domyślnie) 
// ============================================================
$appEnvRaw = strtolower(envValue($env, "APP_ENV", "local"));
$appEnv    = in_array($appEnvRaw, ["local", "production"], true) ? $appEnvRaw : "local";
define("APP_ENV", $appEnv);

if (APP_ENV === "production") {
    ini_set("display_errors", "0");
    ini_set("display_startup_errors", "0");
    ini_set("log_errors", "1");
    error_reporting(E_ALL);
} else {
    ini_set("display_errors", "1");
    error_reporting(E_ALL);
}
