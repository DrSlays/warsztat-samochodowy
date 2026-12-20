<?php
require_once __DIR__ . "/../src/security.php";
require_once __DIR__ . "/../src/auth.php";
require_once __DIR__ . "/../src/users.php";

startSecureSession();

// Dostęp tylko dla zalogowanych.
requireLogin();

$username = (string)($_SESSION["username"] ?? "użytkowniku");
$role     = (string)($_SESSION["role"] ?? "client");
$roleLabels = userRoleLabels();
$roleLabel  = $roleLabels[$role] ?? $role;
$userId   = (int)$_SESSION["user_id"];

$flash = takeFlash();

$appointments = [];
$dbError = "";

try {
    $stmt = getDb()->prepare(
        "SELECT id, visit_date, description, status
         FROM appointments
         WHERE user_id = ?
         ORDER BY created_at DESC"
    );
    $stmt->execute([$userId]);
    $appointments = $stmt->fetchAll();
} catch (RuntimeException $e) {
    $dbError = $e->getMessage();
}

$statusLabels = [
    "new"         => "Nowe",
    "in_progress" => "W trakcie",
    "done"        => "Zakończone",
    "cancelled"   => "Anulowane",
];
?>
<?php
$pageTitle = "Panel – AutoSerwis Kowalski";
require __DIR__ . "/../src/header.php";
?>
        <section>
            <h2>Witaj, <?php echo htmlspecialchars($username); ?>!</h2>
            <p>Jesteś zalogowany jako <strong><?php echo htmlspecialchars($username); ?></strong>
               (rola: <?php echo htmlspecialchars($roleLabel); ?>).</p>

            <?php if ($flash !== null): ?>
                <p class="<?php echo $flash["type"] === "error" ? "error" : "success-message visible"; ?>" role="<?php echo $flash["type"] === "error" ? "alert" : "status"; ?>" style="margin-bottom: 15px;">
                    <?php echo htmlspecialchars($flash["message"]); ?>
                </p>
            <?php endif; ?>

            <?php if ($role === "admin"): ?>
                <p style="margin-bottom: 18px;">
                    <a href="admin.php" class="btn-submit" style="display: inline-block; text-decoration: none;">
                        Przejdź do panelu administratora
                    </a>
                </p>
            <?php endif; ?>

            <h3>Twoje zgłoszenia</h3>

            <?php if ($dbError !== ""): ?>
                <p class="error"><?php echo htmlspecialchars($dbError); ?></p>
            <?php elseif (empty($appointments)): ?>
                <p>Nie masz jeszcze żadnych zgłoszeń.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($appointments as $appointment): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($appointment["visit_date"]); ?></strong>
                            – <?php echo htmlspecialchars($statusLabels[$appointment["status"]] ?? $appointment["status"]); ?>
                            <?php if ($appointment["description"] !== null && $appointment["description"] !== ""): ?>
                                <br><small><?php echo htmlspecialchars($appointment["description"]); ?></small>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($role !== "admin"): ?>
                <p><em>Masz pytania dotyczące zgłoszenia? Skontaktuj się z warsztatem przez stronę <a href="kontakt.php">Kontakt</a>.</em></p>
            <?php endif; ?>
        </section>
<?php require __DIR__ . "/../src/footer.php"; ?>