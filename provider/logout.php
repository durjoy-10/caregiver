<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isProviderLoggedIn()) {
    header("Location: " . BASE_URL . "pages/provider-login.php");
    exit();
}

session_destroy();
header("Location: " . BASE_URL);
exit();
?>
