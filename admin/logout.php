<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isAdminLoggedIn()) {
    header("Location: " . BASE_URL . "pages/admin-login.php");
    exit();
}

session_destroy();
header("Location: " . BASE_URL);
exit();
?>
