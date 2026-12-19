<?php
require_once __DIR__ . "/security.php";
startSecureSession();

$currentUser = $_SESSION["username"] ?? null;
$currentRole = $_SESSION["role"]     ?? null;
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? "AutoSerwis Kowalski"); ?></title>
    <link rel="stylesheet" href="style.css">
    <?php if (!empty($pageStyle)): ?>
        <link rel="stylesheet" href="<?php echo htmlspecialchars($pageStyle); ?>">
    <?php endif; ?>
</head>
<body>

    <header class="site-header">
        <h1>AutoSerwis Kowalski</h1>
        <p class="tagline"><?php echo htmlspecialchars($pageTagline ?? "Twój warsztat samochodowy w mieście"); ?></p>
    </header>

    <nav class="site-nav">
        <button class="nav-toggle" aria-label="Menu">☰</button>
        <ul>
            <li><a href="index.php">Strona główna</a></li>
            <li><a href="oferta.php">Oferta usług</a></li>
            <li><a href="cennik.php">Cennik</a></li>
            <li><a href="galeria.php">Galeria</a></li>
            <li><a href="kontakt.php">Kontakt</a></li>
            <li><a href="kalkulator.php">Kalkulator</a></li>

            <?php if ($currentUser !== null): ?>
                <?php if ($currentRole === "admin"): ?>
                    <li><a href="admin.php">Panel administratora</a></li>
                <?php else: ?>
                    <li><a href="panel.php">Panel (<?php echo e($currentUser); ?>)</a></li>
                <?php endif; ?>
                <li>
                    <form method="post" action="logout.php" class="logout-form">
                        <?php echo csrfField(); ?>
                        <button type="submit" class="nav-link-button">Wyloguj</button>
                    </form>
                </li>
            <?php else: ?>
                <li><a href="login.php">Zaloguj</a></li>
                <li><a href="register.php">Rejestracja</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <main class="site-main">