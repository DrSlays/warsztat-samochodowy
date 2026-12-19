<?php
require_once __DIR__ . "/../src/security.php";
require_once __DIR__ . "/../src/auth.php";

startSecureSession();

if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$errors = [];

$username = "";
$email    = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username  = trim($_POST["username"] ?? "");
    $email     = trim($_POST["email"]    ?? "");
    $password  = $_POST["password"]      ?? "";
    $password2 = $_POST["password2"]     ?? "";

    if (!isValidCsrfToken($_POST["csrf_token"] ?? null)) {
        $errors["form"] = "Nieprawidłowe lub wygasłe żądanie. Odśwież stronę i spróbuj ponownie.";
    } else {
        try {
            if ($username === "") {
                $errors["username"] = "Podaj nazwę użytkownika";
            } elseif (mb_strlen($username) < 3) {
                $errors["username"] = "Nazwa musi mieć co najmniej 3 znaki";
            } elseif (mb_strlen($username) > 30) {
                $errors["username"] = "Nazwa może mieć maksymalnie 30 znaków";
            } elseif (findUserByUsername($username) !== null) {
                $errors["username"] = "Ta nazwa jest już zajęta";
            }

            if ($email === "") {
                $errors["email"] = "Podaj adres e-mail";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors["email"] = "Nieprawidłowy adres e-mail";
            } elseif (mb_strlen($email) > 150) {
                $errors["email"] = "Adres e-mail jest zbyt długi";
            } elseif (findUserByEmail($email) !== null) {
                $errors["email"] = "Ten adres e-mail jest już używany";
            }

            if ($password === "") {
                $errors["password"] = "Podaj hasło";
            } elseif (mb_strlen($password) < 6) {
                $errors["password"] = "Hasło musi mieć co najmniej 6 znaków";
            } elseif (mb_strlen($password) > 200) {
                $errors["password"] = "Hasło może mieć maksymalnie 200 znaków";
            }

            if ($password !== $password2) {
                $errors["password2"] = "Hasła nie są identyczne";
            }

            // ---- Если ошибок нет — создаём пользователя ----
            if (empty($errors)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $id = addUser($username, $email, $hash, "client");

                session_regenerate_id(true);
                rotateCsrfToken();

                // Логиним сразу после регистрации
                $_SESSION["user_id"]  = $id;
                $_SESSION["username"] = $username;
                $_SESSION["role"]     = "client";

                header("Location: index.php");
                exit;
            }
        } catch (RuntimeException $e) {
            $errors["form"] = $e->getMessage();
        }
    }
}
?>
<?php
$pageTitle = "Rejestracja – AutoSerwis Kowalski";
require __DIR__ . "/../src/header.php";
?>
        <section>
            <h2>Rejestracja</h2>

            <?php if (isset($errors["form"])): ?>
                <p class="error" style="font-size: 15px; margin-bottom: 15px;">
                    <?php echo e($errors["form"]); ?>
                </p>
            <?php endif; ?>

            <form method="post" action="register.php" class="booking-form">
                <?php echo csrfField(); ?>

                <div class="form-group">
                    <label for="username">Nazwa użytkownika</label>
                    <input type="text" id="username" name="username"
                           value="<?php echo e($username); ?>"
                           placeholder="np. anna_k" maxlength="30">
                    <span class="error"><?php echo e($errors["username"] ?? ""); ?></span>
                </div>

                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email"
                           value="<?php echo e($email); ?>"
                           placeholder="jan@przyklad.pl" maxlength="150">
                    <span class="error"><?php echo e($errors["email"] ?? ""); ?></span>
                </div>

                <div class="form-group">
                    <label for="password">Hasło</label>
                    <input type="password" id="password" name="password" placeholder="min. 6 znaków" maxlength="200">
                    <span class="error"><?php echo e($errors["password"] ?? ""); ?></span>
                </div>

                <div class="form-group">
                    <label for="password2">Powtórz hasło</label>
                    <input type="password" id="password2" name="password2" maxlength="200">
                    <span class="error"><?php echo e($errors["password2"] ?? ""); ?></span>
                </div>

                <button type="submit" class="btn-submit">Zarejestruj się</button>
            </form>

            <p style="margin-top: 15px;">
                Masz już konto? <a href="login.php">Zaloguj się</a>
            </p>
        </section>
<?php require __DIR__ . "/../src/footer.php"; ?>
