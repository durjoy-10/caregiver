<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdminLoggedIn()) redirectToLogin('admin');

$page_title = 'Pending Booking Requests';

$res = $conn->query("SELECT sr.*, u.first_name AS u_first, u.last_name AS u_last, sp.first_name AS p_first, sp.last_name AS p_last, s.service_name FROM service_requests sr JOIN users u ON sr.user_id = u.user_id JOIN service_providers sp ON sr.provider_id = sp.provider_id JOIN services s ON sr.service_id = s.service_id WHERE sr.status = 'pending' ORDER BY sr.created_at DESC");
$requests = $res->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/../includes/header.php';
?>
<main>
    <div class="container" style="max-width:1100px; margin:40px auto;">
        <h2>Pending Booking Requests</h2>
        <?php if (empty($requests)): ?>
            <div class="alert alert-info">No pending requests.</div>
        <?php else: ?>
            <div style="display:grid; gap:12px;">
                <?php foreach ($requests as $r): ?>
                    <div class="card">
                        <div class="card-body" style="display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <strong><?php echo htmlspecialchars($r['u_first'] . ' ' . $r['u_last']); ?></strong>
                                <div style="color:#666;">Service: <?php echo htmlspecialchars($r['service_name']); ?> | Provider: <?php echo htmlspecialchars($r['p_first'] . ' ' . $r['p_last']); ?></div>
                                <div style="color:#333; margin-top:6px;">Requested for: <?php echo htmlspecialchars($r['booking_datetime']); ?></div>
                            </div>
                            <div style="display:flex; gap:8px;">
                                <form method="POST" action="<?php echo BASE_URL; ?>actions/admin_approve_request.php" style="margin:0;">
                                    <input type="hidden" name="request_id" value="<?php echo $r['request_id']; ?>">
                                    <button class="btn btn-success" type="submit">Approve</button>
                                </form>
                                <form method="POST" action="<?php echo BASE_URL; ?>actions/admin_reject_request.php" style="margin:0;">
                                    <input type="hidden" name="request_id" value="<?php echo $r['request_id']; ?>">
                                    <button class="btn btn-danger" type="submit">Reject</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
