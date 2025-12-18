<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isUserLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

$user_id = $_SESSION['user_id'];
$provider_id = isset($_POST['provider_id']) ? intval($_POST['provider_id']) : 0;
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
$comment = isset($_POST['comment']) ? sanitize($_POST['comment']) : '';
$booking_id = isset($_POST['booking_id']) && is_numeric($_POST['booking_id']) ? intval($_POST['booking_id']) : null;

if ($provider_id <= 0 || $rating < 1 || $rating > 5) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid provider or rating']);
    exit();
}

// Optional: prevent duplicate review for same booking by same user
if ($booking_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM reviews WHERE booking_id = ? AND user_id = ?");
    $stmt->bind_param('ii', $booking_id, $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row && $row['c'] > 0) {
        echo json_encode(['success' => false, 'message' => 'You have already reviewed this booking']);
        exit();
    }
}

// Insert review (booking_id can be NULL)
if ($booking_id === null) {
    $stmt = $conn->prepare("INSERT INTO reviews (booking_id, user_id, provider_id, rating, comment) VALUES (NULL, ?, ?, ?, ?)");
    $stmt->bind_param('iiis', $user_id, $provider_id, $rating, $comment);
} else {
    $stmt = $conn->prepare("INSERT INTO reviews (booking_id, user_id, provider_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('iiiis', $booking_id, $user_id, $provider_id, $rating, $comment);
}

// Execute insert and update stats inside a transaction for consistency
$conn->begin_transaction();
try {
    if (!$stmt->execute()) {
        throw new Exception('Insert failed: ' . $stmt->error);
    }

    // Recalculate provider average rating and total reviews
    $stat = $conn->prepare("SELECT COUNT(*) AS total, AVG(rating) AS avg_rating FROM reviews WHERE provider_id = ?");
    $stat->bind_param('i', $provider_id);
    $stat->execute();
    $res = $stat->get_result()->fetch_assoc();
    $total = intval($res['total']);
    $avg = round(floatval($res['avg_rating']), 2);

    $up = $conn->prepare("UPDATE service_providers SET rating = ?, total_reviews = ? WHERE provider_id = ?");
    $up->bind_param('dii', $avg, $total, $provider_id);
    if (!$up->execute()) {
        throw new Exception('Update provider failed: ' . $up->error);
    }

    // Insert notification for provider
    $user = getUserById($user_id, $conn);
    $notif_msg = sprintf("%s %s left a %d-star review for you", $user['first_name'], $user['last_name'], $rating);
    $n = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('provider', ?, ?)");
    $n->bind_param('is', $provider_id, $notif_msg);
    $n->execute();

    // Optionally notify admin as well (recipient_id 0 used for admin/all)
    $admin_msg = sprintf("New review for provider %d: %d stars", $provider_id, $rating);
    $na = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('provider', 0, ?)");
    $na->bind_param('s', $admin_msg);
    $na->execute();

    $rid = $conn->insert_id;
    $q = $conn->prepare("SELECT r.*, u.first_name, u.last_name, u.profile_pic FROM reviews r JOIN users u ON r.user_id = u.user_id WHERE r.review_id = ?");
    $q->bind_param('i', $rid);
    $q->execute();
    $review = $q->get_result()->fetch_assoc();

    $conn->commit();

    echo json_encode(['success' => true, 'review' => $review, 'provider' => ['rating' => $avg, 'total_reviews' => $total]]);
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    error_log('submit_review error: ' . $e->getMessage());
    // Return the error message temporarily to help debugging in development.
    echo json_encode(['success' => false, 'message' => 'Database error while saving review', 'error' => $e->getMessage()]);
}

?>