<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isAdminLoggedIn()) {
    redirectToLogin('admin');
}

$admin = getAdminByEmail($_SESSION['admin_email'], $conn);
$page_title = 'Admin Dashboard';

// Get statistics
$users_count = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$providers_count = $conn->query("SELECT COUNT(*) as count FROM service_providers")->fetch_assoc()['count'];
$bookings_count = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];
$pending_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status='Pending'")->fetch_assoc()['count'];
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container">
        <div class="dashboard" style="margin: 50px auto;">
            <!-- Sidebar -->
            <aside class="sidebar">
                <ul>
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="users.php">Users</a></li>
                    <li><a href="providers.php">Providers</a></li>
                    <li><a href="pending-providers.php">Pending Providers</a></li>
                    <li><a href="bookings.php">Bookings</a></li>
                    <li><a href="services.php">Services</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </aside>

            <!-- Content -->
            <div class="dashboard-content">
                <h2>Admin Dashboard</h2>
                <p style="color: #666; margin-bottom: 30px;">Welcome, <?php echo htmlspecialchars($admin['first_name']); ?></p>
                
                <div class="grid grid-3" style="margin-top: 30px; margin-bottom: 50px;">
                    <div class="card" style="text-align: center; padding: 30px;">
                        <h3 style="color: var(--primary-color); font-size: 32px;"><?php echo $users_count; ?></h3>
                        <p>Total Users</p>
                    </div>
                    <div class="card" style="text-align: center; padding: 30px;">
                        <h3 style="color: var(--primary-color); font-size: 32px;"><?php echo $providers_count; ?></h3>
                        <p>Total Providers</p>
                    </div>
                    <div class="card" style="text-align: center; padding: 30px;">
                        <h3 style="color: var(--primary-color); font-size: 32px;"><?php echo $bookings_count; ?></h3>
                        <p>Total Bookings</p>
                    </div>
                    <div class="card" style="text-align: center; padding: 30px;">
                        <h3 style="color: #f39c12; font-size: 32px;"><?php echo $pending_bookings; ?></h3>
                        <p>Pending Bookings</p>
                    </div>
                </div>

                <h3 style="margin-top: 40px; margin-bottom: 20px;">Quick Actions</h3>
                <div class="grid grid-2">
                    <a href="users.php" class="btn btn-primary" style="padding: 20px; text-align: center; display: block;">
                        <i class="fas fa-users"></i> Manage Users
                    </a>
                    <a href="providers.php" class="btn btn-secondary" style="padding: 20px; text-align: center; display: block;">
                        <i class="fas fa-user-tie"></i> Manage Providers
                    </a>
                    <a href="pending-providers.php" class="btn btn-primary" style="padding: 20px; text-align: center; display: block; background-color: #f39c12;">
                        <i class="fas fa-hourglass-half"></i> Approve Providers
                    </a>
                    <a href="bookings.php" class="btn btn-secondary" style="padding: 20px; text-align: center; display: block;">
                        <i class="fas fa-calendar"></i> View Bookings
                    </a>
                    <a href="services.php" class="btn btn-primary" style="padding: 20px; text-align: center; display: block;">
                        <i class="fas fa-briefcase"></i> Manage Services
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
