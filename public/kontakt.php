<?php
// ========================================
// ОБРАБОТКА ФОРМЫ ЗАПИСИ
// ========================================

session_start();

$name        = "";
$email       = "";
$phone       = "";
$date        = "";
$description = "";
$errors      = [];

$flash = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name        = trim($_POST["client-name"]  ?? "");
    $email       = trim($_POST["client-email"] ?? "");
    $phone       = trim($_POST["client-phone"] ?? "");
    $date        = trim($_POST["visit-date"]   ?? "");
    $description = trim($_POST["description"]  ?? "");

    // ---- ВАЛИДАЦИЯ ----

    // 1. Имя
    if ($name === "") {
        $errors["client-name"] = "Podaj imię i nazwisko";
    } elseif (mb_strlen($name) > 100) {
        $errors["client-name"] = "Imię i nazwisko może mieć maksymalnie 100 znaków";
    }

    // 2. Email
    if ($email === "") {
        $errors["client-email"] = "Podaj adres e-mail";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors["client-email"] = "Nieprawidłowy adres e-mail";
    } elseif (mb_strlen($email) > 150) {
        $errors["client-email"] = "Adres e-mail jest zbyt długi";
    }

    // 3. Телефон
    if ($phone === "") {
        $errors["client-phone"] = "Podaj numer telefonu";
    } else {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($digits) < 9) {
            $errors["client-phone"] = "Numer musi mieć co najmniej 9 cyfr";
        } elseif (strlen($digits) > 15) {
            $errors["client-phone"] = "Numer może mieć maksymalnie 15 cyfr";
        }
    }

    // 4. Дата — проверяем и формат, и что она не в прошлом
    if ($date === "") {
        $errors["visit-date"] = "Wybierz datę wizyty";
    } else {
        $parsedDate = DateTime::createFromFormat("Y-m-d", $date);
        $isValidDate = $parsedDate !== false && $parsedDate->format("Y-m-d") === $date;

        if (!$isValidDate) {
            $errors["visit-date"] = "Nieprawidłowa data wizyty";
        } elseif ($date < date("Y-m-d")) {
            $errors["visit-date"] = "Data nie może być w przeszłości";
        }
    }

    // 5. Описание
    if (mb_strlen($description) > 2000) {
        $errors["description"] = "Opis może mieć maksymalnie 2000 znaków";
    }

    if (empty($errors)) {
        $dataDir = __DIR__ . "/../data";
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

        // JSONL: одна строка — один JSON-объект.
        $line = json_encode($entry, JSON_UNESCAPED_UNICODE);
        $saved = false;

        if ($line !== false) {
            $line .= "\n";

            // LOCK_EX — защита от одновременной записи из нескольких запросов
            $handle = @fopen($dataDir . "/zgloszenia.jsonl", "ab");
            if ($handle !== false && flock($handle, LOCK_EX)) {
                $written = fwrite($handle, $line);
                fflush($handle);
                flock($handle, LOCK_UN);
                fclose($handle);
                $saved = $written !== false && $written === strlen($line);
            } elseif ($handle !== false) {
                fclose($handle);
            }
        }

        if (!$saved) {
            $errors["form"] = "Nie udało się zapisać zgłoszenia. Spróbuj ponownie później.";
        } else {
            // PRG: Post → Redirect → Get. Ставим flash и уходим.
            $_SESSION["flash"] = "Dziękujemy! Skontaktujemy się w ciągu 24 godzin.";
            header("Location: kontakt.php");
            exit;
        }
    }
}
?>

<?php
$pageTitle  = "Kontakt – AutoSerwis Kowalski";
$pageScript = "form.js";
require __DIR__ . "/../src/header.php";
?>
            <section>
                <h2>Kontakt</h2>

                <h3>Dane kontaktowe</h3>
                <p>
                    AutoSerwis Kowalski<br>
                    ul. Warsztatowa 12<br>
                    00-001 Miasto
                </p>

                <p>Telefon: <strong>+48 123 456 789</strong></p>
                <p>E-mail: <a href="mailto:kontakt@autoserwis.pl">kontakt@autoserwis.pl</a></p>

                <h3>Godziny otwarcia</h3>
                <ul>
                    <li>Poniedziałek – Piątek: 8:00 – 18:00</li>
                    <li>Sobota: 9:00 – 14:00</li>
                    <li>Niedziela: nieczynne</li>
                </ul>

                <p><em>Formularz kontaktowy znajdziesz poniżej.</em></p>
            </section>

            <section>
                <h2>Umów wizytę</h2>
                <p>Wypełnij formularz, a skontaktujemy się z Tobą w ciągu 24 godzin.</p>

                <form id="booking-form" class="booking-form" method="post" action="kontakt.php" novalidate>

                    <div class="form-group">
                        <label for="client-name">Imię i nazwisko</label>
                        <input type="text" id="client-name" name="client-name"
                            value="<?php echo htmlspecialchars($name); ?>"
                            placeholder="Jan Kowalski" maxlength="100">
                        <span class="error" id="error-name"><?php echo htmlspecialchars($errors["client-name"] ?? ""); ?></span>
                    </div>

                    <div class="form-group">
                        <label for="client-email">E-mail</label>
                        <input type="email" id="client-email" name="client-email"
                            value="<?php echo htmlspecialchars($email); ?>"
                            placeholder="jan@przyklad.pl" maxlength="150">
                        <span class="error" id="error-email"><?php echo htmlspecialchars($errors["client-email"] ?? ""); ?></span>
                    </div>

                    <div class="form-group">
                        <label for="client-phone">Telefon</label>
                        <input type="tel" id="client-phone" name="client-phone"
                            value="<?php echo htmlspecialchars($phone); ?>"
                            placeholder="+48 123 456 789" maxlength="25">
                        <span class="error" id="error-phone"><?php echo htmlspecialchars($errors["client-phone"] ?? ""); ?></span>
                    </div>

                    <div class="form-group">
                        <label for="visit-date">Data wizyty</label>
                        <input type="date" id="visit-date" name="visit-date"
                            value="<?php echo htmlspecialchars($date); ?>"
                            min="<?php echo date("Y-m-d"); ?>">
                        <span class="error" id="error-date"><?php echo htmlspecialchars($errors["visit-date"] ?? ""); ?></span>
                    </div>

                    <div class="form-group">
                        <label for="description">Opis usterki</label>
                        <textarea id="description" name="description" rows="4"
                            placeholder="Krótki opis problemu..." maxlength="2000"><?php echo htmlspecialchars($description); ?></textarea>
                        <span class="error" id="error-description"><?php echo htmlspecialchars($errors["description"] ?? ""); ?></span>
                    </div>

                    <button type="submit" class="btn-submit">Wyślij zgłoszenie</button>

                    <?php if (isset($errors["form"])): ?>
                        <p class="error" style="font-size: 15px; margin-top: 15px;">
                            <?php echo htmlspecialchars($errors["form"]); ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($flash !== ""): ?>
                        <p class="success-message visible"><?php echo htmlspecialchars($flash); ?></p>
                    <?php endif; ?>

                </form>
            </section>
<?php require __DIR__ . "/../src/footer.php"; ?>