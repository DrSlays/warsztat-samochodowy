    </main>

    <footer class="site-footer">
        <p>&copy; 2024 AutoSerwis Kowalski. Wszelkie prawa zastrzeżone.</p>
    </footer>

    <script src="assets/js/site.js"></script>
    <?php
    $pageScripts = [];
    if (!empty($pageScript)) {
        $pageScripts = is_array($pageScript) ? $pageScript : [$pageScript];
    }
    foreach ($pageScripts as $script) {
        echo '    <script src="' . e($script) . '"></script>' . "\n";
    }
    ?>
</body>
</html>