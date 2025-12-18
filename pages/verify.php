<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

$type = isset($_GET['type']) ? $_GET['type'] : '';
$token = isset($_GET['token']) ? $_GET['token'] : '';

$message = '';

if (empty($type) || empty($token)) {
    $message = 'Invalid verification link.';
} else {
    if ($type === 'user') {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE verification_token = ? LIMIT 1");
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $uid = $row['user_id'];
            $u = $conn->prepare("UPDATE users SET is_verified = 1, verification_token = NULL WHERE user_id = ?");
            $u->bind_param('i', $uid);
            if ($u->execute()) {
                $message = 'Your email has been verified. You can now login.';
            } else {
                $message = 'Failed to verify. Please try again later.';
            }
        } else {
            $message = 'Verification token not found or already used.';
        }
    } elseif ($type === 'provider') {
        $stmt = $conn->prepare("SELECT provider_id FROM service_providers WHERE verification_token = ? LIMIT 1");
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $pid = $row['provider_id'];
            $u = $conn->prepare("UPDATE service_providers SET is_verified = 1, verification_token = NULL WHERE provider_id = ?");
            $u->bind_param('i', $pid);
            if ($u->execute()) {
                $message = 'Your email has been verified. Admin will review your profile for approval.';
            } else {
                $message = 'Failed to verify. Please try again later.';
            }
        } else {
            $message = 'Verification token not found or already used.';
        }
    } else {
        $message = 'Invalid verification type.';
    }
}

$page_title = 'Email Verification';
include __DIR__ . '/../includes/header.php';
?>
<main>
    <div class="container" style="max-width:600px; margin:60px auto; text-align:center;">
        <div class="card">
            <div class="card-body">
                <h2>Email Verification</h2>
                <p><?php echo htmlspecialchars($message); ?></p>
                <p><a href="<?php echo BASE_URL; ?>pages/user-login.php">Go to login</a></p>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
