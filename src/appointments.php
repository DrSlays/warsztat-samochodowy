<?php
// ============================================================
//  Zgłoszenia (appointments) — operacje CRUD i walidacja
//  Wszystkie zapytania używają prepared statements (PDO).
// ============================================================

require_once __DIR__ . "/db.php";

function appointmentStatusLabels(): array {
    return [
        "new"         => "Nowe",
        "in_progress" => "W trakcie",
        "done"        => "Zakończone",
        "cancelled"   => "Anulowane",
    ];
}

function appointmentStatusClasses(): array {
    return [
        "new"         => "is-new",
        "in_progress" => "is-progress",
        "done"        => "is-done",
        "cancelled"   => "is-cancelled",
    ];
}

function findAppointmentById(int $id): ?array {
    if ($id <= 0) {
        return null;
    }

    try {
        $stmt = getDb()->prepare(
            "SELECT a.id, a.user_id, a.name, a.email, a.phone, a.visit_date, a.description, a.status, a.created_at,
                    u.username
             FROM appointments a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE a.id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $appointment = $stmt->fetch();

        return $appointment === false ? null : $appointment;
    } catch (PDOException $e) {
        error_log("DB findAppointmentById error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się odczytać zgłoszenia. Spróbuj ponownie.");
    }
}

function listUsersForAppointment(): array {
    try {
        return getDb()
            ->query("SELECT id, username, email FROM users ORDER BY username ASC, id ASC")
            ->fetchAll();
    } catch (PDOException $e) {
        error_log("DB listUsersForAppointment error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się odczytać listy użytkowników. Spróbuj ponownie.");
    }
}

function validateAppointmentData(array $input): array {
    $statusLabels = appointmentStatusLabels();

    $scalar = static function ($value): string {
        return is_scalar($value) ? trim((string)$value) : "";
    };

    $errors = [];

    $userIdRaw = $scalar($input["user_id"] ?? "");
    $userId    = null;

    if ($userIdRaw !== "") {
        if (!ctype_digit($userIdRaw) || (int)$userIdRaw <= 0) {
            $errors["user_id"] = "Wybierz konto z listy lub pozostaw opcję „Gość”.";
        } else {
            $userId = (int)$userIdRaw;
            try {
                $check = getDb()->prepare("SELECT 1 FROM users WHERE id = ? LIMIT 1");
                $check->execute([$userId]);
                if ($check->fetchColumn() === false) {
                    $errors["user_id"] = "Wybrane konto nie istnieje. Odśwież stronę i spróbuj ponownie.";
                    $userId = null;
                }
            } catch (PDOException $e) {
                error_log("DB validateAppointmentData user check error: " . $e->getMessage());
                $errors["user_id"] = "Nie udało się sprawdzić wybranego konta. Spróbuj ponownie.";
                $userId = null;
            }
        }
    }

    // ---- Imię i nazwisko ----
    $name = $scalar($input["name"] ?? "");
    if ($name === "") {
        $errors["name"] = "Podaj imię i nazwisko.";
    } elseif (mb_strlen($name) < 2) {
        $errors["name"] = "Imię i nazwisko musi mieć co najmniej 2 znaki.";
    } elseif (mb_strlen($name) > 100) {
        $errors["name"] = "Imię i nazwisko może mieć maksymalnie 100 znaków.";
    }

    // ---- E-mail ----
    $email = $scalar($input["email"] ?? "");
    if ($email === "") {
        $errors["email"] = "Podaj adres e-mail.";
    } elseif (mb_strlen($email) > 150) {
        $errors["email"] = "Adres e-mail może mieć maksymalnie 150 znaków.";
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors["email"] = "Podaj poprawny adres e-mail (np. jan.kowalski@example.com).";
    }

    // ---- Telefon ----
    $phone = $scalar($input["phone"] ?? "");
    if ($phone === "") {
        $errors["phone"] = "Podaj numer telefonu.";
    } elseif (mb_strlen($phone) > 25) {
        $errors["phone"] = "Numer telefonu może mieć maksymalnie 25 znaków.";
    } elseif (!preg_match('/^[0-9+()\- ]{6,25}$/', $phone)) {
        $errors["phone"] = "Podaj poprawny numer telefonu (6–25 znaków: cyfry, spacje, +, -, nawiasy).";
    }

    // ---- Data wizyty ----
    $visitDateRaw = $scalar($input["visit_date"] ?? "");
    if ($visitDateRaw === "") {
        $errors["visit_date"] = "Podaj datę wizyty.";
    } else {
        $date = DateTime::createFromFormat("!Y-m-d", $visitDateRaw);
        $dateErrors = DateTime::getLastErrors();
        $hasDateErrors = is_array($dateErrors)
            && ($dateErrors["warning_count"] > 0 || $dateErrors["error_count"] > 0);

        if ($date === false || $hasDateErrors || $date->format("Y-m-d") !== $visitDateRaw) {
            $errors["visit_date"] = "Podaj poprawną datę wizyty w formacie RRRR-MM-DD.";
        }
    }

    // ---- Status ----
    $status = $scalar($input["status"] ?? "");
    if ($status === "" || !array_key_exists($status, $statusLabels)) {
        $errors["status"] = "Wybierz poprawny status zgłoszenia.";
    }

    // ---- Opis ----
    $description = $scalar($input["description"] ?? "");
    $description = str_replace(["\r\n", "\r"], "\n", $description);
    if (mb_strlen($description) > 2000) {
        $errors["description"] = "Opis może mieć maksymalnie 2000 znaków.";
    }

    $data = [
        "user_id"     => $userId,
        "name"        => $name,
        "email"       => $email,
        "phone"       => $phone,
        "visit_date"  => $visitDateRaw,
        "description" => $description === "" ? null : $description,
        "status"      => $status,
    ];

    return [$data, $errors];
}


function createAppointment(array $data): int {
    try {
        $pdo = getDb();
        $stmt = $pdo->prepare(
            "INSERT INTO appointments (user_id, name, email, phone, visit_date, description, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data["user_id"],
            $data["name"],
            $data["email"],
            $data["phone"],
            $data["visit_date"],
            $data["description"],
            $data["status"],
        ]);

        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("DB createAppointment error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się dodać zgłoszenia. Spróbuj ponownie.");
    }
}

/**
 * Aktualizuje zgłoszenie po ID. Zwraca true, jeśli wpis istnieje.
 */
function updateAppointment(int $id, array $data): bool {
    if ($id <= 0) {
        return false;
    }

    try {
        $stmt = getDb()->prepare(
            "UPDATE appointments
             SET user_id = ?, name = ?, email = ?, phone = ?, visit_date = ?, description = ?, status = ?
             WHERE id = ?"
        );
        $stmt->execute([
            $data["user_id"],
            $data["name"],
            $data["email"],
            $data["phone"],
            $data["visit_date"],
            $data["description"],
            $data["status"],
            $id,
        ]);

        // rowCount() = 0 również przy zapisie bez zmian, więc sprawdzamy istnienie osobno
        return findAppointmentById($id) !== null;
    } catch (PDOException $e) {
        error_log("DB updateAppointment error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się zapisać zmian. Spróbuj ponownie.");
    }
}

/**
 * Usuwa zgłoszenie po ID. Zwraca true, jeśli wpis został usunięty.
 */
function deleteAppointment(int $id): bool {
    if ($id <= 0) {
        return false;
    }

    try {
        $stmt = getDb()->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("DB deleteAppointment error: " . $e->getMessage());
        throw new RuntimeException("Nie udało się usunąć zgłoszenia. Spróbuj ponownie.");
    }
}
