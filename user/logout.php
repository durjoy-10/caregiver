<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isUserLoggedIn()) {
    header("Location: " . BASE_URL . "pages/user-login.php");
    exit();
}

session_destroy();
header("Location: " . BASE_URL);
exit();
?>
