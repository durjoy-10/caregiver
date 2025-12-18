<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isProviderLoggedIn()) {
    header('Location: ' . BASE_URL . 'pages/provider-login.php');
    exit();
}

$provider_id = $_SESSION['provider_id'];
$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;
$reason = isset($_POST['reason']) ? sanitize($_POST['reason']) : '';

if ($request_id <= 0) {
    header('Location: ' . BASE_URL . 'provider/requests.php');
    exit();
}

// Verify request belongs to provider
$stmt = $conn->prepare("SELECT * FROM service_requests WHERE request_id = ? AND provider_id = ?");
$stmt->bind_param('ii', $request_id, $provider_id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
if (!$req) {
    header('Location: ' . BASE_URL . 'provider/requests.php');
    exit();
}

// Update status to rejected
$up = $conn->prepare("UPDATE service_requests SET status = 'rejected' WHERE request_id = ?");
$up->bind_param('i', $request_id);
if ($up->execute()) {
    // Notify user
    $msg = sprintf("Your booking request for %s on %s has been rejected by the provider. Reason: %s", getServiceName($req['service_id'], $conn), $req['booking_datetime'], $reason);
    $n = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('user', ?, ?)");
    $n->bind_param('is', $req['user_id'], $msg);
    $n->execute();
}

header('Location: ' . BASE_URL . 'provider/request_view.php?id=' . $request_id);
exit();
