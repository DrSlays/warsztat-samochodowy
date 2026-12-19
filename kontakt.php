<?php
// ========================================
// ОБРАБОТКА ФОРМЫ ЗАПИСИ (на сервере)
// ========================================

session_start();

// Значения по умолчанию (чтобы форма не "падала" при первом открытии)
$name        = "";
$email       = "";
$phone       = "";
$date        = "";
$description = "";
$errors      = [];

// Забираем flash-сообщение (покажется один раз после успешной отправки)
$flash = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);   // сразу удаляем — покажем только один раз

// Обрабатываем только если форма была отправлена (POST)
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Забираем данные из формы, убираем лишние пробелы
    $name        = trim($_POST["client-name"]  ?? "");
    $email       = trim($_POST["client-email"] ?? "");
    $phone       = trim($_POST["client-phone"] ?? "");
    $date        = trim($_POST["visit-date"]   ?? "");
    $description = trim($_POST["description"]  ?? "");

    // ---- ВАЛИДАЦИЯ ----

    // 1. Имя
    if ($name === "") {
        $errors["client-name"] = "Podaj imię i nazwisko";
    }

    // 2. Email — проверяем серьёзнее, чем JS
    if ($email === "") {
        $errors["client-email"] = "Podaj adres e-mail";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors["client-email"] = "Nieprawidłowy adres e-mail";
    }

    // 3. Телефон
    if ($phone === "") {
        $errors["client-phone"] = "Podaj numer telefonu";
    } else {
        // убираем всё, кроме цифр, и смотрим длину
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($digits) < 9) {
            $errors["client-phone"] = "Numer musi mieć co najmniej 9 cyfr";
        }
    }

    // 4. Дата — не пустая и не в прошлом
    if ($date === "") {
        $errors["visit-date"] = "Wybierz datę wizyty";
    } elseif ($date < date("Y-m-d")) {
        $errors["visit-date"] = "Data nie może być w przeszłości";
    }

    // ---- Если ошибок нет — сохраняем и перенаправляем ----

    if (empty($errors)) {
        $dataDir = __DIR__ . "/data";
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0755, true);
        }

        $entry = [
            "submitted"   => date("Y-m-d H:i:s"),
            "name"        => $name,
            "email"       => $email,
            "phone"       => $phone,
            "visit_date"  => $date,
            "description" => $description,
        ];

        // JSONL: одна строка — один JSON-объект. Легко дописывать и читать.
        $line = json_encode($entry, JSON_UNESCAPED_UNICODE) . "\n";
        file_put_contents($dataDir . "/zgloszenia.jsonl", $line, FILE_APPEND);

        // PRG: Post → Redirect → Get. Ставим flash и уходим.
        $_SESSION["flash"] = "Dziękujemy! Skontaktujemy się w ciągu 24 godzin.";
        header("Location: kontakt.php");
        exit;
    }
}
?>

<!DOCTYPE html> 
<html lang="pl">

    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>AutoSerwis Kowalski – Kontakt</title>
    </head>

    <body>

            <!-- Меню навигации -->
             
            <header class="site-header">
                <h1>AutoSerwis Kowalski</h1>
                <p class="tagline">Twój warsztat samochodowy w mieście</p>
             </header>

             <nav class="site-nav">
                <button class="nav-toggle" aria-label="Menu">☰</button>

                <ul>
                    <li><a href="index.html">Strona główna</a></li>
                    <li><a href="offerta.html">Oferta usług</a></li>
                    <li><a href="cennik.html">Cennik</a></li>
                    <li><a href="galeria.html">Galeria</a></li>
                    <li><a href="kontakt.php">Kontakt</a></li>
                    <li><a href="kalkulator.php">Kalkulator</a></li>
                </ul>
             </nav>

             <!-- Основное содержимое -->
        
        <main>
            <section>
                <h2>Kontakt</h2>

                <h3>Dane kontaktowe</h3>
                <p class="site-nav">
                    AutoSerwis Kowalski<br>
                    ul. Warsztatowa 12<br>
                    00-001 Miasto
                </p>

                <p class="site-nav">Telefon: <strong>+48 123 456 789</strong></p>
                <p class="site-nav">E-mail: <a href="mailto:kontakt@autoserwis.pl">kontakt@autoserwis.pl</a></p>

                <h3>Godziny otwarcia</h3>
                <ul>
                    <li>Poniedziałek – Piątek: 8:00 – 18:00</li>
                    <li>Sobota: 9:00 – 14:00</li>
                    <li>Niedziela: nieczynne</li>
                </ul>

                <p class="site-nav"><em>(Tu pojawi się formularz kontaktowy – dodamy go później.)</em></p>
            </section>

            <section>
                <h2>Umów wizytę</h2>
                <p>Wypełnij formularz, a skontaktujemy się z Tobą w ciągu 24 godzin.</p>

                <form id="booking-form" class="booking-form" method="post" action="kontakt.php" novalidate>

                    <div class="form-group">
                        <label for="client-name">Imię i nazwisko</label>
                        <input type="text" id="client-name" name="client-name"
                            value="<?php echo htmlspecialchars($name); ?>"
                            placeholder="Jan Kowalski">
                        <span class="error" id="error-name"><?php echo htmlspecialchars($errors["client-name"] ?? ""); ?></span>
                    </div>

                    <div class="form-group">
                        <label for="client-email">E-mail</label>
                        <input type="email" id="client-email" name="client-email"
                            value="<?php echo htmlspecialchars($email); ?>"
                            placeholder="jan@przyklad.pl">
                        <span class="error" id="error-email"><?php echo htmlspecialchars($errors["client-email"] ?? ""); ?></span>
                    </div>

                    <div class="form-group">
                        <label for="client-phone">Telefon</label>
                        <input type="tel" id="client-phone" name="client-phone"
                            value="<?php echo htmlspecialchars($phone); ?>"
                            placeholder="+48 123 456 789">
                        <span class="error" id="error-phone"><?php echo htmlspecialchars($errors["client-phone"] ?? ""); ?></span>
                    </div>

                    <div class="form-group">
                        <label for="visit-date">Data wizyty</label>
                        <input type="date" id="visit-date" name="visit-date"
                            value="<?php echo htmlspecialchars($date); ?>">
                        <span class="error" id="error-date"><?php echo htmlspecialchars($errors["visit-date"] ?? ""); ?></span>
                    </div>

                    <div class="form-group">
                        <label for="description">Opis usterki</label>
                        <textarea id="description" name="description" rows="4"
                            placeholder="Krótki opis problemu..."><?php echo htmlspecialchars($description); ?></textarea>
                    </div>

                    <button type="submit" class="btn-submit">Wyślij zgłoszenie</button>

                    <?php if ($flash !== ""): ?>
                        <p class="success-message visible"><?php echo htmlspecialchars($flash); ?></p>
                    <?php endif; ?>

                </form>
            </section>
        </main>

            <!-- Подвал -->
            <footer> 
                <p class="site-nav">&copy; 2024 AutoSerwis Kowalski. Wszelkie prawa zastrzeżone</p>
            </footer>

        
            <script src="script.js"></script>
            <script src="menu.js"></script>
            <script src="form.js"></script>
</body>
    </body>

</html>