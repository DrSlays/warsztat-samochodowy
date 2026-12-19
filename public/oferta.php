<?php
$pageTitle = "Oferta usług – AutoSerwis Kowalski";
require __DIR__ . "/../src/header.php";
?>
            <section>
                <h2>Nasza oferta</h2>
                <p>Wykonujemy pełny zakres napraw i przeglądów samochodów osobowych i dostawczych.</p>

                <div class="tabs" data-tabs>
                    <div class="tabs__list" role="tablist" aria-label="Kategorie usług">
                        <button type="button" class="tabs__tab" id="tab-mechanika" role="tab"
                                aria-selected="true" aria-controls="panel-mechanika">Mechanika</button>
                        <button type="button" class="tabs__tab" id="tab-diagnostyka" role="tab"
                                aria-selected="false" aria-controls="panel-diagnostyka" tabindex="-1">Diagnostyka</button>
                        <button type="button" class="tabs__tab" id="tab-dodatkowe" role="tab"
                                aria-selected="false" aria-controls="panel-dodatkowe" tabindex="-1">Usługi dodatkowe</button>
                    </div>

                    <div class="tabs__panel" id="panel-mechanika" role="tabpanel" aria-labelledby="tab-mechanika" tabindex="0">
                        <h3>Mechanika</h3>
                        <ul>
                            <li>Wymiana oleju i filtrów</li>
                            <li>Wymiana klocków i tarcz hamulcowych</li>
                            <li>Naprawa zawieszenia</li>
                            <li>Wymiana rozrządu</li>
                        </ul>
                    </div>

                    <div class="tabs__panel" id="panel-diagnostyka" role="tabpanel" aria-labelledby="tab-diagnostyka" tabindex="0">
                        <h3>Diagnostyka</h3>
                        <ul>
                            <li>Diagnostyka komputerowa</li>
                            <li>Sprawdzanie układów elektrycznych</li>
                            <li>Testy emisji spalin</li>
                        </ul>
                    </div>

                    <div class="tabs__panel" id="panel-dodatkowe" role="tabpanel" aria-labelledby="tab-dodatkowe" tabindex="0">
                        <h3>Usługi dodatkowe</h3>
                        <ul>
                            <li>Wymiana opon sezonowa</li>
                            <li>Klimatyzacja – serwis i uzupełnianie czynnika</li>
                            <li>Przygotowanie pojazdu do przeglądu</li>
                        </ul>
                    </div>
                </div>
            </section>
<?php require __DIR__ . "/../src/footer.php"; ?>
