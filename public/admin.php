<?php
// ============================================================
// PANEL ADMINISTRACYJNY — AutoSerwis Kowalski
// Dostęp tylko dla zalogowanych użytkowników z rolą "admin".
// ============================================================

require_once __DIR__ . "/../src/security.php";
require_once __DIR__ . "/../src/auth.php";
require_once __DIR__ . "/../src/users.php";
require_once __DIR__ . "/../src/db.php";
require_once __DIR__ . "/../src/appointments.php";

startSecureSession();


requireAdmin();

$currentUserId = (int)$_SESSION["user_id"];
$adminUsername = (string)($_SESSION["username"] ?? "administrator");

$statusLabels  = appointmentStatusLabels();
$statusClasses = appointmentStatusClasses();
$roleLabels    = userRoleLabels();


function adminIdFromInput($value): int {
    if (is_int($value)) {
        return $value > 0 ? $value : 0;
    }
    if (!is_string($value)) {
        return 0;
    }

    $value = trim($value);
    return (ctype_digit($value) && (int)$value > 0) ? (int)$value : 0;
}

$flash        = takeFlash();
$view         = "list";   // list | create | edit | delete | notfound | user-create | user-edit | user-delete | user-notfound
$formMode     = null;     // create | edit
$formData     = [];
$formErrors   = [];
$formUsers    = [];
$deleteRecord = null;
$dbError      = "";

// Stan formularza użytkownika (tworzenie / edycja / usuwanie)
$userMode         = null;
$userData         = [];
$userErrors       = [];
$userDeleteRecord = null;

// ============================================================
//  POST: zapis (dodanie / edycja) oraz usuwanie zgłoszenia
// ============================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $formType = isset($_POST["form"]) && is_string($_POST["form"]) ? $_POST["form"] : "";
    $csrf     = isset($_POST["csrf_token"]) && is_string($_POST["csrf_token"]) ? $_POST["csrf_token"] : null;

    // ---- Użytkownicy: dodawanie / edycja ----
    if ($formType === "user-save") {
        $userEditId = adminIdFromInput($_POST["id"] ?? null);
        $isUserEdit = $userEditId > 0;
        $userMode   = $isUserEdit ? "edit" : "create";
        $view       = $isUserEdit ? "user-edit" : "user-create";

        $scalarPost = static function (string $key): string {
            $value = $_POST[$key] ?? "";
            return is_scalar($value) ? trim((string)$value) : "";
        };

        $userData = [
            "id"        => $userEditId,
            "username"  => $scalarPost("username"),
            "email"     => $scalarPost("email"),
            "role"      => $scalarPost("role"),
            "password"  => is_string($_POST["password"] ?? null) ? $_POST["password"] : "",
            "password2" => is_string($_POST["password2"] ?? null) ? $_POST["password2"] : "",
        ];

        if (!isValidCsrfToken($csrf)) {
            $userErrors["form"] = "Nieprawidłowe lub wygasłe żądanie. Odśwież stronę i spróbuj ponownie.";
        } else {
            $canSaveUser = true;
            $existingUser = null;

            if ($isUserEdit) {
                try {
                    $existingUser = findUserById($userEditId);
                    if ($existingUser === null) {
                        $view = "user-notfound";
                        $canSaveUser = false;
                        http_response_code(404);
                    }
                } catch (RuntimeException $e) {
                    $canSaveUser = false;
                    $userErrors["form"] = $e->getMessage();
                }
            }

            if ($canSaveUser && $isUserEdit && $userEditId === $currentUserId) {
                $userData["role"] = (string)($existingUser["role"] ?? "admin");
            }

            if ($canSaveUser) {
                [$data, $validationErrors] = validateAdminUserData($userData, $isUserEdit, $userEditId);
                $userErrors = $validationErrors;

                // Ostatni administrator nie może stracić roli
                if (
                    $isUserEdit
                    && empty($userErrors)
                    && ($existingUser["role"] ?? "") === "admin"
                    && $data["role"] !== "admin"
                ) {
                    try {
                        if (countAdmins() <= 1) {
                            $userErrors["role"] = "Nie można odebrać roli ostatniemu administratorowi — najpierw nadaj ją innemu kontu.";
                        }
                    } catch (RuntimeException $e) {
                        $userErrors["form"] = $e->getMessage();
                    }
                }

                if (empty($userErrors)) {
                    try {
                        if ($isUserEdit) {
                            updateAdminUser($userEditId, $data["username"], $data["email"], $data["role"]);
                            if ($data["password"] !== "") {
                                updateAdminUserPassword($userEditId, password_hash($data["password"], PASSWORD_DEFAULT));
                            }
                            setFlash("success", "Zapisano zmiany w koncie „" . $data["username"] . "” (#$userEditId).");
                            header("Location: admin.php#uzytkownicy");
                            exit;
                        }

                        $newUserId = addUser(
                            $data["username"],
                            $data["email"],
                            password_hash($data["password"], PASSWORD_DEFAULT),
                            $data["role"]
                        );
                        setFlash("success", "Dodano nowe konto „" . $data["username"] . "” (#$newUserId).");
                        header("Location: admin.php#uzytkownicy");
                        exit;
                    } catch (RuntimeException $e) {
                        $userErrors["form"] = $e->getMessage();
                    }
                }

                // Po błędzie walidacji zachowujemy wpisane dane
                $userData["username"]  = $data["username"];
                $userData["email"]     = $data["email"];
                $userData["role"]      = $data["role"];
                $userData["password"]  = "";
                $userData["password2"] = "";
            }
        }
    }

    // ---- Użytkownicy: usuwanie konta ----
    if ($formType === "user-delete") {
        $deleteUserId = adminIdFromInput($_POST["id"] ?? null);

        if (!isValidCsrfToken($csrf)) {
            setFlash("error", "Nieprawidłowe lub wygasłe żądanie. Odśwież stronę i spróbuj ponownie.");
        } elseif ($deleteUserId <= 0) {
            setFlash("error", "Nieprawidłowy identyfikator użytkownika.");
        } elseif ($deleteUserId === $currentUserId) {
            setFlash("error", "Nie możesz usunąć własnego konta, będąc zalogowanym.");
        } else {
            try {
                $target = findUserById($deleteUserId);

                if ($target === null) {
                    setFlash("error", "Nie znaleziono użytkownika #$deleteUserId — mógł zostać już usunięty.");
                } elseif ($target["role"] === "admin" && countAdmins() <= 1) {
                    setFlash("error", "Nie można usunąć ostatniego administratora.");
                } elseif (deleteAdminUser($deleteUserId)) {
                    setFlash(
                        "success",
                        "Konto „" . $target["username"] . "” (#$deleteUserId) zostało usunięte. Powiązane zgłoszenia pozostały w bazie jako zgłoszenia gościa."
                    );
                } else {
                    setFlash("error", "Nie znaleziono użytkownika #$deleteUserId — mógł zostać już usunięty.");
                }
            } catch (RuntimeException $e) {
                setFlash("error", $e->getMessage());
            }
        }

        header("Location: admin.php#uzytkownicy");
        exit;
    }

    // ---- Usuwanie: tylko POST + CSRF + PRG ----
    if ($formType === "appointment-delete") {
        $deleteId = adminIdFromInput($_POST["id"] ?? null);

        if (!isValidCsrfToken($csrf)) {
            setFlash("error", "Nieprawidłowe lub wygasłe żądanie. Odśwież stronę i spróbuj ponownie.");
        } elseif ($deleteId <= 0) {
            setFlash("error", "Nieprawidłowy identyfikator zgłoszenia.");
        } else {
            try {
                if (deleteAppointment($deleteId)) {
                    setFlash("success", "Zgłoszenie #$deleteId zostało usunięte.");
                } else {
                    setFlash("error", "Nie znaleziono zgłoszenia #$deleteId — mogło zostać już usunięte.");
                }
            } catch (RuntimeException $e) {
                setFlash("error", $e->getMessage());
            }
        }

        header("Location: admin.php#zgloszenia");
        exit;
    }

    // ---- Dodawanie / edycja ----
    if ($formType === "appointment-save") {
        $editId   = adminIdFromInput($_POST["id"] ?? null);
        $isEdit   = $editId > 0;
        $formMode = $isEdit ? "edit" : "create";
        $view     = $formMode;

        $formData = ["id" => $editId];
        foreach (["user_id", "name", "email", "phone", "visit_date", "description", "status"] as $field) {
            $rawValue = $_POST[$field] ?? "";
            $formData[$field] = is_scalar($rawValue) ? trim((string)$rawValue) : "";
        }

        if (!isValidCsrfToken($csrf)) {
            $formErrors["form"] = "Nieprawidłowe lub wygasłe żądanie. Odśwież stronę i spróbuj ponownie.";
        } else {
            $canSave = true;

            if ($isEdit) {
                try {
                    if (findAppointmentById($editId) === null) {
                        // Кто-то уже удалил запись, пока форма была открыта
                        $canSave = false;
                        $view    = "notfound";
                        http_response_code(404);
                    }
                } catch (RuntimeException $e) {
                    $canSave = false;
                    $formErrors["form"] = $e->getMessage();
                }
            }

            if ($canSave) {
                [$data, $validationErrors] = validateAppointmentData($_POST);
                $formErrors = $validationErrors;

                if (empty($formErrors)) {
                    try {
                        if ($isEdit) {
                            if (updateAppointment($editId, $data)) {
                                setFlash("success", "Zapisano zmiany w zgłoszeniu #$editId.");
                                header("Location: admin.php#zgloszenia");
                                exit;
                            }

                            $view = "notfound";
                            http_response_code(404);
                        } else {
                            $newId = createAppointment($data);
                            setFlash("success", "Dodano nowe zgłoszenie #$newId.");
                            header("Location: admin.php#zgloszenia");
                            exit;
                        }
                    } catch (RuntimeException $e) {
                        // Ошибка БД: остаёмся на форме, введённые данные не теряются
                        $formErrors["form"] = $e->getMessage();
                    }
                }
            }
        }
    }
}

// ============================================================
//  GET: маршрутизация между списком, формой и подтверждением удаления
// ============================================================
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $rawAction = isset($_GET["action"]) && is_string($_GET["action"]) ? $_GET["action"] : "";

    if ($rawAction === "create") {
        $view     = "create";
        $formMode = "create";
        $formData = [
            "id"          => 0,
            "user_id"     => "",
            "name"        => "",
            "email"       => "",
            "phone"       => "",
            "visit_date"  => date("Y-m-d"),
            "description" => "",
            "status"      => "new",
        ];
    } elseif ($rawAction === "edit" || $rawAction === "delete") {
        $recordId = adminIdFromInput($_GET["id"] ?? null);
        $record   = null;

        if ($recordId > 0) {
            try {
                $record = findAppointmentById($recordId);
            } catch (RuntimeException $e) {
                $dbError = $e->getMessage();
            }
        }

        if ($record === null) {
            $view = "notfound";
            if ($dbError === "") {
                http_response_code(404);
            }
        } elseif ($rawAction === "edit") {
            $view     = "edit";
            $formMode = "edit";
            $formData = [
                "id"          => (int)$record["id"],
                "user_id"     => $record["user_id"] !== null ? (string)$record["user_id"] : "",
                "name"        => (string)$record["name"],
                "email"       => (string)$record["email"],
                "phone"       => (string)$record["phone"],
                "visit_date"  => (string)$record["visit_date"],
                "description" => $record["description"] !== null ? (string)$record["description"] : "",
                "status"      => (string)$record["status"],
            ];
        } else {
            $view         = "delete";
            $deleteRecord = $record;
        }
    } elseif ($rawAction === "user-create") {
        $view     = "user-create";
        $userMode = "create";
        $userData = [
            "id"       => 0,
            "username" => "",
            "email"    => "",
            "role"     => "client",
        ];
    } elseif ($rawAction === "user-edit" || $rawAction === "user-delete") {
        $userIdRoute = adminIdFromInput($_GET["id"] ?? null);
        $userRecord  = null;

        if ($userIdRoute > 0) {
            try {
                $userRecord = findUserById($userIdRoute);
            } catch (RuntimeException $e) {
                $dbError = $e->getMessage();
            }
        }

        if ($userRecord === null) {
            $view = "user-notfound";
            if ($dbError === "") {
                http_response_code(404);
            }
        } elseif ($rawAction === "user-edit") {
            $view     = "user-edit";
            $userMode = "edit";
            $userData = [
                "id"       => (int)$userRecord["id"],
                "username" => (string)$userRecord["username"],
                "email"    => (string)$userRecord["email"],
                "role"     => (string)$userRecord["role"],
            ];
        } else {
            // Ochrona konta bieżącego administratora i ostatniego administratora
            if ($userIdRoute === $currentUserId) {
                setFlash("error", "Nie możesz usunąć własnego konta, będąc zalogowanym.");
                header("Location: admin.php#uzytkownicy");
                exit;
            }

            if ((string)$userRecord["role"] === "admin") {
                try {
                    if (countAdmins() <= 1) {
                        setFlash("error", "Nie można usunąć ostatniego administratora.");
                        header("Location: admin.php#uzytkownicy");
                        exit;
                    }
                } catch (RuntimeException $e) {
                    if ($dbError === "") {
                        $dbError = $e->getMessage();
                    }
                }
            }

            $view             = "user-delete";
            $userDeleteRecord = $userRecord;
        }
    }
}

// ---- Filtry listy zgłoszeń (GET) ----
$filterStatus = isset($_GET["status"]) && is_string($_GET["status"]) ? trim($_GET["status"]) : "";
if (!array_key_exists($filterStatus, $statusLabels)) {
    $filterStatus = "";
}

$search = isset($_GET["q"]) && is_string($_GET["q"]) ? trim($_GET["q"]) : "";
if (mb_strlen($search) > 100) {
    $search = mb_substr($search, 0, 100);
}

$pageRaw = $_GET["page"] ?? "1";
$page    = is_scalar($pageRaw) ? max(1, (int)$pageRaw) : 1;
$perPage = 10;

// ---- Filtry listy użytkowników (GET) ----
$userSearch = isset($_GET["uq"]) && is_string($_GET["uq"]) ? trim($_GET["uq"]) : "";
if (mb_strlen($userSearch) > 100) {
    $userSearch = mb_substr($userSearch, 0, 100);
}

$userFilterRole = isset($_GET["urole"]) && is_string($_GET["urole"]) ? trim($_GET["urole"]) : "";
if (!array_key_exists($userFilterRole, $roleLabels)) {
    $userFilterRole = "";
}

$hasUserFilters = $userSearch !== "" || $userFilterRole !== "";

$counts = [
    "new"         => 0,
    "in_progress" => 0,
    "done"        => 0,
    "cancelled"   => 0,
];
$totalAppointments = 0;
$totalUsers = 0;
$filteredTotal = 0;
$pages = 1;
$appointments = [];
$users = [];
$filteredUsersTotal = 0;

try {
    $pdo = getDb();

    $stmt = $pdo->query("SELECT status, COUNT(*) AS total FROM appointments GROUP BY status");
    foreach ($stmt->fetchAll() as $row) {
        if (isset($counts[$row["status"]])) {
            $counts[$row["status"]] = (int)$row["total"];
        }
    }
    $totalAppointments = array_sum($counts);
    $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

    // Условия фильтрации — только prepared statements
    $where  = [];
    $params = [];

    if ($filterStatus !== "") {
        $where[]  = "`status` = ?";
        $params[] = $filterStatus;
    }

    if ($search !== "") {
        $where[] = "(`name` LIKE ? OR `email` LIKE ? OR `phone` LIKE ? OR `description` LIKE ? OR `username` LIKE ?)";
        $like = "%" . $search . "%";
        array_push($params, $like, $like, $like, $like, $like);
    }

    $whereSql = empty($where) ? "" : " WHERE " . implode(" AND ", $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM v_appointment_details" . $whereSql);
    $countStmt->execute($params);
    $filteredTotal = (int)$countStmt->fetchColumn();

    $pages = max(1, (int)ceil($filteredTotal / $perPage));
    if ($page > $pages) {
        $page = $pages;
    }
    $offset = ($page - 1) * $perPage;

    $listStmt = $pdo->prepare(
        "SELECT id, user_id, username, name, email, phone, visit_date, description, status, created_at
         FROM v_appointment_details" . $whereSql . "
         ORDER BY created_at DESC, id DESC
         LIMIT " . $perPage . " OFFSET " . $offset
    );
    $listStmt->execute($params);
    $appointments = $listStmt->fetchAll();

} catch (RuntimeException $e) {
    if ($dbError === "") {
        $dbError = $e->getMessage();
    }
}

// Lista użytkowników z wyszukiwaniem i filtrem roli
try {
    $users = listAdminUsers($userSearch, $userFilterRole);
    $filteredUsersTotal = count($users);
} catch (RuntimeException $e) {
    if ($dbError === "") {
        $dbError = $e->getMessage();
    }
}

if ($formMode !== null) {
    try {
        $formUsers = listUsersForAppointment();
    } catch (RuntimeException $e) {
        if ($dbError === "") {
            $dbError = $e->getMessage();
        }
    }
}

$isList            = $view === "list";
$isAppointmentView = in_array($view, ["create", "edit", "delete", "notfound"], true);
$isUserView        = in_array($view, ["user-create", "user-edit", "user-delete", "user-notfound"], true);
$currentRecordId   = $view === "edit"
    ? (int)($formData["id"] ?? 0)
    : ($deleteRecord !== null ? (int)$deleteRecord["id"] : 0);
$currentUserIdRoute = $view === "user-edit"
    ? (int)($userData["id"] ?? 0)
    : ($userDeleteRecord !== null ? (int)$userDeleteRecord["id"] : 0);

$topbarTitle   = "Pulpit";
$documentTitle = "Panel administracyjny – AutoSerwis Kowalski";

if ($view === "create") {
    $topbarTitle = "Nowe zgłoszenie";
} elseif ($view === "edit") {
    $topbarTitle = "Edycja zgłoszenia #" . $currentRecordId;
} elseif ($view === "delete") {
    $topbarTitle = "Usuwanie zgłoszenia #" . $currentRecordId;
} elseif ($view === "notfound") {
    $topbarTitle = "Nie znaleziono zgłoszenia";
} elseif ($view === "user-create") {
    $topbarTitle = "Nowy użytkownik";
} elseif ($view === "user-edit") {
    $topbarTitle = "Edycja użytkownika #" . $currentUserIdRoute;
} elseif ($view === "user-delete") {
    $topbarTitle = "Usuwanie użytkownika #" . $currentUserIdRoute;
} elseif ($view === "user-notfound") {
    $topbarTitle = "Nie znaleziono użytkownika";
}

if ($view !== "list") {
    $documentTitle = $topbarTitle . " – " . $documentTitle;
}

function adminInitials(string $name): string
{
    $name = trim($name);
    if ($name === "") {
        return "?";
    }

    $parts = preg_split('/[\s._-]+/u', $name);
    $parts = $parts === false ? [] : $parts;

    $first  = mb_substr($parts[0] ?? $name, 0, 1);
    $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : "";

    $initials = mb_strtoupper($first . $second);
    return $initials !== "" ? $initials : "?";
}

function adminFormatDate(?string $value, bool $withTime = false): string
{
    if ($value === null || $value === "") {
        return "—";
    }

    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }

    return date($withTime ? "d.m.Y H:i" : "d.m.Y", $timestamp);
}

function adminPlural(int $number, string $one, string $few, string $many): string
{
    if ($number === 1) {
        return $one;
    }

    $mod10  = $number % 10;
    $mod100 = $number % 100;

    if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
        return $few;
    }

    return $many;
}

function adminListUrl(array $query): string
{
    if (isset($query["page"]) && (int)$query["page"] <= 1) {
        unset($query["page"]);
    }

    $query = array_filter($query, static function ($value): bool {
        return $value !== "" && $value !== null;
    });

    $queryString = http_build_query($query, "", "&", PHP_QUERY_RFC3986);
    return "admin.php" . ($queryString !== "" ? "?" . $queryString : "") . "#zgloszenia";
}

$hasFilters = $search !== "" || $filterStatus !== "";
$filteredLabel = adminPlural($filteredTotal, "zgłoszenie", "zgłoszenia", "zgłoszeń");
$allLabel = adminPlural($totalAppointments, "zgłoszenie", "zgłoszenia", "zgłoszeń");
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($documentTitle); ?></title>
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin-body">
<a class="skip-link" href="#main-content">Przejdź do treści</a>

<div class="admin-shell">

    <!-- ==================== SIDEBAR ==================== -->
    <aside class="admin-sidebar" id="admin-sidebar" data-admin-sidebar aria-label="Nawigacja panelu administracyjnego">
        <div class="admin-brand">
            <a href="admin.php" class="admin-brand__link" aria-label="AutoSerwis Kowalski – pulpit">
                <span class="admin-brand__mark" aria-hidden="true">AK</span>
                <span class="admin-brand__text">
                    <strong>AutoSerwis</strong>
                    <span>Kowalski</span>
                </span>
            </a>
            <span class="admin-brand__badge">Admin</span>
        </div>

        <nav class="admin-nav" aria-label="Menu administracyjne">
            <p class="admin-nav__title">Przegląd</p>
            <ul class="admin-nav__list">
                <li>
                    <a href="admin.php" class="admin-nav__link<?php echo $isList ? " is-active" : ""; ?>"<?php echo $isList ? ' aria-current="page"' : ""; ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 10.5 12 3l9 7.5"/>
                            <path d="M5 9.5V21h14V9.5"/>
                            <path d="M9 21v-6h6v6"/>
                        </svg>
                        Pulpit
                    </a>
                </li>
            </ul>

            <p class="admin-nav__title">Zarządzanie</p>
            <ul class="admin-nav__list">
                <li>
                    <a href="admin.php#zgloszenia" class="admin-nav__link<?php echo $isAppointmentView ? " is-active" : ""; ?>"<?php echo $isAppointmentView ? ' aria-current="page"' : ""; ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="5" y="4" width="14" height="17" rx="2"/>
                            <path d="M9 4V2h6v2"/>
                            <path d="M9 10h6M9 14h6M9 18h4"/>
                        </svg>
                        Zgłoszenia
                        <span class="admin-nav__count"><?php echo $totalAppointments; ?></span>
                    </a>
                </li>
                <li>
                    <a href="admin.php#uzytkownicy" class="admin-nav__link<?php echo $isUserView ? " is-active" : ""; ?>"<?php echo $isUserView ? ' aria-current="page"' : ""; ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        Użytkownicy
                        <span class="admin-nav__count"><?php echo $totalUsers; ?></span>
                    </a>
                </li>
            </ul>
        </nav>

        <div class="admin-sidebar__footer">
            <a href="index.php" class="admin-sidebar__site-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>
                </svg>
                Strona WWW
                <span aria-hidden="true">↗</span>
            </a>

            <form method="post" action="logout.php" class="admin-logout-form">
                <?php echo csrfField(); ?>
                <button type="submit" class="admin-sidebar__logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <path d="m16 17 5-5-5-5"/>
                        <path d="M21 12H9"/>
                    </svg>
                    Wyloguj się
                </button>
            </form>
        </div>
    </aside>

    <div class="admin-overlay" data-admin-overlay hidden></div>

    <!-- ==================== TREŚĆ ==================== -->
    <div class="admin-content">

        <header class="admin-topbar">
            <button type="button" class="admin-menu-btn" data-admin-menu-toggle
                    aria-controls="admin-sidebar" aria-expanded="false" aria-label="Otwórz menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div class="admin-topbar__title">
                <span>Panel administracyjny</span>
                <span class="admin-topbar__sep" aria-hidden="true">/</span>
                <strong><?php echo e($topbarTitle); ?></strong>
            </div>

            <div class="admin-topbar__actions">
                <a href="index.php" class="admin-topbar__site">Strona WWW</a>
                <div class="admin-user">
                    <span class="admin-user__avatar" aria-hidden="true"><?php echo e(adminInitials($adminUsername)); ?></span>
                    <span class="admin-user__info">
                        <strong><?php echo e($adminUsername); ?></strong>
                        <span>Administrator</span>
                    </span>
                </div>
            </div>
        </header>

        <main class="admin-main" id="main-content">

            <?php if ($dbError !== ""): ?>
                <div class="admin-alert" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 8v5M12 16h.01"/>
                    </svg>
                    <span><?php echo e($dbError); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($flash !== null): ?>
                <?php
                $flashType = in_array($flash["type"], ["success", "error", "info"], true) ? $flash["type"] : "info";
                $flashIcon = $flashType === "success"
                    ? '<path d="m8.5 12.5 2.5 2.5 4.5-5"/>'
                    : '<path d="M12 8v5M12 16h.01"/>';
                ?>
                <div class="admin-alert admin-alert--<?php echo e($flashType); ?>" role="<?php echo $flashType === "error" ? "alert" : "status"; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <?php echo $flashIcon; ?>
                    </svg>
                    <span><?php echo e($flash["message"]); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($view === "list"): ?>

            <div class="admin-page-head">
                <div>
                    <p class="admin-eyebrow">Przegląd</p>
                    <h1>Pulpit</h1>
                    <p>Witaj, <?php echo e($adminUsername); ?>! Oto podsumowanie zgłoszeń i użytkowników serwisu.</p>
                </div>
                <div class="admin-date-chip">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M16 3v4M8 3v4M3 11h18"/>
                    </svg>
                    <?php echo e(date("d.m.Y")); ?>
                </div>
            </div>

            <!-- ==================== STATYSTYKI ==================== -->
            <section class="admin-stats" aria-label="Statystyki serwisu">

                <article class="stat-card stat-card--total">
                    <div class="stat-card__top">
                        <span class="stat-card__label">Wszystkie zgłoszenia</span>
                        <span class="stat-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="5" y="4" width="14" height="17" rx="2"/>
                                <path d="M9 4V2h6v2"/>
                                <path d="M9 10h6M9 14h6M9 18h4"/>
                            </svg>
                        </span>
                    </div>
                    <strong class="stat-card__value"><?php echo $totalAppointments; ?></strong>
                    <span class="stat-card__hint">Łącznie w systemie</span>
                </article>

                <article class="stat-card stat-card--new">
                    <div class="stat-card__top">
                        <span class="stat-card__label">Nowe</span>
                        <span class="stat-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m12 3 1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3Z"/>
                                <path d="m19 16 .8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8L19 16Z"/>
                            </svg>
                        </span>
                    </div>
                    <strong class="stat-card__value"><?php echo $counts["new"]; ?></strong>
                    <span class="stat-card__hint">Oczekują na kontakt</span>
                </article>

                <article class="stat-card stat-card--progress">
                    <div class="stat-card__top">
                        <span class="stat-card__label">W trakcie</span>
                        <span class="stat-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M12 7v5l3 2"/>
                            </svg>
                        </span>
                    </div>
                    <strong class="stat-card__value"><?php echo $counts["in_progress"]; ?></strong>
                    <span class="stat-card__hint">W realizacji</span>
                </article>

                <article class="stat-card stat-card--done">
                    <div class="stat-card__top">
                        <span class="stat-card__label">Zakończone</span>
                        <span class="stat-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="m8.5 12.5 2.5 2.5 4.5-5"/>
                            </svg>
                        </span>
                    </div>
                    <strong class="stat-card__value"><?php echo $counts["done"]; ?></strong>
                    <span class="stat-card__hint">Zamknięte zlecenia</span>
                </article>

                <article class="stat-card stat-card--users">
                    <div class="stat-card__top">
                        <span class="stat-card__label">Użytkownicy</span>
                        <span class="stat-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </span>
                    </div>
                    <strong class="stat-card__value"><?php echo $totalUsers; ?></strong>
                    <span class="stat-card__hint">Zarejestrowane konta</span>
                </article>

            </section>

            <!-- ==================== ZGŁOSZENIA ==================== -->
            <section class="admin-card" id="zgloszenia" aria-labelledby="appointments-title">

                <div class="admin-card__head">
                    <div>
                        <h2 id="appointments-title">Zgłoszenia</h2>
                        <p>Zgłoszenia z formularza kontaktowego oraz dodane ręcznie — sortowane od najnowszych.</p>
                    </div>
                    <div class="admin-card__actions">
                        <span class="admin-pill">
                            <?php echo $filteredTotal; ?> <?php echo e($filteredLabel); ?>
                        </span>
                        <a href="admin.php?action=create" class="admin-btn admin-btn--primary admin-btn--sm">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                <path d="M12 5v14M5 12h14"/>
                            </svg>
                            Dodaj zgłoszenie
                        </a>
                    </div>
                </div>

                <form method="get" action="admin.php#zgloszenia" class="admin-filters" role="search">
                    <div class="admin-field admin-field--search">
                        <label for="filter-q">Szukaj</label>
                        <div class="admin-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"/>
                                <path d="m20 20-3.5-3.5"/>
                            </svg>
                            <input type="search" id="filter-q" name="q"
                                   value="<?php echo e($search); ?>"
                                   placeholder="Imię, e-mail, telefon, opis..."
                                   maxlength="100" autocomplete="off">
                        </div>
                    </div>

                    <div class="admin-field">
                        <label for="filter-status">Status</label>
                        <select id="filter-status" name="status">
                            <option value="">Wszystkie statusy</option>
                            <?php foreach ($statusLabels as $value => $label): ?>
                                <option value="<?php echo e($value); ?>"<?php echo $filterStatus === $value ? " selected" : ""; ?>>
                                    <?php echo e($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="admin-filters__actions">
                        <button type="submit" class="admin-btn admin-btn--primary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M4 6h16M7 12h10M10 18h4"/>
                            </svg>
                            Filtruj
                        </button>
                        <?php if ($hasFilters): ?>
                            <a href="admin.php#zgloszenia" class="admin-btn admin-btn--ghost">Wyczyść</a>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if (empty($appointments)): ?>
                    <div class="admin-empty">
                        <span class="admin-empty__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 13h4l2 3h4l2-3h4"/>
                                <path d="M6 5h12l3 8v6H3v-6l3-8Z"/>
                            </svg>
                        </span>
                        <h3><?php echo $hasFilters ? "Brak wyników" : "Brak zgłoszeń"; ?></h3>
                        <p>
                            <?php if ($hasFilters): ?>
                                Nie znaleziono zgłoszeń pasujących do wybranych filtrów. Spróbuj zmienić frazę wyszukiwania lub wyczyść filtry.
                            <?php else: ?>
                                Gdy klient wyśle formularz kontaktowy, nowe zgłoszenie pojawi się w tym miejscu.
                            <?php endif; ?>
                        </p>
                        <?php if ($hasFilters): ?>
                            <a href="admin.php#zgloszenia" class="admin-btn admin-btn--secondary">Pokaż wszystkie zgłoszenia</a>
                        <?php else: ?>
                            <a href="admin.php?action=create" class="admin-btn admin-btn--primary">Dodaj pierwsze zgłoszenie</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table admin-table--appointments">
                            <caption class="sr-only">Lista zgłoszeń klientów</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Klient</th>
                                    <th scope="col">Kontakt</th>
                                    <th scope="col">Data wizyty</th>
                                    <th scope="col">Opis usterki</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Utworzono</th>
                                    <th scope="col">Akcje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $appointment): ?>
                                    <?php
                                    $status = (string)$appointment["status"];
                                    $statusLabel = $statusLabels[$status] ?? $status;
                                    $statusClass = $statusClasses[$status] ?? "is-cancelled";
                                    $description = $appointment["description"] !== null ? trim((string)$appointment["description"]) : "";
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="admin-client">
                                                <span class="admin-client__avatar" aria-hidden="true">
                                                    <?php echo e(adminInitials((string)$appointment["name"])); ?>
                                                </span>
                                                <div>
                                                    <strong><?php echo e((string)$appointment["name"]); ?></strong>
                                                    <span class="admin-client__meta">
                                                        <?php if ($appointment["user_id"] !== null): ?>
                                                            Konto: <?php echo e((string)$appointment["username"]); ?>
                                                        <?php else: ?>
                                                            Gość
                                                        <?php endif; ?>
                                                        · #<?php echo (int)$appointment["id"]; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <a class="admin-link" href="mailto:<?php echo e((string)$appointment["email"]); ?>">
                                                <?php echo e((string)$appointment["email"]); ?>
                                            </a>
                                            <span class="admin-cell-sub"><?php echo e((string)$appointment["phone"]); ?></span>
                                        </td>
                                        <td>
                                            <span class="admin-date"><?php echo e(adminFormatDate((string)$appointment["visit_date"])); ?></span>
                                        </td>
                                        <td>
                                            <p class="admin-description" title="<?php echo e($description !== "" ? $description : "Brak opisu"); ?>">
                                                <?php echo e($description !== "" ? $description : "Brak opisu"); ?>
                                            </p>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo e($statusClass); ?>">
                                                <span class="status-dot" aria-hidden="true"></span>
                                                <?php echo e($statusLabel); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="admin-date"><?php echo e(adminFormatDate((string)$appointment["created_at"], true)); ?></span>
                                        </td>
                                        <td class="admin-cell-actions">
                                            <div class="admin-row-actions">
                                                <a class="admin-icon-btn"
                                                   href="admin.php?action=edit&amp;id=<?php echo (int)$appointment["id"]; ?>"
                                                   aria-label="Edytuj zgłoszenie #<?php echo (int)$appointment["id"]; ?>"
                                                   title="Edytuj">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M12 20h9"/>
                                                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7.5 18.5 3 20l1.5-4.5Z"/>
                                                    </svg>
                                                </a>
                                                <a class="admin-icon-btn admin-icon-btn--danger"
                                                   href="admin.php?action=delete&amp;id=<?php echo (int)$appointment["id"]; ?>"
                                                   aria-label="Usuń zgłoszenie #<?php echo (int)$appointment["id"]; ?>"
                                                   title="Usuń">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M4 7h16"/>
                                                        <path d="M9 7V4h6v3"/>
                                                        <path d="M6 7l1 13h10l1-13"/>
                                                        <path d="M10 11v6M14 11v6"/>
                                                    </svg>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="admin-card__foot">
                        <p>Wyświetlono: <?php echo count($appointments); ?> z <?php echo $filteredTotal; ?></p>

                        <?php if ($pages > 1): ?>
                            <nav class="admin-pagination" aria-label="Paginacja zgłoszeń">
                                <?php if ($page > 1): ?>
                                    <a class="admin-page-link" href="<?php echo e(adminListUrl(["q" => $search, "status" => $filterStatus, "page" => $page - 1])); ?>">
                                        ← Poprzednia
                                    </a>
                                <?php else: ?>
                                    <span class="admin-page-link is-disabled" aria-disabled="true">← Poprzednia</span>
                                <?php endif; ?>

                                <span class="admin-page-info"><?php echo $page; ?> / <?php echo $pages; ?></span>

                                <?php if ($page < $pages): ?>
                                    <a class="admin-page-link" href="<?php echo e(adminListUrl(["q" => $search, "status" => $filterStatus, "page" => $page + 1])); ?>">
                                        Następna →
                                    </a>
                                <?php else: ?>
                                    <span class="admin-page-link is-disabled" aria-disabled="true">Następna →</span>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </section>

            <!-- ==================== UŻYTKOWNICY ==================== -->
            <section class="admin-card" id="uzytkownicy" aria-labelledby="users-title">

                <div class="admin-card__head">
                    <div>
                        <h2 id="users-title">Użytkownicy i uprawnienia</h2>
                        <p>Twórz konta, zmieniaj role i usuwaj użytkowników. Administrator widzi cały panel, klient ma dostęp tylko do swojego panelu zgłoszeń.</p>
                    </div>
                    <div class="admin-card__actions">
                        <span class="admin-pill">
                            <?php echo $filteredUsersTotal; ?> z <?php echo $totalUsers; ?> <?php echo e(adminPlural($totalUsers, "konto", "konta", "kont")); ?>
                        </span>
                        <a href="admin.php?action=user-create" class="admin-btn admin-btn--primary admin-btn--sm">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                <path d="M12 5v14M5 12h14"/>
                            </svg>
                            Dodaj użytkownika
                        </a>
                    </div>
                </div>

                <form method="get" action="admin.php#uzytkownicy" class="admin-filters" role="search">
                    <div class="admin-field admin-field--search">
                        <label for="filter-uq">Szukaj użytkownika</label>
                        <div class="admin-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"/>
                                <path d="m20 20-3.5-3.5"/>
                            </svg>
                            <input type="search" id="filter-uq" name="uq"
                                   value="<?php echo e($userSearch); ?>"
                                   placeholder="Nazwa użytkownika lub e-mail..."
                                   maxlength="100" autocomplete="off">
                        </div>
                    </div>

                    <div class="admin-field">
                        <label for="filter-urole">Rola</label>
                        <select id="filter-urole" name="urole">
                            <option value="">Wszystkie role</option>
                            <?php foreach ($roleLabels as $roleValue => $roleLabel): ?>
                                <option value="<?php echo e($roleValue); ?>"<?php echo $userFilterRole === $roleValue ? " selected" : ""; ?>>
                                    <?php echo e($roleLabel); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="admin-filters__actions">
                        <button type="submit" class="admin-btn admin-btn--primary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M4 6h16M7 12h10M10 18h4"/>
                            </svg>
                            Filtruj
                        </button>
                        <?php if ($hasUserFilters): ?>
                            <a href="admin.php#uzytkownicy" class="admin-btn admin-btn--ghost">Wyczyść</a>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if (empty($users)): ?>
                    <div class="admin-empty">
                        <span class="admin-empty__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </span>
                        <h3><?php echo $hasUserFilters ? "Brak wyników" : "Brak użytkowników"; ?></h3>
                        <p>
                            <?php if ($hasUserFilters): ?>
                                Żadne konto nie pasuje do wybranych filtrów. Zmień frazę lub wyczyść filtry.
                            <?php else: ?>
                                Konta zarejestrowane na stronie pojawią się w tym miejscu.
                            <?php endif; ?>
                        </p>
                        <?php if ($hasUserFilters): ?>
                            <a href="admin.php#uzytkownicy" class="admin-btn admin-btn--secondary">Pokaż wszystkich użytkowników</a>
                        <?php else: ?>
                            <a href="admin.php?action=user-create" class="admin-btn admin-btn--primary">Dodaj pierwsze konto</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table admin-table--users">
                            <caption class="sr-only">Lista użytkowników i ich ról</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Użytkownik</th>
                                    <th scope="col">E-mail</th>
                                    <th scope="col">Rola</th>
                                    <th scope="col">Zgłoszenia</th>
                                    <th scope="col">Dołączył</th>
                                    <th scope="col">Akcje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <?php
                                    $listUserId    = (int)$user["id"];
                                    $userRole      = (string)$user["role"];
                                    $userRoleLabel = $roleLabels[$userRole] ?? $userRole;
                                    $userRoleClass = $userRole === "admin" ? "is-admin" : "is-client";
                                    $isOwnAccount  = $listUserId === $currentUserId;
                                    $userAppointments = (int)($user["appointments_count"] ?? 0);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="admin-client">
                                                <span class="admin-client__avatar" aria-hidden="true">
                                                    <?php echo e(adminInitials((string)$user["username"])); ?>
                                                </span>
                                                <div>
                                                    <strong><?php echo e((string)$user["username"]); ?></strong>
                                                    <?php if ($isOwnAccount): ?>
                                                        <span class="role-badge is-admin">Twoje konto</span>
                                                    <?php endif; ?>
                                                    <span class="admin-client__meta">ID: #<?php echo $listUserId; ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <a class="admin-link" href="mailto:<?php echo e((string)$user["email"]); ?>">
                                                <?php echo e((string)$user["email"]); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="role-badge <?php echo e($userRoleClass); ?>">
                                                <?php echo e($userRoleLabel); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="admin-pill"><?php echo $userAppointments; ?></span>
                                        </td>
                                        <td>
                                            <span class="admin-date"><?php echo e(adminFormatDate((string)$user["created_at"])); ?></span>
                                        </td>
                                        <td class="admin-cell-actions">
                                            <div class="admin-row-actions">
                                                <a class="admin-icon-btn"
                                                   href="admin.php?action=user-edit&amp;id=<?php echo $listUserId; ?>"
                                                   aria-label="Edytuj użytkownika <?php echo e((string)$user["username"]); ?>"
                                                   title="Edytuj">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M12 20h9"/>
                                                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7.5 18.5 3 20l1.5-4.5Z"/>
                                                    </svg>
                                                </a>
                                                <?php if (!$isOwnAccount): ?>
                                                    <a class="admin-icon-btn admin-icon-btn--danger"
                                                       href="admin.php?action=user-delete&amp;id=<?php echo $listUserId; ?>"
                                                       aria-label="Usuń użytkownika <?php echo e((string)$user["username"]); ?>"
                                                       title="Usuń">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M4 7h16"/>
                                                            <path d="M9 7V4h6v3"/>
                                                            <path d="M6 7l1 13h10l1-13"/>
                                                            <path d="M10 11v6M14 11v6"/>
                                                        </svg>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            </section>

            <?php elseif ($view === "create" || $view === "edit"): ?>
                <?php
                $formId     = (int)($formData["id"] ?? 0);
                $isFormEdit = $formMode === "edit";

                // Функции-помощники для aria-атрибутов и сообщений об ошибках полей
                $fieldDescribe = static function (string $field) use ($formErrors): string {
                    return isset($formErrors[$field])
                        ? ' aria-invalid="true" aria-describedby="err-' . e($field) . '"'
                        : '';
                };
                $fieldError = static function (string $field) use ($formErrors): string {
                    return isset($formErrors[$field])
                        ? '<span class="admin-form__error" id="err-' . e($field) . '">' . e($formErrors[$field]) . '</span>'
                        : '';
                };
                $fieldInvalid = static function (string $field) use ($formErrors): string {
                    return isset($formErrors[$field]) ? 'is-invalid' : '';
                };
                ?>

                <div class="admin-page-head">
                    <div>
                        <p class="admin-eyebrow">Zgłoszenia</p>
                        <h1><?php echo $isFormEdit ? "Edytuj zgłoszenie #" . $formId : "Nowe zgłoszenie"; ?></h1>
                        <p>
                            <?php if ($isFormEdit): ?>
                                Zmień dane zgłoszenia i zapisz zmiany. Pola oznaczone * są wymagane.
                            <?php else: ?>
                                Dodaj zgłoszenie ręcznie — np. przyjęte telefonicznie lub e-mailem. Pola oznaczone * są wymagane.
                            <?php endif; ?>
                        </p>
                    </div>
                    <a href="admin.php#zgloszenia" class="admin-btn admin-btn--secondary">
                        ← Wróć do listy
                    </a>
                </div>

                <section class="admin-card admin-form-card" aria-labelledby="appointment-form-title">
                    <div class="admin-card__head">
                        <div>
                            <h2 id="appointment-form-title"><?php echo $isFormEdit ? "Dane zgłoszenia" : "Formularz zgłoszenia"; ?></h2>
                            <p>Wybierz konto klienta lub zostaw zgłoszenie jako gość, a następnie uzupełnij szczegóły wizyty.</p>
                        </div>
                        <span class="admin-pill"><?php echo $isFormEdit ? "Edycja #" . $formId : "Nowy rekord"; ?></span>
                    </div>

                    <form method="post" action="admin.php" class="admin-form">
                        <input type="hidden" name="form" value="appointment-save">
                        <input type="hidden" name="id" value="<?php echo $formId; ?>">
                        <?php echo csrfField(); ?>

                        <?php if (isset($formErrors["form"])): ?>
                            <div class="admin-alert admin-alert--error admin-form__alert" role="alert">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 8v5M12 16h.01"/>
                                </svg>
                                <span><?php echo e($formErrors["form"]); ?></span>
                            </div>
                        <?php endif; ?>

                        <fieldset class="admin-form__fieldset">
                            <legend>Klient i kontakt</legend>
                            <div class="admin-form__grid">

                                <div class="admin-form__field admin-form__field--full">
                                    <label for="user_id">Powiązane konto</label>
                                    <select id="user_id" name="user_id" data-account-select class="<?php echo $fieldInvalid("user_id"); ?>"<?php echo $fieldDescribe("user_id"); ?>>
                                        <option value="">Gość (bez konta)</option>
                                        <?php foreach ($formUsers as $account): ?>
                                            <?php $accountId = (string)(int)$account["id"]; ?>
                                            <option value="<?php echo e($accountId); ?>"
                                                    data-account-username="<?php echo e((string)$account["username"]); ?>"
                                                    data-account-email="<?php echo e((string)$account["email"]); ?>"
                                                    <?php echo ((string)($formData["user_id"] ?? "") === $accountId) ? "selected" : ""; ?>>
                                                <?php echo e((string)$account["username"]); ?> (<?php echo e((string)$account["email"]); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="admin-form__hint">Wybór konta pozwoli klientowi zobaczyć zgłoszenie w jego panelu. Jeśli pola imienia i e-maila są puste, uzupełnimy je danymi konta.</span>
                                    <?php echo $fieldError("user_id"); ?>
                                </div>

                                <div class="admin-form__field">
                                    <label for="name">Imię i nazwisko <span class="admin-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="name" name="name"
                                           value="<?php echo e((string)($formData["name"] ?? "")); ?>"
                                           maxlength="100" required autocomplete="off"
                                           placeholder="np. Jan Kowalski"
                                           class="<?php echo $fieldInvalid("name"); ?>"<?php echo $fieldDescribe("name"); ?>>
                                    <?php echo $fieldError("name"); ?>
                                </div>

                                <div class="admin-form__field">
                                    <label for="email">Adres e-mail <span class="admin-form__required" aria-hidden="true">*</span></label>
                                    <input type="email" id="email" name="email"
                                           value="<?php echo e((string)($formData["email"] ?? "")); ?>"
                                           maxlength="150" required autocomplete="off"
                                           placeholder="np. jan.kowalski@example.com"
                                           class="<?php echo $fieldInvalid("email"); ?>"<?php echo $fieldDescribe("email"); ?>>
                                    <?php echo $fieldError("email"); ?>
                                </div>

                                <div class="admin-form__field">
                                    <label for="phone">Telefon <span class="admin-form__required" aria-hidden="true">*</span></label>
                                    <input type="tel" id="phone" name="phone"
                                           value="<?php echo e((string)($formData["phone"] ?? "")); ?>"
                                           maxlength="25" required autocomplete="off"
                                           placeholder="np. +48 601 234 567"
                                           class="<?php echo $fieldInvalid("phone"); ?>"<?php echo $fieldDescribe("phone"); ?>>
                                    <span class="admin-form__hint">6–25 znaków: cyfry, spacje, +, -, nawiasy.</span>
                                    <?php echo $fieldError("phone"); ?>
                                </div>

                            </div>
                        </fieldset>

                        <fieldset class="admin-form__fieldset">
                            <legend>Szczegóły wizyty</legend>
                            <div class="admin-form__grid">

                                <div class="admin-form__field">
                                    <label for="visit_date">Data wizyty <span class="admin-form__required" aria-hidden="true">*</span></label>
                                    <input type="date" id="visit_date" name="visit_date"
                                           value="<?php echo e((string)($formData["visit_date"] ?? "")); ?>"
                                           required
                                           class="<?php echo $fieldInvalid("visit_date"); ?>"<?php echo $fieldDescribe("visit_date"); ?>>
                                    <?php echo $fieldError("visit_date"); ?>
                                </div>

                                <div class="admin-form__field">
                                    <label for="status">Status <span class="admin-form__required" aria-hidden="true">*</span></label>
                                    <select id="status" name="status" class="<?php echo $fieldInvalid("status"); ?>"<?php echo $fieldDescribe("status"); ?>>
                                        <?php foreach ($statusLabels as $statusValue => $statusLabel): ?>
                                            <option value="<?php echo e($statusValue); ?>"<?php echo ((string)($formData["status"] ?? "new") === $statusValue) ? " selected" : ""; ?>>
                                                <?php echo e($statusLabel); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php echo $fieldError("status"); ?>
                                </div>

                                <div class="admin-form__field admin-form__field--full">
                                    <label for="description">Opis usterki / uwagi</label>
                                    <textarea id="description" name="description" rows="6" maxlength="2000"
                                              placeholder="Krótki opis problemu, oczekiwania klienta, dodatkowe informacje..."
                                              class="<?php echo $fieldInvalid("description"); ?>"<?php echo $fieldDescribe("description"); ?>><?php echo e((string)($formData["description"] ?? "")); ?></textarea>
                                    <span class="admin-form__hint">Opcjonalnie, maksymalnie 2000 znaków.</span>
                                    <?php echo $fieldError("description"); ?>
                                </div>

                            </div>
                        </fieldset>

                        <div class="admin-form__actions">
                            <button type="submit" class="admin-btn admin-btn--primary">
                                <?php if ($isFormEdit): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12.5 9.5 17 19 7.5"/>
                                    </svg>
                                    Zapisz zmiany
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                        <path d="M12 5v14M5 12h14"/>
                                    </svg>
                                    Dodaj zgłoszenie
                                <?php endif; ?>
                            </button>
                            <a href="admin.php#zgloszenia" class="admin-btn admin-btn--secondary">Anuluj</a>
                            <?php if ($isFormEdit): ?>
                                <a href="admin.php?action=delete&amp;id=<?php echo $formId; ?>" class="admin-btn admin-btn--ghost admin-btn--danger-ghost">
                                    Usuń zgłoszenie
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

            <?php elseif ($view === "user-create" || $view === "user-edit"): ?>
                <?php
                $userFormId     = (int)($userData["id"] ?? 0);
                $isUserFormEdit = $userMode === "edit";
                $isSelfEdit     = $isUserFormEdit && $userFormId === $currentUserId;

                $uFieldDescribe = static function (string $field) use ($userErrors): string {
                    return isset($userErrors[$field])
                        ? ' aria-invalid="true" aria-describedby="uerr-' . e($field) . '"'
                        : '';
                };
                $uFieldError = static function (string $field) use ($userErrors): string {
                    return isset($userErrors[$field])
                        ? '<span class="admin-form__error" id="uerr-' . e($field) . '">' . e($userErrors[$field]) . '</span>'
                        : '';
                };
                $uFieldInvalid = static function (string $field) use ($userErrors): string {
                    return isset($userErrors[$field]) ? "is-invalid" : "";
                };
                ?>

                <div class="admin-page-head">
                    <div>
                        <p class="admin-eyebrow">Użytkownicy</p>
                        <h1><?php echo $isUserFormEdit ? "Edytuj użytkownika #" . $userFormId : "Nowy użytkownik"; ?></h1>
                        <p>Uzupełnij dane konta i nadaj rolę. Pola oznaczone * są wymagane.</p>
                    </div>
                    <a href="admin.php#uzytkownicy" class="admin-btn admin-btn--secondary">
                        ← Wróć do listy
                    </a>
                </div>

                <section class="admin-card admin-form-card" aria-labelledby="user-form-title">
                    <div class="admin-card__head">
                        <div>
                            <h2 id="user-form-title"><?php echo $isUserFormEdit ? "Dane konta" : "Formularz użytkownika"; ?></h2>
                            <p>Hasło jest przechowywane wyłącznie jako bezpieczny hash (password_hash).</p>
                        </div>
                        <span class="admin-pill"><?php echo $isUserFormEdit ? "Edycja #" . $userFormId : "Nowe konto"; ?></span>
                    </div>

                    <form method="post" action="admin.php" class="admin-form">
                        <input type="hidden" name="form" value="user-save">
                        <input type="hidden" name="id" value="<?php echo $userFormId; ?>">
                        <?php echo csrfField(); ?>

                        <?php if (isset($userErrors["form"])): ?>
                            <div class="admin-alert admin-alert--error admin-form__alert" role="alert">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 8v5M12 16h.01"/>
                                </svg>
                                <span><?php echo e($userErrors["form"]); ?></span>
                            </div>
                        <?php endif; ?>

                        <fieldset class="admin-form__fieldset">
                            <legend>Dane logowania</legend>
                            <div class="admin-form__grid">

                                <div class="admin-form__field">
                                    <label for="user-username">Nazwa użytkownika <span class="admin-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="user-username" name="username"
                                           value="<?php echo e((string)($userData["username"] ?? "")); ?>"
                                           minlength="3" maxlength="30" required autocomplete="off"
                                           placeholder="np. anna_k"
                                           class="<?php echo $uFieldInvalid("username"); ?>"<?php echo $uFieldDescribe("username"); ?>>
                                    <span class="admin-form__hint">3–30 znaków, unikalna nazwa logowania.</span>
                                    <?php echo $uFieldError("username"); ?>
                                </div>

                                <div class="admin-form__field">
                                    <label for="user-email">Adres e-mail <span class="admin-form__required" aria-hidden="true">*</span></label>
                                    <input type="email" id="user-email" name="email"
                                           value="<?php echo e((string)($userData["email"] ?? "")); ?>"
                                           maxlength="150" required autocomplete="off"
                                           placeholder="np. anna@przyklad.pl"
                                           class="<?php echo $uFieldInvalid("email"); ?>"<?php echo $uFieldDescribe("email"); ?>>
                                    <span class="admin-form__hint">Unikalny adres, używany do logowania i kontaktu.</span>
                                    <?php echo $uFieldError("email"); ?>
                                </div>

                                <div class="admin-form__field">
                                    <label for="user-password"><?php echo $isUserFormEdit ? "Nowe hasło (opcjonalnie)" : "Hasło"; ?> <?php if (!$isUserFormEdit): ?><span class="admin-form__required" aria-hidden="true">*</span><?php endif; ?></label>
                                    <input type="password" id="user-password" name="password"
                                           minlength="6" maxlength="200" autocomplete="new-password"
                                           <?php echo $isUserFormEdit ? "" : "required"; ?>
                                           class="<?php echo $uFieldInvalid("password"); ?>"<?php echo $uFieldDescribe("password"); ?>>
                                    <span class="admin-form__hint">
                                        <?php echo $isUserFormEdit ? "Pozostaw puste, aby nie zmieniać hasła." : "Minimum 6 znaków."; ?>
                                    </span>
                                    <?php echo $uFieldError("password"); ?>
                                </div>

                                <div class="admin-form__field">
                                    <label for="user-password2"><?php echo $isUserFormEdit ? "Powtórz nowe hasło" : "Powtórz hasło"; ?> <?php if (!$isUserFormEdit): ?><span class="admin-form__required" aria-hidden="true">*</span><?php endif; ?></label>
                                    <input type="password" id="user-password2" name="password2"
                                           minlength="6" maxlength="200" autocomplete="new-password"
                                           class="<?php echo $uFieldInvalid("password2"); ?>"<?php echo $uFieldDescribe("password2"); ?>>
                                    <span class="admin-form__hint"><?php echo $isUserFormEdit ? "Wypełnij tylko przy zmianie hasła." : "Wpisz hasło ponownie."; ?></span>
                                    <?php echo $uFieldError("password2"); ?>
                                </div>

                            </div>
                        </fieldset>

                        <fieldset class="admin-form__fieldset">
                            <legend>Rola i uprawnienia</legend>
                            <div class="admin-form__grid">

                                <div class="admin-form__field">
                                    <label for="user-role">Rola <span class="admin-form__required" aria-hidden="true">*</span></label>
                                    <select id="user-role" name="role"
                                            class="<?php echo $uFieldInvalid("role"); ?>"<?php echo $uFieldDescribe("role"); ?><?php echo $isSelfEdit ? " disabled" : ""; ?>>
                                        <?php foreach ($roleLabels as $roleValue => $roleLabel): ?>
                                            <option value="<?php echo e($roleValue); ?>"<?php echo ((string)($userData["role"] ?? "client") === $roleValue) ? " selected" : ""; ?>>
                                                <?php echo e($roleLabel); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php echo $uFieldError("role"); ?>
                                    <?php if ($isSelfEdit): ?>
                                        <span class="admin-form__hint">Nie możesz zmienić własnej roli — chroni to panel przed utratą ostatniego administratora. Zmiany nazwy, e-maila i hasła są dozwolone.</span>
                                    <?php else: ?>
                                        <span class="admin-form__hint"><strong>Administrator</strong> — pełny dostęp do panelu i zarządzania kontami. <strong>Klient</strong> — dostęp tylko do własnego panelu zgłoszeń.</span>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </fieldset>

                        <div class="admin-form__actions">
                            <button type="submit" class="admin-btn admin-btn--primary">
                                <?php if ($isUserFormEdit): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12.5 9.5 17 19 7.5"/>
                                    </svg>
                                    Zapisz zmiany
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                        <path d="M12 5v14M5 12h14"/>
                                    </svg>
                                    Dodaj użytkownika
                                <?php endif; ?>
                            </button>
                            <a href="admin.php#uzytkownicy" class="admin-btn admin-btn--secondary">Anuluj</a>
                            <?php if ($isUserFormEdit && !$isSelfEdit): ?>
                                <a href="admin.php?action=user-delete&amp;id=<?php echo $userFormId; ?>" class="admin-btn admin-btn--ghost admin-btn--danger-ghost">
                                    Usuń konto
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

            <?php elseif ($view === "delete" && $deleteRecord !== null): ?>
                <?php
                $deleteId          = (int)$deleteRecord["id"];
                $deleteStatus      = (string)$deleteRecord["status"];
                $deleteStatusLabel = $statusLabels[$deleteStatus] ?? $deleteStatus;
                $deleteStatusClass = $statusClasses[$deleteStatus] ?? "is-cancelled";
                $deleteDescription = $deleteRecord["description"] !== null ? trim((string)$deleteRecord["description"]) : "";
                ?>

                <div class="admin-page-head">
                    <div>
                        <p class="admin-eyebrow">Zgłoszenia</p>
                        <h1>Usuń zgłoszenie #<?php echo $deleteId; ?></h1>
                        <p>Sprawdź dane przed potwierdzeniem. Usunięcie rekordu jest nieodwracalne.</p>
                    </div>
                    <a href="admin.php#zgloszenia" class="admin-btn admin-btn--secondary">
                        ← Wróć do listy
                    </a>
                </div>

                <section class="admin-card admin-confirm" aria-labelledby="delete-title">
                    <div class="admin-confirm__head">
                        <span class="admin-confirm__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 7h16"/>
                                <path d="M9 7V4h6v3"/>
                                <path d="M6 7l1 13h10l1-13"/>
                                <path d="M10 11v6M14 11v6"/>
                            </svg>
                        </span>
                        <div>
                            <h2 id="delete-title">Czy na pewno usunąć to zgłoszenie?</h2>
                            <p>Rekord zostanie trwale usunięty z bazy danych. Tej operacji nie można cofnąć.</p>
                        </div>
                    </div>

                    <dl class="admin-summary">
                        <div class="admin-summary__item">
                            <dt>Klient</dt>
                            <dd>
                                <strong><?php echo e((string)$deleteRecord["name"]); ?></strong>
                                <span class="admin-cell-sub">
                                    <?php echo $deleteRecord["user_id"] !== null ? "Konto: " . e((string)$deleteRecord["username"]) : "Gość"; ?>
                                    · #<?php echo $deleteId; ?>
                                </span>
                            </dd>
                        </div>
                        <div class="admin-summary__item">
                            <dt>Kontakt</dt>
                            <dd>
                                <strong><?php echo e((string)$deleteRecord["email"]); ?></strong>
                                <span class="admin-cell-sub"><?php echo e((string)$deleteRecord["phone"]); ?></span>
                            </dd>
                        </div>
                        <div class="admin-summary__item">
                            <dt>Data wizyty</dt>
                            <dd><strong><?php echo e(adminFormatDate((string)$deleteRecord["visit_date"])); ?></strong></dd>
                        </div>
                        <div class="admin-summary__item">
                            <dt>Status</dt>
                            <dd>
                                <span class="status-badge <?php echo e($deleteStatusClass); ?>">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <?php echo e($deleteStatusLabel); ?>
                                </span>
                            </dd>
                        </div>
                        <div class="admin-summary__item">
                            <dt>Utworzono</dt>
                            <dd><strong><?php echo e(adminFormatDate((string)$deleteRecord["created_at"], true)); ?></strong></dd>
                        </div>
                        <div class="admin-summary__item admin-summary__item--wide">
                            <dt>Opis usterki</dt>
                            <dd>
                                <?php if ($deleteDescription !== ""): ?>
                                    <p class="admin-summary__text"><?php echo nl2br(e($deleteDescription)); ?></p>
                                <?php else: ?>
                                    <span class="admin-summary__empty">Brak opisu</span>
                                <?php endif; ?>
                            </dd>
                        </div>
                    </dl>

                    <form method="post" action="admin.php" class="admin-confirm__actions">
                        <input type="hidden" name="form" value="appointment-delete">
                        <input type="hidden" name="id" value="<?php echo $deleteId; ?>">
                        <?php echo csrfField(); ?>
                        <button type="submit" class="admin-btn admin-btn--danger">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 7h16"/>
                                <path d="M9 7V4h6v3"/>
                                <path d="M6 7l1 13h10l1-13"/>
                                <path d="M10 11v6M14 11v6"/>
                            </svg>
                            Tak, usuń zgłoszenie
                        </button>
                        <a href="admin.php#zgloszenia" class="admin-btn admin-btn--secondary">Anuluj</a>
                    </form>
                </section>

            <?php elseif ($view === "user-delete" && $userDeleteRecord !== null): ?>
                <?php
                $deleteUserAccountId   = (int)$userDeleteRecord["id"];
                $deleteUserUsername    = (string)$userDeleteRecord["username"];
                $deleteUserEmail       = (string)$userDeleteRecord["email"];
                $deleteUserRole        = (string)$userDeleteRecord["role"];
                $deleteUserRoleLabel   = $roleLabels[$deleteUserRole] ?? $deleteUserRole;
                $deleteUserRoleClass   = $deleteUserRole === "admin" ? "is-admin" : "is-client";
                $deleteUserAppts       = 0;
                try {
                    $deleteUserAppts = countUserAppointments($deleteUserAccountId);
                } catch (RuntimeException $e) {
                    if ($dbError === "") {
                        $dbError = $e->getMessage();
                    }
                }
                ?>

                <div class="admin-page-head">
                    <div>
                        <p class="admin-eyebrow">Użytkownicy</p>
                        <h1>Usuń użytkownika #<?php echo $deleteUserAccountId; ?></h1>
                        <p>Sprawdź dane konta przed potwierdzeniem. Usunięcie konta jest nieodwracalne.</p>
                    </div>
                    <a href="admin.php#uzytkownicy" class="admin-btn admin-btn--secondary">
                        ← Wróć do listy
                    </a>
                </div>

                <section class="admin-card admin-confirm" aria-labelledby="user-delete-title">
                    <div class="admin-confirm__head">
                        <span class="admin-confirm__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="m17 8 5 5M22 8l-5 5"/>
                            </svg>
                        </span>
                        <div>
                            <h2 id="user-delete-title">Czy na pewno usunąć to konto?</h2>
                            <p>Użytkownik natychmiast straci dostęp do serwisu. Konto zostanie trwale usunięte z bazy danych.</p>
                        </div>
                    </div>

                    <dl class="admin-summary">
                        <div class="admin-summary__item">
                            <dt>Użytkownik</dt>
                            <dd>
                                <strong><?php echo e($deleteUserUsername); ?></strong>
                                <span class="admin-cell-sub">ID: #<?php echo $deleteUserAccountId; ?></span>
                            </dd>
                        </div>
                        <div class="admin-summary__item">
                            <dt>E-mail</dt>
                            <dd><strong><?php echo e($deleteUserEmail); ?></strong></dd>
                        </div>
                        <div class="admin-summary__item">
                            <dt>Rola</dt>
                            <dd>
                                <span class="role-badge <?php echo e($deleteUserRoleClass); ?>">
                                    <?php echo e($deleteUserRoleLabel); ?>
                                </span>
                            </dd>
                        </div>
                        <div class="admin-summary__item">
                            <dt>Powiązane zgłoszenia</dt>
                            <dd>
                                <strong><?php echo $deleteUserAppts; ?></strong>
                                <span class="admin-cell-sub">pozostaną w bazie jako zgłoszenia gościa</span>
                            </dd>
                        </div>
                        <div class="admin-summary__item">
                            <dt>Dołączył</dt>
                            <dd><strong><?php echo e(adminFormatDate((string)$userDeleteRecord["created_at"])); ?></strong></dd>
                        </div>
                        <div class="admin-summary__item admin-summary__item--wide">
                            <dt>Co się stanie ze zgłoszeniami?</dt>
                            <dd>
                                <p class="admin-summary__text">
                                    Zgłoszenia nie zostaną usunięte — klucz obcy <code>ON DELETE SET NULL</code> sprawi,
                                    że staną się zgłoszeniami gościa i nadal będą widoczne na liście zgłoszeń.
                                </p>
                            </dd>
                        </div>
                    </dl>

                    <form method="post" action="admin.php" class="admin-confirm__actions">
                        <input type="hidden" name="form" value="user-delete">
                        <input type="hidden" name="id" value="<?php echo $deleteUserAccountId; ?>">
                        <?php echo csrfField(); ?>
                        <button type="submit" class="admin-btn admin-btn--danger">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 7h16"/>
                                <path d="M9 7V4h6v3"/>
                                <path d="M6 7l1 13h10l1-13"/>
                                <path d="M10 11v6M14 11v6"/>
                            </svg>
                            Tak, usuń konto
                        </button>
                        <a href="admin.php#uzytkownicy" class="admin-btn admin-btn--secondary">Anuluj</a>
                    </form>
                </section>

            <?php elseif ($view === "user-notfound"): ?>
                <div class="admin-page-head">
                    <div>
                        <p class="admin-eyebrow">Użytkownicy</p>
                        <h1>Nie znaleziono użytkownika</h1>
                        <p>Wskazane konto nie istnieje lub zostało już usunięte.</p>
                    </div>
                </div>

                <section class="admin-card">
                    <div class="admin-empty">
                        <span class="admin-empty__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="7"/>
                                <path d="m20 20-3.5-3.5"/>
                            </svg>
                        </span>
                        <h3>Brak takiego użytkownika</h3>
                        <p>Sprawdź, czy wybrane konto nie zostało w międzyczasie usunięte, i wróć do listy.</p>
                        <a href="admin.php#uzytkownicy" class="admin-btn admin-btn--primary">Wróć do listy użytkowników</a>
                    </div>
                </section>

            <?php else: ?>
                <div class="admin-page-head">
                    <div>
                        <p class="admin-eyebrow">Zgłoszenia</p>
                        <h1>Nie znaleziono zgłoszenia</h1>
                        <p>Wskazane zgłoszenie nie istnieje lub zostało już usunięte.</p>
                    </div>
                </div>

                <section class="admin-card">
                    <div class="admin-empty">
                        <span class="admin-empty__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="7"/>
                                <path d="m20 20-3.5-3.5"/>
                            </svg>
                        </span>
                        <h3>Brak takiego zgłoszenia</h3>
                        <p>Sprawdź, czy wybrane zgłoszenie nie zostało w międzyczasie usunięte, i wróć do listy.</p>
                        <a href="admin.php#zgloszenia" class="admin-btn admin-btn--primary">Wróć do listy zgłoszeń</a>
                    </div>
                </section>
            <?php endif; ?>

            <footer class="admin-footer">
                <p>&copy; <?php echo date("Y"); ?> AutoSerwis Kowalski · Panel administracyjny</p>
            </footer>

        </main>
    </div>
</div>

<script src="assets/js/admin.js"></script>
</body>
</html>
