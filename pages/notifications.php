<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isUserLoggedIn() && !isProviderLoggedIn() && !isAdminLoggedIn()) {
    redirectToLogin('user');
}

$recipient_type = '';
$recipient_id = 0;

if (isUserLoggedIn()) {
    $recipient_type = 'user';
    $recipient_id = $_SESSION['user_id'];
} elseif (isProviderLoggedIn()) {
    $recipient_type = 'provider';
    $recipient_id = $_SESSION['provider_id'];
} else {
    $recipient_type = 'admin';
}

// Mark all as read action
if (isset($_GET['mark']) && $_GET['mark'] === 'all') {
    if ($recipient_type === 'admin') {
        $conn->query("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
    } else {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE recipient_type = ? AND recipient_id = ? AND is_read = 0");
        $stmt->bind_param('si', $recipient_type, $recipient_id);
        $stmt->execute();
    }
    header('Location: ' . BASE_URL . 'pages/notifications.php');
    exit;
}

// Fetch notifications
if ($recipient_type === 'admin') {
    $res = $conn->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 200");
    $notifications = $res->fetch_all(MYSQLI_ASSOC);
} else {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE recipient_type = ? AND recipient_id = ? ORDER BY created_at DESC LIMIT 200");
    $stmt->bind_param('si', $recipient_type, $recipient_id);
    $stmt->execute();
    $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$page_title = 'Notifications';
include __DIR__ . '/../includes/header.php';
?>
<main>
    <div class="container" style="max-width:900px; margin: 40px auto;">
        <div class="card">
            <div class="card-header">
                <h2>Notifications</h2>
                <a href="?mark=all" class="btn btn-secondary" style="float:right;">Mark all as read</a>
            </div>
            <div class="card-body">
                <?php if (empty($notifications)): ?>
                    <p>No notifications.</p>
                <?php else: ?>
                    <ul style="list-style:none; padding:0;">
                        <?php foreach ($notifications as $n): ?>
                            <li style="padding:12px; border-bottom:1px solid #eee; background: <?php echo $n['is_read'] ? '#fff' : '#f8f9fa'; ?>;">
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <div style="max-width:85%;">
                                        <div style="font-size:14px; color:#333;">
                                            <?php
                                            // If message contains a link (our server-generated payment link), render HTML safely; otherwise escape.
                                            if (strpos($n['message'], '<a ') !== false) {
                                                echo $n['message'];
                                            } else {
                                                echo htmlspecialchars($n['message']);
                                            }
                                            ?>
                                        </div>
                                        <small style="color:#888;"><?php echo htmlspecialchars($n['created_at']); ?></small>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
