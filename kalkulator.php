<?php
// ========================================
// ЛОГИКА КАЛЬКУЛЯТОРА (выполняется на сервере)
// ========================================

// Словарь: тип услуги → цена за час (в злотых)
// Это PHP-массив (аналог объекта в JS, но проще)
$prices = [
    "mechanika"      => 150,
    "diagnostyka"    => 200,
    "elektryka"      => 180,
    "blacharstwo"    => 220,
];

// Переменные для результата — пока пустые
$result = null;   // null = «пока ничего»
$error  = "";

// Проверяем: пришла ли форма? (метод POST)
// Если да — обрабатываем
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Берём данные из формы (с защитой от пустых значений)
    $service = $_POST["service"] ?? "";
    $hours   = $_POST["hours"]   ?? "";

    // Валидация
    if ($service === "" || !isset($prices[$service])) {
        $error = "Wybierz prawidłową usługę.";
    } elseif ($hours === "" || !is_numeric($hours) || $hours <= 0) {
        $error = "Podaj liczbę godzin większą od zera.";
    } else {
        // Всё ок — считаем
        $rate = $prices[$service];
        $result = $rate * $hours;
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalkulator kosztów – AutoSerwis Kowalski</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="site-header">
        <h1>AutoSerwis Kowalski</h1>
        <p class="tagline">Kalkulator kosztów naprawy</p>
    </header>

    <nav class="site-nav">
        <button class="nav-toggle" aria-label="Menu">☰</button>
        <ul>
            <li><a href="index.html">Strona główna</a></li>
            <li><a href="oferta.html">Oferta usług</a></li>
            <li><a href="cennik.html">Cennik</a></li>
            <li><a href="galeria.html">Galeria</a></li>
            <li><a href="kontakt.html">Kontakt</a></li>
            <li><a href="kalkulator.php">Kalkulator</a></li>
        </ul>
    </nav>

    <main class="site-main">
        <section>
            <h2>Kalkulator kosztów naprawy</h2>
            <p>Wybierz typ usługi i podaj szacunkowy czas pracy — obliczymy przybliżony koszt.</p>

            <form method="post" action="kalkulator.php" class="booking-form">

                <div class="form-group">
                    <label for="service">Typ usługi</label>
                    <select id="service" name="service">
                        <option value="">-- wybierz --</option>
                        <option value="mechanika">Mechanika (150 zł/h)</option>
                        <option value="diagnostyka">Diagnostyka (200 zł/h)</option>
                        <option value="elektryka">Elektryka (180 zł/h)</option>
                        <option value="blacharstwo">Blacharstwo (220 zł/h)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="hours">Liczba godzin (szacunkowo)</label>
                    <input type="number" id="hours" name="hours" min="1" step="0.5" placeholder="np. 2">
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
                    <strong>Szacunkowy koszt: <?php echo number_format($result, 2); ?> zł</strong>
                    <br>
                    <small>To wycena orientacyjna. Ostateczna cena po diagnozie pojazdu.</small>
                </div>
            <?php endif; ?>

        </section>
    </main>

    <footer class="site-footer">
        <p>&copy; 2024 AutoSerwis Kowalski. Wszelkie prawa zastrzeżone.</p>
    </footer>

    <script src="menu.js"></script>
</body>
</html>