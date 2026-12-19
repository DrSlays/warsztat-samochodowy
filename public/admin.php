<?php
// ============================================================
// PANEL ADMINISTRACYJNY — AutoSerwis Kowalski
// Dostęp tylko dla zalogowanych użytkowników z rolą "admin".
// ============================================================

require_once __DIR__ . "/../src/security.php";
require_once __DIR__ . "/../src/db.php";

startSecureSession();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$adminUsername = (string)($_SESSION["username"] ?? "administrator");
$adminRole     = (string)($_SESSION["role"] ?? "client");

// Zwykły klient nie ma dostępu do panelu administracyjnego
if ($adminRole !== "admin") {
    header("Location: panel.php");
    exit;
}

$statusLabels = [
    "new"         => "Nowe",
    "in_progress" => "W trakcie",
    "done"        => "Zakończone",
    "cancelled"   => "Anulowane",
];

$statusClasses = [
    "new"         => "is-new",
    "in_progress" => "is-progress",
    "done"        => "is-done",
    "cancelled"   => "is-cancelled",
];

$roleLabels = [
    "admin"  => "Administrator",
    "client" => "Klient",
];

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
$dbError = "";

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

    $users = $pdo->query(
        "SELECT id, username, email, role, created_at
         FROM users
         ORDER BY created_at DESC, id DESC
         LIMIT 6"
    )->fetchAll();
} catch (RuntimeException $e) {
    $dbError = $e->getMessage();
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
    <title>Panel administracyjny – AutoSerwis Kowalski</title>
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
                    <a href="admin.php" class="admin-nav__link is-active" aria-current="page">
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
                    <a href="#zgloszenia" class="admin-nav__link">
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
                    <a href="#uzytkownicy" class="admin-nav__link">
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
                <strong>Pulpit</strong>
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
                        <p>Zgłoszenia z formularza kontaktowego — sortowane od najnowszych.</p>
                    </div>
                    <span class="admin-pill">
                        <?php echo $filteredTotal; ?> <?php echo e($filteredLabel); ?>
                    </span>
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
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <caption class="sr-only">Lista zgłoszeń klientów</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Klient</th>
                                    <th scope="col">Kontakt</th>
                                    <th scope="col">Data wizyty</th>
                                    <th scope="col">Opis usterki</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Utworzono</th>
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
                        <h2 id="users-title">Użytkownicy</h2>
                        <p>Ostatnio zarejestrowane konta w serwisie.</p>
                    </div>
                    <span class="admin-pill"><?php echo $totalUsers; ?> <?php echo e(adminPlural($totalUsers, "konto", "konta", "kont")); ?></span>
                </div>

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
                        <h3>Brak użytkowników</h3>
                        <p>Konta zarejestrowane na stronie pojawią się w tym miejscu.</p>
                    </div>
                <?php else: ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table admin-table--users">
                            <caption class="sr-only">Ostatnio zarejestrowani użytkownicy</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Użytkownik</th>
                                    <th scope="col">E-mail</th>
                                    <th scope="col">Rola</th>
                                    <th scope="col">Dołączył</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <?php
                                    $userRole = (string)$user["role"];
                                    $userRoleLabel = $roleLabels[$userRole] ?? $userRole;
                                    $userRoleClass = $userRole === "admin" ? "is-admin" : "is-client";
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="admin-client">
                                                <span class="admin-client__avatar" aria-hidden="true">
                                                    <?php echo e(adminInitials((string)$user["username"])); ?>
                                                </span>
                                                <div>
                                                    <strong><?php echo e((string)$user["username"]); ?></strong>
                                                    <span class="admin-client__meta">ID: #<?php echo (int)$user["id"]; ?></span>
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
                                            <span class="admin-date"><?php echo e(adminFormatDate((string)$user["created_at"])); ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            </section>

            <footer class="admin-footer">
                <p>&copy; <?php echo date("Y"); ?> AutoSerwis Kowalski · Panel administracyjny</p>
            </footer>

        </main>
    </div>
</div>

<script src="assets/js/admin.js"></script>
</body>
</html>
