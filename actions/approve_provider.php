<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    header("Location: " . BASE_URL . "pages/admin-login.php");
    exit();
}

$provider_id = isset($_POST['provider_id']) ? intval($_POST['provider_id']) : 0;

if ($provider_id <= 0) {
    header("Location: " . BASE_URL . "admin/pending-providers.php");
    exit();
}

// Update provider status to approved
$stmt = $conn->prepare("UPDATE service_providers SET status = 'approved', is_active = TRUE WHERE provider_id = ?");
$stmt->bind_param('i', $provider_id);

if ($stmt->execute()) {
    header("Location: " . BASE_URL . "admin/pending-providers.php?msg=approved");
} else {
    header("Location: " . BASE_URL . "admin/pending-providers.php?msg=error");
}
exit();
?>
