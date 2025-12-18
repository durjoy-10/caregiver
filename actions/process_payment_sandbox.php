<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isUserLoggedIn()) redirectToLogin('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL);
    exit;
}

$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;
if (!$request_id) {
    header('Location: ' . BASE_URL . 'pages/notifications.php');
    exit;
}

// Load request
$stmt = $conn->prepare("SELECT * FROM service_requests WHERE request_id = ? AND user_id = ?");
$uid = $_SESSION['user_id'];
$stmt->bind_param('ii', $request_id, $uid);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();

if (!$req || $req['status'] !== 'confirmed') {
    // must be confirmed by provider first
    header('Location: ' . BASE_URL . 'pages/notifications.php');
    exit;
}

    // Create or update booking from request
    try {
        $conn->begin_transaction();

        $dt = new DateTime($req['booking_datetime']);
        $bdate = $dt->format('Y-m-d');
        $btime = $dt->format('H:i:s');

        // compute amount: use provider hourly_rate if available
        $p = $conn->prepare("SELECT hourly_rate FROM service_providers WHERE provider_id = ?");
        $p->bind_param('i', $req['provider_id']);
        $p->execute();
        $prov = $p->get_result()->fetch_assoc();
        $amount = isset($prov['hourly_rate']) ? floatval($prov['hourly_rate']) : 0.00;

        // Try to find provisional booking created at confirm_request (notes contains request_id=...)
        $search = '%request_id=' . $request_id . '%';
        $find = $conn->prepare("SELECT booking_id FROM bookings WHERE notes LIKE ? LIMIT 1");
        $find->bind_param('s', $search);
        $find->execute();
        $found = $find->get_result()->fetch_assoc();

        if ($found && !empty($found['booking_id'])) {
            $booking_id = intval($found['booking_id']);
            // update existing booking payment status and amount
            $up = $conn->prepare("UPDATE bookings SET payment_status = 'Completed', status = 'Confirmed', total_amount = ? WHERE booking_id = ?");
            $up->bind_param('di', $amount, $booking_id);
            if (!$up->execute()) throw new Exception('Failed to update booking: ' . $up->error);
        } else {
            // fallback: create new booking (shouldn't be typical)
            $ins = $conn->prepare("INSERT INTO bookings (user_id, provider_id, service_id, booking_date, booking_time, duration_hours, location, description, status, total_amount, payment_status, created_at) VALUES (?, ?, ?, ?, ?, NULL, NULL, ?, 'Confirmed', ?, 'Completed', NOW())");
            $description = isset($req['message']) ? $req['message'] : '';
            $ins->bind_param('iiissd', $req['user_id'], $req['provider_id'], $req['service_id'], $bdate, $btime, $amount);
            // Note: bind order adjusted for fallback; set description via separate update if necessary
            if (!$ins->execute()) throw new Exception('Booking insert failed: ' . $ins->error);
            $booking_id = $conn->insert_id;
            $uDesc = $conn->prepare("UPDATE bookings SET description = ? WHERE booking_id = ?");
            $uDesc->bind_param('si', $description, $booking_id);
            $uDesc->execute();
        }

        // Mark service_request as confirmed (already), keep for consistency
        $u = $conn->prepare("UPDATE service_requests SET status='confirmed' WHERE request_id = ?");
        $u->bind_param('i', $request_id);
        $u->execute();

        // Notify provider about payment/completion
        $msgProv = sprintf("User %d has completed payment for request %d. Booking id: %d", $_SESSION['user_id'], $request_id, $booking_id);
        $np = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('provider', ?, ?)");
        $np->bind_param('is', $req['provider_id'], $msgProv);
        $np->execute();

        // Notify user (confirmation)
        $msgUser = sprintf("Payment successful and booking confirmed. Booking id: %d", $booking_id);
        $nu = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('user', ?, ?)");
        $nu->bind_param('is', $req['user_id'], $msgUser);
        $nu->execute();

        // Log action for debugging
        if ($conn->query("SHOW TABLES LIKE 'action_logs'")->num_rows) {
            $stmtLog = $conn->prepare("INSERT INTO action_logs (action, details) VALUES ('payment_processed', ?)");
            $details = sprintf('request_id=%d booking_id=%d user_id=%d provider_id=%d amount=%.2f', $request_id, $booking_id, $req['user_id'], $req['provider_id'], $amount);
            $stmtLog->bind_param('s', $details);
            $stmtLog->execute();
        }

        $conn->commit();

        header('Location: ' . BASE_URL . 'user/bookings.php?msg=paid');
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        error_log('process_payment_sandbox error: ' . $e->getMessage());
        header('Location: ' . BASE_URL . 'pages/payment_sandbox.php?request_id=' . $request_id . '&err=1');
        exit;
    }
