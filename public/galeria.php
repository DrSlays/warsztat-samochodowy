<?php
$pageTitle  = "Galeria – AutoSerwis Kowalski";
$pageStyle  = "assets/css/gallery.css";
$pageScript = "assets/js/gallery.js";
require __DIR__ . "/../src/header.php";
?>
            <section>
                <h2>Galeria</h2>
                <p class="gallery-intro">Zobacz nasz warsztat i efekty naszej pracy. Kliknij zdjęcie, aby powiększyć.</p>

                <div id="gallery-filters" class="gallery-filters" role="group" aria-label="Filtruj zdjęcia"></div>

                <div id="gallery-grid" class="gallery-grid" aria-label="Zdjęcia warsztatu"></div>

                <p id="gallery-empty" class="gallery-empty" hidden>Brak zdjęć w tej kategorii.</p>
            </section>
<?php require __DIR__ . "/../src/footer.php"; ?>
