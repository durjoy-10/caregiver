<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isProviderLoggedIn()) {
    redirectToLogin('provider');
}

$provider_id = $_SESSION['provider_id'];
$page_title = 'Booking Requests';

$stmt = $conn->prepare("SELECT sr.*, u.first_name AS user_first, u.last_name AS user_last, s.service_name FROM service_requests sr JOIN users u ON sr.user_id = u.user_id JOIN services s ON sr.service_id = s.service_id WHERE sr.provider_id = ? ORDER BY sr.created_at DESC");
$stmt->bind_param('i', $provider_id);
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>
<main>
    <div class="container" style="max-width: 1100px; margin: 40px auto;">
        <h1 style="color: var(--primary-color);">Booking Requests</h1>

        <?php if (empty($requests)): ?>
            <div class="alert alert-info">No booking requests.</div>
        <?php else: ?>
            <div style="display: grid; gap: 20px;">
            <?php foreach ($requests as $r): ?>
                <div class="card">
                    <div class="card-body">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <h3 style="margin:0;"><?php echo htmlspecialchars($r['user_first'] . ' ' . $r['user_last']); ?></h3>
                                <p style="margin:6px 0; color:#666;">Service: <?php echo htmlspecialchars($r['service_name']); ?> | Requested: <?php echo htmlspecialchars($r['booking_datetime']); ?></p>
                                <p style="margin:6px 0; color:#333;">Status: <strong><?php echo htmlspecialchars($r['status']); ?></strong></p>
                            </div>
                            <div>
                                <a href="request_view.php?id=<?php echo $r['request_id']; ?>" class="btn btn-primary">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
