<?php
require_once __DIR__ . "/../src/security.php";
require_once __DIR__ . "/../src/auth.php";

startSecureSession();

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isValidCsrfToken($_POST["csrf_token"] ?? null)) {
    header("Location: index.php");
    exit;
}

logoutUser("index.php");
