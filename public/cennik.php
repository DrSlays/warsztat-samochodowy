<?php
$pageTitle = "Cennik – AutoSerwis Kowalski";
require __DIR__ . "/../src/header.php";
?>
            <section>
                <h2>Cennik usług</h2>
                <p>Ceny orientacyjne – ostateczna wycena po diagnozie pojazdu.</p>

                <table>
                    <thead>
                        <tr>
                            <th>Usługa</th>
                            <th>Cena od</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Wymiana oleju i filtra</td>
                            <td>150 zł</td>
                        </tr>
                        <tr>
                            <td>Wymiana klocków hamulcowych (oś)</td>
                            <td>200 zł</td>
                        </tr>

                        <tr>
                            <td>Diagnostyka komputerowa</td>
                            <td>100 zł</td>
                        </tr>

                        <tr>
                            <td>Wymiana opon (4 szt.)</td>
                            <td>120 zł</td>
                        </tr>

                        <tr>
                            <td>Serwis klimatyzacji</td>
                            <td>180 zł</td>
                        </tr>
                    </tbody>
                </table>

            <p><em>Ceny nie zawierają części zamiennych.</em></p>
        </section>
<?php require __DIR__ . "/../src/footer.php"; ?>