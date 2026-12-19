<?php
$prices = [
    "mechanika"      => 150,
    "diagnostyka"    => 200,
    "elektryka"      => 180,
    "blacharstwo"    => 220,
];

// Переменные для результата
$result  = null;
$error   = "";
$service = "";
$hours   = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $service = trim($_POST["service"] ?? "");
    $hours   = trim($_POST["hours"]   ?? "");

    // Разрешаем ввод дробных часов и через запятую, и через точку
    $hoursForCalc = str_replace(",", ".", $hours);
    $hoursValue   = is_numeric($hoursForCalc) ? (float)$hoursForCalc : null;

    // Валидация
    if ($service === "" || !isset($prices[$service])) {
        $error = "Wybierz prawidłową usługę.";
    } elseif ($hoursValue === null || !is_finite($hoursValue) || $hoursValue <= 0 || $hoursValue > 1000) {
        $error = "Podaj liczbę godzin większą od zera (maksymalnie 1000).";
    } else {
        $rate   = $prices[$service];
        $result = $rate * $hoursValue;
    }
}
?>
<?php
$pageTitle = "Kalkulator – AutoSerwis Kowalski";
require __DIR__ . "/../src/header.php";
?>
        <section>
            <h2>Kalkulator kosztów naprawy</h2>
            <p>Wybierz typ usługi i podaj szacunkowy czas pracy — obliczymy przybliżony koszt.</p>

            <form method="post" action="kalkulator.php" class="booking-form">

                <div class="form-group">
                    <label for="service">Typ usługi</label>
                    <select id="service" name="service">
                        <option value="">-- wybierz --</option>
                        <option value="mechanika" <?php echo $service === "mechanika" ? "selected" : ""; ?>>Mechanika (150 zł/h)</option>
                        <option value="diagnostyka" <?php echo $service === "diagnostyka" ? "selected" : ""; ?>>Diagnostyka (200 zł/h)</option>
                        <option value="elektryka" <?php echo $service === "elektryka" ? "selected" : ""; ?>>Elektryka (180 zł/h)</option>
                        <option value="blacharstwo" <?php echo $service === "blacharstwo" ? "selected" : ""; ?>>Blacharstwo (220 zł/h)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="hours">Liczba godzin (szacunkowo)</label>
                    <input type="number" id="hours" name="hours" min="0.5" max="1000" step="0.5" placeholder="np. 2"
                           value="<?php echo htmlspecialchars($hours); ?>">
                </div>

                <button type="submit" class="btn-submit">Oblicz koszt</button>
            </form>

            <?php if ($error !== ""): ?>
                <p class="error" style="font-size: 15px; margin-top: 15px;">
                    <?php echo htmlspecialchars($error); ?>
                </p>
            <?php endif; ?>

            <?php if ($result !== null): ?>
                <div class="success-message visible" style="margin-top: 20px;">
                    <strong>Szacunkowy koszt: <?php echo number_format($result, 2, ",", " "); ?> zł</strong>
                    <br>
                    <small>To wycena orientacyjna. Ostateczna cena po diagnozie pojazdu.</small>
                </div>
            <?php endif; ?>

        </section>
<?php require __DIR__ . "/../src/footer.php"; ?>