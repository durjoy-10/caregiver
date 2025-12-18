<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdminLoggedIn()) redirectToLogin('admin');

$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;
if (!$request_id) {
    header('Location: ' . BASE_URL . 'admin/pending-requests.php');
    exit;
}

// load request
$stmt = $conn->prepare("SELECT * FROM service_requests WHERE request_id = ? AND status = 'pending'");
$stmt->bind_param('i', $request_id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
if (!$req) {
    header('Location: ' . BASE_URL . 'admin/pending-requests.php');
    exit;
}

// approve request: set status to 'approved' and create provisional booking
$up = $conn->prepare("UPDATE service_requests SET status = 'approved' WHERE request_id = ?");
$up->bind_param('i', $request_id);
if ($up->execute()) {
    // create provisional booking
    $dt = new DateTime($req['booking_datetime']);
    $bdate = $dt->format('Y-m-d');
    $btime = $dt->format('H:i:s');

    $p = $conn->prepare("SELECT hourly_rate FROM service_providers WHERE provider_id = ?");
    $p->bind_param('i', $req['provider_id']);
    $p->execute();
    $prov = $p->get_result()->fetch_assoc();
    $amount = isset($prov['hourly_rate']) ? floatval($prov['hourly_rate']) : 0.00;

    $notes = 'request_id=' . $request_id;
    $ins = $conn->prepare("INSERT INTO bookings (user_id, provider_id, service_id, booking_date, booking_time, duration_hours, location, description, status, total_amount, payment_status, notes, created_at) VALUES (?, ?, ?, ?, ?, NULL, NULL, ?, 'Pending', ?, 'Pending', ?, NOW())");
    $description = isset($req['message']) ? $req['message'] : '';
    $ins->bind_param('iiissdss', $req['user_id'], $req['provider_id'], $req['service_id'], $bdate, $btime, $amount, $description, $amount, $notes);
    if (!$ins->execute()) {
        // fallback attempt with different binding order
        $ins = $conn->prepare("INSERT INTO bookings (user_id, provider_id, service_id, booking_date, booking_time, duration_hours, location, description, status, total_amount, payment_status, notes, created_at) VALUES (?, ?, ?, ?, ?, NULL, NULL, ?, 'Pending', ?, 'Pending', ?, NOW())");
        $ins->bind_param('iiissdss', $req['user_id'], $req['provider_id'], $req['service_id'], $bdate, $btime, $amount, $description, $amount, $notes);
        @$ins->execute();
    }

    // notify provider
    $msgProv = sprintf("Admin approved booking request for %s on %s. Please check bookings.", getServiceName($req['service_id'], $conn), $req['booking_datetime']);
    $np = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('provider', ?, ?)");
    $np->bind_param('is', $req['provider_id'], $msgProv);
    $np->execute();

    // notify user
    $msgUser = sprintf("Your booking request for %s on %s has been approved by admin. Please complete payment if required.", getServiceName($req['service_id'], $conn), $req['booking_datetime']);
    $nu = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('user', ?, ?)");
    $nu->bind_param('is', $req['user_id'], $msgUser);
    $nu->execute();

    // log
    if ($conn->query("SHOW TABLES LIKE 'action_logs'")->num_rows) {
        $stmtLog = $conn->prepare("INSERT INTO action_logs (action, details) VALUES ('admin_approved_request', ?)");
        $details = sprintf('request_id=%d admin_id=%d', $request_id, $_SESSION['admin_id']);
        $stmtLog->bind_param('s', $details);
        $stmtLog->execute();
    }
}

header('Location: ' . BASE_URL . 'admin/pending-requests.php');
exit;
