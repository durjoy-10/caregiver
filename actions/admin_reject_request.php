<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdminLoggedIn()) redirectToLogin('admin');

$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;
if (!$request_id) {
    header('Location: ' . BASE_URL . 'admin/pending-requests.php');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM service_requests WHERE request_id = ? AND status = 'pending'");
$stmt->bind_param('i', $request_id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
if ($req) {
    $up = $conn->prepare("UPDATE service_requests SET status = 'rejected' WHERE request_id = ?");
    $up->bind_param('i', $request_id);
    $up->execute();

    $msgUser = sprintf("Your booking request for %s on %s has been rejected by admin.", getServiceName($req['service_id'], $conn), $req['booking_datetime']);
    $nu = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('user', ?, ?)");
    $nu->bind_param('is', $req['user_id'], $msgUser);
    $nu->execute();

    if ($conn->query("SHOW TABLES LIKE 'action_logs'")->num_rows) {
        $stmtLog = $conn->prepare("INSERT INTO action_logs (action, details) VALUES ('admin_rejected_request', ?)");
        $details = sprintf('request_id=%d admin_id=%d', $request_id, $_SESSION['admin_id']);
        $stmtLog->bind_param('s', $details);
        $stmtLog->execute();
    }
}

header('Location: ' . BASE_URL . 'admin/pending-requests.php');
exit;
