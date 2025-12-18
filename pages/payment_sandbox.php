<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isUserLoggedIn()) redirectToLogin('user');

$request_id = isset($_GET['request_id']) ? intval($_GET['request_id']) : 0;
if (!$request_id) {
    header('Location: ' . BASE_URL . 'pages/notifications.php');
    exit;
}

$stmt = $conn->prepare("SELECT sr.*, s.service_name, sp.hourly_rate, u.first_name, u.last_name FROM service_requests sr JOIN services s ON sr.service_id = s.service_id JOIN service_providers sp ON sr.provider_id = sp.provider_id JOIN users u ON sr.user_id = u.user_id WHERE sr.request_id = ? AND sr.user_id = ?");
$uid = $_SESSION['user_id'];
$stmt->bind_param('ii', $request_id, $uid);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();

if (!$req) {
    header('Location: ' . BASE_URL . 'pages/notifications.php');
    exit;
}

// derive date/time
$dt = new DateTime($req['booking_datetime']);
$bdate = $dt->format('Y-m-d');
$btime = $dt->format('H:i:s');

$page_title = 'Sandbox Payment';
include __DIR__ . '/../includes/header.php';
?>
<main>
    <div class="container" style="max-width:700px; margin:40px auto;">
        <div class="card">
            <div class="card-header">
                <h2>Pay for: <?php echo htmlspecialchars($req['service_name']); ?></h2>
            </div>
            <div class="card-body">
                <p><strong>Provider:</strong> <?php echo htmlspecialchars($req['first_name'] . ' ' . $req['last_name']); ?></p>
                <p><strong>Scheduled:</strong> <?php echo htmlspecialchars($req['booking_datetime']); ?></p>
                <p><strong>Amount (suggested):</strong> ৳<?php echo number_format($req['hourly_rate'],2); ?></p>

                <form method="POST" action="<?php echo BASE_URL; ?>actions/process_payment_sandbox.php">
                    <input type="hidden" name="request_id" value="<?php echo $request_id; ?>">
                    <div style="margin-top:20px;">
                        <button type="submit" class="btn btn-primary">Pay via Sandbox (simulate)</button>
                        <a href="<?php echo BASE_URL; ?>pages/notifications.php" class="btn btn-secondary">Back to notifications</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
