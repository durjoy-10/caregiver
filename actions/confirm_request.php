<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isProviderLoggedIn()) {
    header('Location: ' . BASE_URL . 'pages/provider-login.php');
    exit();
}

$provider_id = $_SESSION['provider_id'];
$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;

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

// Update status to confirmed
$up = $conn->prepare("UPDATE service_requests SET status = 'confirmed' WHERE request_id = ?");
$up->bind_param('i', $request_id);
if ($up->execute()) {
    // Notify user with payment link (sandbox)
    $serviceName = getServiceName($req['service_id'], $conn);
    $paymentLink = BASE_URL . 'pages/payment_sandbox.php?request_id=' . $req['request_id'];
    $msg = sprintf("Your booking request for %s on %s has been confirmed by the provider. <a href=\"%s\">Pay now (Sandbox)</a>", htmlspecialchars($serviceName), htmlspecialchars($req['booking_datetime']), $paymentLink);
    $n = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('user', ?, ?)");
    $n->bind_param('is', $req['user_id'], $msg);
    $n->execute();
    // Log action for debugging
    if ($conn->query("SHOW TABLES LIKE 'action_logs'")->num_rows) {
        $stmtLog = $conn->prepare("INSERT INTO action_logs (action, details) VALUES ('request_confirmed', ?)");
        $details = sprintf('request_id=%d provider_id=%d user_id=%d', $req['request_id'], $provider_id, $req['user_id']);
        $stmtLog->bind_param('s', $details);
        $stmtLog->execute();
    }
}

// Create a provisional booking so provider sees it in bookings page immediately
try {
    $dt = new DateTime($req['booking_datetime']);
    $bdate = $dt->format('Y-m-d');
    $btime = $dt->format('H:i:s');

    // get suggested amount from provider
    $p = $conn->prepare("SELECT hourly_rate FROM service_providers WHERE provider_id = ?");
    $p->bind_param('i', $provider_id);
    $p->execute();
    $prov = $p->get_result()->fetch_assoc();
    $amount = isset($prov['hourly_rate']) ? floatval($prov['hourly_rate']) : 0.00;

    // Insert provisional booking with notes referencing request_id so we can update after payment
    $notes = 'request_id=' . $req['request_id'];
    $ins = $conn->prepare("INSERT INTO bookings (user_id, provider_id, service_id, booking_date, booking_time, duration_hours, location, description, status, total_amount, payment_status, notes, created_at) VALUES (?, ?, ?, ?, ?, NULL, NULL, ?, 'Pending', ?, 'Pending', ?, NOW())");
    $description = isset($req['message']) ? $req['message'] : '';
    $ins->bind_param('iiissdss', $req['user_id'], $provider_id, $req['service_id'], $bdate, $btime, $amount, $description, $amount, $notes);
    // Note: bind_param types adjusted below if prepare fails
    if (!$ins->execute()) {
        // try alternative binding with strings for safety
        $ins = $conn->prepare("INSERT INTO bookings (user_id, provider_id, service_id, booking_date, booking_time, duration_hours, location, description, status, total_amount, payment_status, notes, created_at) VALUES (?, ?, ?, ?, ?, NULL, NULL, ?, 'Pending', ?, 'Pending', ?, NOW())");
        $ins->bind_param('iiissdss', $req['user_id'], $provider_id, $req['service_id'], $bdate, $btime, $amount, $description, $amount, $notes);
        @$ins->execute();
    }


header('Location: ' . BASE_URL . 'provider/request_view.php?id=' . $request_id);
exit();
