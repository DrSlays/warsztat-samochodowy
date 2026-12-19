<?php
session_start();
require_once __DIR__ . "/../src/auth.php";

// Если уже залогинен — на главную
if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$errors  = [];
$success = "";

$username = "";
$email    = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $email    = trim($_POST["email"]    ?? "");
    $password = $_POST["password"]        ?? "";
    $password2 = $_POST["password2"]      ?? "";

    // ---- Валидация ----

    if ($username === "") {
        $errors["username"] = "Podaj nazwę użytkownika";
    } elseif (strlen($username) < 3) {
        $errors["username"] = "Nazwa musi mieć co najmniej 3 znaki";
    } elseif (findUserByUsername($username) !== null) {
        $errors["username"] = "Ta nazwa jest już zajęta";
    }

    if ($email === "") {
        $errors["email"] = "Podaj adres e-mail";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors["email"] = "Nieprawidłowy adres e-mail";
    }

    if ($password === "") {
        $errors["password"] = "Podaj hasło";
    } elseif (strlen($password) < 6) {
        $errors["password"] = "Hasło musi mieć co najmniej 6 znaków";
    }

    if ($password !== $password2) {
        $errors["password2"] = "Hasła nie są identyczne";
    }

    // ---- Если ошибок нет — создаём пользователя ----

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $id   = addUser($username, $email, $hash, "client");

        // Логиним сразу после регистрации
        $_SESSION["user_id"]  = $id;
        $_SESSION["username"] = $username;
        $_SESSION["role"]     = "client";

        header("Location: index.php");
        exit;
    }
}
?>
<?php
require __DIR__ . "/../src/header.php";
?>
        <section>
            <h2>Rejestracja</h2>

            <form method="post" action="register.php" class="booking-form">

                <div class="form-group">
                    <label for="username">Nazwa użytkownika</label>
                    <input type="text" id="username" name="username"
                           value="<?php echo htmlspecialchars($username); ?>"
                           placeholder="np. anna_k">
                    <span class="error"><?php echo htmlspecialchars($errors["username"] ?? ""); ?></span>
                </div>

                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email"
                           value="<?php echo htmlspecialchars($email); ?>"
                           placeholder="jan@przyklad.pl">
                    <span class="error"><?php echo htmlspecialchars($errors["email"] ?? ""); ?></span>
                </div>

                <div class="form-group">
                    <label for="password">Hasło</label>
                    <input type="password" id="password" name="password" placeholder="min. 6 znaków">
                    <span class="error"><?php echo htmlspecialchars($errors["password"] ?? ""); ?></span>
                </div>

                <div class="form-group">
                    <label for="password2">Powtórz hasło</label>
                    <input type="password" id="password2" name="password2">
                    <span class="error"><?php echo htmlspecialchars($errors["password2"] ?? ""); ?></span>
                </div>

                <button type="submit" class="btn-submit">Zarejestruj się</button>
            </form>

            <p style="margin-top: 15px;">
                Masz już konto? <a href="login.php">Zaloguj się</a>
            </p>
        </section>
<?php require __DIR__ . "/../src/footer.php"; ?>