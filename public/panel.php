<?php
session_start();

// ЗАЩИТА: если не залогинен — на страницу логина
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION["username"];
$role     = $_SESSION["role"];
?>
<?php
require __DIR__ . "/../src/header.php";
?>
        <section>
            <h2>Witaj, <?php echo htmlspecialchars($username); ?>!</h2>
            <p>Jesteś zalogowany jako <strong><?php echo htmlspecialchars($username); ?></strong>
               (rola: <?php echo htmlspecialchars($role); ?>).</p>
            <p><em>Tu pojawi się panel administracyjny w kolejnych tygodniach.</em></p>
        </section>
<?php require __DIR__ . "/../src/footer.php"; ?>