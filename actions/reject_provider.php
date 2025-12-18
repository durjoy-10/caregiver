<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    header("Location: " . BASE_URL . "pages/admin-login.php");
    exit();
}

$provider_id = isset($_POST['provider_id']) ? intval($_POST['provider_id']) : 0;
$rejection_reason = isset($_POST['rejection_reason']) ? sanitize($_POST['rejection_reason']) : '';

if ($provider_id <= 0) {
    header("Location: " . BASE_URL . "admin/pending-providers.php");
    exit();
}

// Update provider status to rejected
$stmt = $conn->prepare("UPDATE service_providers SET status = 'rejected' WHERE provider_id = ?");
$stmt->bind_param('i', $provider_id);

if ($stmt->execute()) {
    // TODO: Send email to provider with rejection reason
    header("Location: " . BASE_URL . "admin/pending-providers.php?msg=rejected");
} else {
    header("Location: " . BASE_URL . "admin/pending-providers.php?msg=error");
}
exit();
?>
