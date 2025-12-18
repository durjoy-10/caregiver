<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirectToLogin('admin');
}

$page_title = 'Pending Providers';

// Get pending providers with their services
$query = "SELECT p.*, GROUP_CONCAT(s.service_name SEPARATOR ', ') as services 
          FROM service_providers p 
          LEFT JOIN provider_services ps ON p.provider_id = ps.provider_id 
          LEFT JOIN services s ON ps.service_id = s.service_id 
          WHERE p.status = 'pending' 
          GROUP BY p.provider_id 
          ORDER BY p.created_at DESC";
$result = $conn->query($query);
$pending_providers = $result->fetch_all(MYSQLI_ASSOC);
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container" style="margin: 50px auto; max-width: 1200px;">
        <h1 style="color: var(--primary-color); margin-bottom: 30px;">Pending Provider Applications</h1>

        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] === 'approved'): ?>
                <div class="alert alert-success" style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <strong>Success!</strong> Provider has been approved and is now active.
                </div>
            <?php elseif ($_GET['msg'] === 'rejected'): ?>
                <div class="alert alert-success" style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <strong>Success!</strong> Provider application has been rejected.
                </div>
            <?php elseif ($_GET['msg'] === 'error'): ?>
                <div class="alert alert-danger" style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <strong>Error!</strong> An error occurred. Please try again.
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (empty($pending_providers)): ?>
            <div class="alert alert-info">No pending provider applications.</div>
        <?php else: ?>
            <div style="display: grid; gap: 30px;">
                <?php foreach ($pending_providers as $provider): ?>
                    <div class="card" style="border-left: 4px solid #f39c12;">
                        <div class="card-body">
                            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px; align-items: start;">
                                <!-- NID Image -->
                                <div>
                                    <p style="font-weight: bold; margin-bottom: 10px; color: var(--primary-color);">NID Document</p>
                                    <?php if ($provider['nid_image']): ?>
                                        <img src="<?php echo BASE_URL; ?>assets/images/nid/<?php echo htmlspecialchars($provider['nid_image']); ?>" 
                                             alt="NID Image" 
                                             style="width: 100%; max-width: 300px; border-radius: 8px; border: 1px solid #ddd;">
                                    <?php else: ?>
                                        <p style="color: #999;">No NID image uploaded</p>
                                    <?php endif; ?>
                                </div>

                                <!-- Provider Info -->
                                <div>
                                    <h3 style="margin: 0 0 15px 0; color: var(--dark-color);">
                                        <?php echo htmlspecialchars($provider['first_name'] . ' ' . $provider['last_name']); ?>
                                    </h3>

                                    <table style="width: 100%; margin-bottom: 20px;">
                                        <tr>
                                            <td style="padding: 8px 0; font-weight: bold; color: #666; width: 150px;">Email:</td>
                                            <td style="padding: 8px 0;"><?php echo htmlspecialchars($provider['email']); ?></td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Phone:</td>
                                            <td style="padding: 8px 0;"><?php echo htmlspecialchars($provider['phone']); ?></td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Address:</td>
                                            <td style="padding: 8px 0;"><?php echo htmlspecialchars($provider['address']); ?></td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 8px 0; font-weight: bold; color: #666;">City:</td>
                                            <td style="padding: 8px 0;"><?php echo htmlspecialchars($provider['city'] ?? 'N/A'); ?></td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Experience:</td>
                                            <td style="padding: 8px 0;"><?php echo $provider['experience_years']; ?> years</td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Hourly Rate:</td>
                                            <td style="padding: 8px 0;">৳<?php echo number_format($provider['hourly_rate'], 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Services:</td>
                                            <td style="padding: 8px 0;">
                                                <?php if ($provider['services']): ?>
                                                    <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                                        <?php foreach (explode(', ', $provider['services']) as $svc): ?>
                                                            <span style="background: var(--light-color); padding: 4px 12px; border-radius: 20px; font-size: 13px;">
                                                                <?php echo htmlspecialchars($svc); ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span style="color: #999;">None selected</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Applied:</td>
                                            <td style="padding: 8px 0;"><?php echo date('d M Y, H:i', strtotime($provider['created_at'])); ?></td>
                                        </tr>
                                    </table>

                                    <!-- Action Buttons -->
                                    <div style="display: flex; gap: 15px;">
                                        <form method="POST" action="<?php echo BASE_URL; ?>actions/approve_provider.php" style="margin: 0;">
                                            <input type="hidden" name="provider_id" value="<?php echo $provider['provider_id']; ?>">
                                            <button type="submit" class="btn btn-success" style="padding: 10px 20px; margin: 0;">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                        </form>
                                        <button onclick="showRejectModal(<?php echo $provider['provider_id']; ?>)" class="btn" style="padding: 10px 20px; margin: 0; background-color: var(--danger-color); color: white; border: none; border-radius: 5px; cursor: pointer;">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 15px; padding: 40px; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
            <h3 style="margin-bottom: 20px; color: var(--dark-color);">Reject Provider Application</h3>
            <form id="rejectForm" method="POST" action="<?php echo BASE_URL; ?>actions/reject_provider.php">
                <input type="hidden" id="reject_provider_id" name="provider_id">
                <div class="form-group">
                    <label for="rejection_reason">Rejection Reason (Optional)</label>
                    <textarea id="rejection_reason" name="rejection_reason" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; min-height: 120px;"></textarea>
                </div>
                <div style="display: flex; gap: 15px;">
                    <button type="submit" class="btn btn-danger" style="flex: 1; padding: 10px;">Confirm Rejection</button>
                    <button type="button" onclick="closeRejectModal()" class="btn" style="flex: 1; padding: 10px; background-color: #999; color: white; border: none; border-radius: 5px; cursor: pointer;">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
.btn-danger {
    background-color: var(--danger-color);
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    padding: 10px 20px;
    font-weight: 600;
    transition: all 0.3s;
}

.btn-danger:hover {
    background-color: #c0392b;
    transform: translateY(-2px);
}
</style>

<script>
function showRejectModal(providerId) {
    document.getElementById('reject_provider_id').value = providerId;
    document.getElementById('rejectModal').style.display = 'flex';
}

function closeRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
}

document.getElementById('rejectModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeRejectModal();
    }
});
</script>

<?php include '../includes/footer.php'; ?>
