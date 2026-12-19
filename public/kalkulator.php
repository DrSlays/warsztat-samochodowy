<?php
// ============================================================
// Kalkulator kosztów naprawy
// Działa bez JS (obliczenie po stronie PHP po wysłaniu formularza)
// oraz z JS (wynik na żywo — assets/js/calculator.js).
// ============================================================

$services = [
    "mechanika" => [
        "label"       => "Mechanika",
        "price"       => 150,
        "description" => "Hamulce, zawieszenie, silnik, rozrząd.",
    ],
    "diagnostyka" => [
        "label"       => "Diagnostyka",
        "price"       => 200,
        "description" => "Testy komputerowe, elektryka, emisja spalin.",
    ],
    "elektryka" => [
        "label"       => "Elektryka",
        "price"       => 180,
        "description" => "Instalacja, alternator, rozrusznik.",
    ],
    "blacharstwo" => [
        "label"       => "Blacharstwo",
        "price"       => 220,
        "description" => "Naprawy blacharskie i lakiernicze.",
    ],
];

$result     = null;
$calcHours  = null;
$error      = "";
$service    = "";
$hours      = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $service = is_string($_POST["service"] ?? null) ? trim($_POST["service"]) : "";
    $hours   = is_string($_POST["hours"] ?? null) ? trim($_POST["hours"]) : "";

    $hoursForCalc = str_replace(",", ".", $hours);
    $hoursValue   = is_numeric($hoursForCalc) ? (float)$hoursForCalc : null;

    // Валидация
    if ($service === "" || !isset($services[$service])) {
        $error = "Wybierz prawidłową usługę.";
    } elseif ($hoursValue === null || !is_finite($hoursValue) || $hoursValue <= 0 || $hoursValue > 1000) {
        $error = "Podaj liczbę godzin większą od zera (maksymalnie 1000).";
    } else {
        $calcHours = $hoursValue;
        $result    = $services[$service]["price"] * $hoursValue;
    }
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $hours = "2";
}

$sliderValue = 2.0;
if ($hours !== "") {
    $parsedForSlider = (float)str_replace(",", ".", $hours);
    if (is_finite($parsedForSlider) && $parsedForSlider > 0) {
        $sliderValue = min(24.0, max(0.5, $parsedForSlider));
    }
}
$sliderValue = rtrim(rtrim(number_format($sliderValue, 2, ".", ""), "0"), ".");

$resultValue = "—";
$resultMeta  = "Wybierz usługę i podaj liczbę godzin.";
if ($result !== null) {
    $resultValue = number_format($result, 2, ",", " ") . " zł";
    $hoursLabel  = rtrim(rtrim(number_format($calcHours, 2, ",", " "), "0"), ",");
    $resultMeta  = $services[$service]["label"] . " · " . $services[$service]["price"] . " zł/h × " . $hoursLabel . " h";
}
?>
<?php
$pageTitle  = "Kalkulator – AutoSerwis Kowalski";
$pageScript = "assets/js/calculator.js";
require __DIR__ . "/../src/header.php";
?>
        <section>
            <h2>Kalkulator kosztów naprawy</h2>
            <p>Wybierz typ usługi i podaj szacunkowy czas pracy — koszt przeliczy się od razu. Wynik jest orientacyjny.</p>

            <div class="calc-layout">
                <form method="post" action="kalkulator.php" class="booking-form calc-form" id="calc-form" data-calculator novalidate>

                    <fieldset class="calc-services">
                        <legend>Typ usługi</legend>
                        <div class="calc-services__grid">
                            <?php foreach ($services as $key => $item): ?>
                                <label class="calc-service">
                                    <input type="radio" name="service"
                                           value="<?php echo htmlspecialchars($key); ?>"
                                           data-price="<?php echo (int)$item["price"]; ?>"
                                           data-label="<?php echo htmlspecialchars($item["label"]); ?>"
                                           <?php echo $service === $key ? "checked" : ""; ?>>
                                    <span class="calc-service__body">
                                        <span class="calc-service__name"><?php echo htmlspecialchars($item["label"]); ?></span>
                                        <span class="calc-service__price"><?php echo (int)$item["price"]; ?> zł/h</span>
                                        <span class="calc-service__desc"><?php echo htmlspecialchars($item["description"]); ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <div class="form-group calc-hours">
                        <label for="hours">Liczba godzin (szacunkowo)</label>
                        <input type="range" id="hours-range" class="calc-range"
                               min="0.5" max="24" step="0.5"
                               value="<?php echo htmlspecialchars($sliderValue); ?>"
                               aria-label="Liczba godzin — suwak">

                        <div class="calc-hours__controls">
                            <button type="button" class="calc-step" data-calc-step="-0.5" aria-label="Zmniejsz o 0,5 godziny">−</button>
                            <div class="calc-hours__input">
                                <input type="text" id="hours" name="hours"
                                       inputmode="decimal" autocomplete="off" maxlength="7"
                                       placeholder="np. 2"
                                       value="<?php echo htmlspecialchars($hours); ?>"
                                       aria-describedby="hours-hint calc-error">
                                <span class="calc-hours__unit" aria-hidden="true">h</span>
                            </div>
                            <button type="button" class="calc-step" data-calc-step="0.5" aria-label="Zwiększ o 0,5 godziny">+</button>
                        </div>

                        <span class="form-hint" id="hours-hint">Przesuń suwak lub wpisz dokładną wartość (od 0,5 do 1000 godzin).</span>
                    </div>

                    <div class="calc-presets" role="group" aria-label="Szybki wybór liczby godzin">
                        <span class="calc-presets__label">Szybko:</span>
                        <button type="button" class="calc-preset" data-calc-preset="1">1 h</button>
                        <button type="button" class="calc-preset" data-calc-preset="2">2 h</button>
                        <button type="button" class="calc-preset" data-calc-preset="4">4 h</button>
                        <button type="button" class="calc-preset" data-calc-preset="8">8 h</button>
                    </div>

                    <button type="submit" class="btn-submit">Oblicz koszt</button>
                </form>

                <aside class="calc-side" aria-label="Wynik kalkulacji">
                    <p class="error calc-error" id="calc-error" role="alert"><?php echo htmlspecialchars($error); ?></p>

                    <div class="calc-result <?php echo $result !== null ? "is-ready" : "is-empty"; ?>" id="calc-result" data-calc-result role="status" aria-live="polite" aria-atomic="true" tabindex="-1">
                        <p class="calc-result__eyebrow">Szacunkowy koszt</p>
                        <p class="calc-result__value" data-calc-value><?php echo htmlspecialchars($resultValue); ?></p>
                        <p class="calc-result__meta" data-calc-meta><?php echo htmlspecialchars($resultMeta); ?></p>
                        <p class="calc-result__note">To wycena orientacyjna. Ostateczna cena po diagnozie pojazdu.</p>
                    </div>

                    <noscript>
                        <p class="form-hint">Kalkulator działa również bez JavaScriptu — wybierz usługę i kliknij „Oblicz koszt”.</p>
                    </noscript>
                </aside>
            </div>
        </section>
<?php require __DIR__ . "/../src/footer.php"; ?>
