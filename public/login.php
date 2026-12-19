<?php
session_start();
require_once __DIR__ . "/../src/auth.php";

if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$errors   = [];
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"]     ?? "";

    if ($username === "") {
        $errors["username"] = "Podaj nazwę użytkownika";
    }
    if ($password === "") {
        $errors["password"] = "Podaj hasło";
    }

    if (empty($errors)) {
        $user = findUserByUsername($username);

        // ВАЖНО: одинаковое сообщение при неверном логине и пароле —
        // чтобы не подсказывать злоумышленнику, существует ли такой пользователь
        if ($user === null || !password_verify($password, $user["password_hash"])) {
            $errors["form"] = "Nieprawidłowa nazwa użytkownika lub hasło";
        } else {
            // Успешный вход — сохраняем в сессию
            $_SESSION["user_id"]  = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"]     = $user["role"];

            header("Location: index.php");
            exit;
        }
    }
}
?>
<?php
require __DIR__ . "/../src/header.php";
?>
        <section>
            <h2>Logowanie</h2>

            <?php if (isset($errors["form"])): ?>
                <p class="error" style="font-size: 15px; margin-bottom: 15px;">
                    <?php echo htmlspecialchars($errors["form"]); ?>
                </p>
            <?php endif; ?>

            <form method="post" action="login.php" class="booking-form">

                <div class="form-group">
                    <label for="username">Nazwa użytkownika</label>
                    <input type="text" id="username" name="username"
                           value="<?php echo htmlspecialchars($username); ?>">
                    <span class="error"><?php echo htmlspecialchars($errors["username"] ?? ""); ?></span>
                </div>

                <div class="form-group">
                    <label for="password">Hasło</label>
                    <input type="password" id="password" name="password">
                    <span class="error"><?php echo htmlspecialchars($errors["password"] ?? ""); ?></span>
                </div>

                <button type="submit" class="btn-submit">Zaloguj się</button>
            </form>

            <p style="margin-top: 15px;">
                Nie masz konta? <a href="register.php">Zarejestruj się</a>
            </p>
        </section>
<?php require __DIR__ . "/../src/footer.php"; ?>