<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isAdminLoggedIn()) {
    redirectToLogin('admin');
}

$page_title = 'Manage Providers';
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container">
        <div class="dashboard" style="margin: 50px auto;">
            <!-- Sidebar -->
            <aside class="sidebar">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="users.php">Users</a></li>
                    <li><a href="providers.php" class="active">Providers</a></li>
                    <li><a href="bookings.php">Bookings</a></li>
                    <li><a href="services.php">Services</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </aside>

            <!-- Content -->
            <div class="dashboard-content">
                <h2>Manage Service Providers</h2>
                
                <?php
                $result = $conn->query("SELECT * FROM service_providers ORDER BY created_at DESC");
                $providers = $result->fetch_all(MYSQLI_ASSOC);

                if (empty($providers)):
                ?>
                    <div class="alert alert-info">
                        <p>No service providers found.</p>
                    </div>
                <?php else: ?>
                    <table class="table" style="margin-top: 20px;">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Experience</th>
                                <th>Rate/hr</th>
                                <th>Verified</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($providers as $provider): ?>
                                <tr>
                                    <td><?php echo $provider['provider_id']; ?></td>
                                    <td><?php echo htmlspecialchars($provider['first_name'] . ' ' . $provider['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($provider['email']); ?></td>
                                    <td><?php echo htmlspecialchars($provider['phone']); ?></td>
                                    <td><?php echo $provider['experience_years']; ?> yrs</td>
                                    <td><?php echo formatCurrency($provider['hourly_rate']); ?></td>
                                    <td>
                                        <span style="background-color: <?php echo $provider['is_verified'] ? '#d4edda' : '#fff3cd'; ?>; padding: 5px 10px; border-radius: 5px;">
                                            <?php echo $provider['is_verified'] ? 'Yes' : 'No'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="background-color: <?php echo $provider['is_active'] ? '#d4edda' : '#f8d7da'; ?>; padding: 5px 10px; border-radius: 5px;">
                                            <?php echo $provider['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="provider_view.php?provider_id=<?php echo $provider['provider_id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
