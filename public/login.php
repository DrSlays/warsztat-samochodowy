<?php
require_once __DIR__ . "/../src/security.php";
require_once __DIR__ . "/../src/auth.php";

startSecureSession();

if (isLoggedIn()) {

    header("Location: " . (isAdmin() ? "admin.php" : "index.php"));
    exit;
}

// Komunikaty jednorazowe
$flash = takeFlash();

$errors   = [];
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"]     ?? "";

    if (!isValidCsrfToken($_POST["csrf_token"] ?? null)) {
        $errors["form"] = "Nieprawidłowe lub wygasłe żądanie. Odśwież stronę i spróbuj ponownie.";
    } else {
        if ($username === "") {
            $errors["username"] = "Podaj nazwę użytkownika";
        }
        if ($password === "") {
            $errors["password"] = "Podaj hasło";
        }

        if (empty($errors)) {
            try {
                $user = findUserByUsername($username);

                // Фиктивный хеш: password_verify() выполняется всегда
                $dummyHash = '$2y$10$17R3Dg4nPpQLEsy1So4vYOy4z7rjrA36i4qEPqk0K5xBaVoEuO7QG';
                $hash      = $user["password_hash"] ?? $dummyHash;
                $passwordOk = password_verify($password, $hash);

                if ($user === null || !$passwordOk) {
                    $errors["form"] = "Nieprawidłowa nazwa użytkownika lub hasło";
                } else {

                    session_regenerate_id(true);
                    rotateCsrfToken();

                    $_SESSION["user_id"]  = (int)$user["id"];
                    $_SESSION["username"] = $user["username"];
                    $_SESSION["role"]     = $user["role"] ?? "client";

                    // Administrator od razu trafia do panelu administracyjnego
                    $redirect = $_SESSION["role"] === "admin" ? "admin.php" : "index.php";
                    header("Location: " . $redirect);
                    exit;
                }
            } catch (RuntimeException $e) {
                $errors["form"] = $e->getMessage();
            }
        }
    }
}
?>
<?php
$pageTitle = "Logowanie – AutoSerwis Kowalski";
require __DIR__ . "/../src/header.php";
?>
        <section>
            <h2>Logowanie</h2>

            <?php if ($flash !== null): ?>
                <p class="<?php echo $flash["type"] === "error" ? "error" : "success-message visible"; ?>" role="<?php echo $flash["type"] === "error" ? "alert" : "status"; ?>" style="font-size: 15px; margin-bottom: 15px;">
                    <?php echo e($flash["message"]); ?>
                </p>
            <?php endif; ?>

            <?php if (isset($errors["form"])): ?>
                <p class="error" style="font-size: 15px; margin-bottom: 15px;">
                    <?php echo e($errors["form"]); ?>
                </p>
            <?php endif; ?>

            <form method="post" action="login.php" class="booking-form">
                <?php echo csrfField(); ?>

                <div class="form-group">
                    <label for="username">Nazwa użytkownika</label>
                    <input type="text" id="username" name="username"
                           value="<?php echo e($username); ?>" maxlength="30">
                    <span class="error"><?php echo e($errors["username"] ?? ""); ?></span>
                </div>

                <div class="form-group">
                    <label for="password">Hasło</label>
                    <input type="password" id="password" name="password" maxlength="200">
                    <span class="error"><?php echo e($errors["password"] ?? ""); ?></span>
                </div>

                <button type="submit" class="btn-submit">Zaloguj się</button>
            </form>

            <p style="margin-top: 15px;">
                Nie masz konta? <a href="register.php">Zarejestruj się</a>
            </p>
        </section>
<?php require __DIR__ . "/../src/footer.php"; ?>
