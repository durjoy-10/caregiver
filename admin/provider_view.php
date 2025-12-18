<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdminLoggedIn()) redirectToLogin('admin');

$pid = isset($_GET['provider_id']) ? intval($_GET['provider_id']) : 0;
if (!$pid) {
    header('Location: providers.php');
    exit;
}

$provider = getProviderById($pid, $conn);
if (!$provider) {
    header('Location: providers.php');
    exit;
}

// Fetch services
$svc = $conn->prepare("SELECT s.* FROM services s JOIN provider_services ps ON s.service_id = ps.service_id WHERE ps.provider_id = ?");
$svc->bind_param('i', $pid);
$svc->execute();
$services = $svc->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch reviews
$rev = $conn->prepare("SELECT r.*, u.first_name, u.last_name FROM reviews r JOIN users u ON r.user_id = u.user_id WHERE r.provider_id = ? ORDER BY r.created_at DESC");
$rev->bind_param('i', $pid);
$rev->execute();
$reviews = $rev->get_result()->fetch_all(MYSQLI_ASSOC);

// Count bookings (completed or total)
$bq = $conn->prepare("SELECT COUNT(*) AS total, SUM(CASE WHEN status='Completed' THEN 1 ELSE 0 END) AS completed FROM bookings WHERE provider_id = ?");
$bq->bind_param('i', $pid);
$bq->execute();
$stats = $bq->get_result()->fetch_assoc();

$page_title = 'Provider Details';
include __DIR__ . '/../includes/header.php';
?>
<main>
    <div class="container" style="max-width:900px; margin:40px auto;">
        <div class="card">
            <div class="card-header">
                <h2>Provider: <?php echo htmlspecialchars($provider['first_name'] . ' ' . $provider['last_name']); ?></h2>
                <a href="providers.php" class="btn btn-secondary" style="float:right;">Back</a>
            </div>
            <div class="card-body">
                <div style="display:flex; gap:20px; align-items:flex-start;">
                    <div style="width:220px;">
                        <?php if (!empty($provider['profile_pic']) && file_exists(__DIR__ . '/../assets/images/profiles/' . $provider['profile_pic'])): ?>
                            <img src="<?php echo BASE_URL; ?>assets/images/profiles/<?php echo htmlspecialchars($provider['profile_pic']); ?>" style="width:200px; border-radius:8px;" />
                        <?php else: ?>
                            <div style="width:200px; height:200px; display:flex; align-items:center; justify-content:center; background:#f4f4f4; border-radius:8px;">No Image</div>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;">
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($provider['email']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($provider['phone']); ?></p>
                        <p><strong>City:</strong> <?php echo htmlspecialchars($provider['city']); ?></p>
                        <p><strong>Experience:</strong> <?php echo intval($provider['experience_years']); ?> years</p>
                        <p><strong>Hourly Rate:</strong> <?php echo formatCurrency($provider['hourly_rate']); ?></p>
                        <p><strong>Verified:</strong> <?php echo $provider['is_verified'] ? 'Yes' : 'No'; ?></p>
                        <p><strong>Status:</strong> <?php echo htmlspecialchars($provider['status']); ?></p>
                        <p><strong>Total Bookings:</strong> <?php echo intval($stats['total']); ?> (Completed: <?php echo intval($stats['completed']); ?>)</p>
                    </div>
                </div>

                <hr />
                <h3>Services</h3>
                <ul>
                    <?php foreach ($services as $s): ?>
                        <li><?php echo htmlspecialchars($s['service_name']); ?> - <?php echo htmlspecialchars($s['description']); ?></li>
                    <?php endforeach; ?>
                </ul>

                <hr />
                <h3>Reviews (<?php echo count($reviews); ?>)</h3>
                <?php if (empty($reviews)): ?>
                    <p>No reviews yet.</p>
                <?php else: ?>
                    <?php foreach ($reviews as $r): ?>
                        <div style="padding:12px; border:1px solid #eee; margin-bottom:10px; border-radius:6px;">
                            <strong><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></strong>
                            <span style="float:right; color:#f39c12;"><?php echo intval($r['rating']); ?>/5</span>
                            <p><?php echo htmlspecialchars($r['comment']); ?></p>
                            <small style="color:#888;"><?php echo htmlspecialchars($r['created_at']); ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
