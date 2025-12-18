<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isUserLoggedIn()) {
    redirectToLogin('user');
}

$user = getUserById($_SESSION['user_id'], $conn);
$page_title = 'User Dashboard';
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container">
        <div class="dashboard" style="margin: 50px auto;">
            <!-- Sidebar -->
            <aside class="sidebar">
                <ul>
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="bookings.php">My Bookings</a></li>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </aside>

            <!-- Content -->
            <div class="dashboard-content">
                <h2>Welcome, <?php echo htmlspecialchars($user['first_name']); ?>!</h2>
                
                <div class="grid grid-3" style="margin-top: 30px; margin-bottom: 30px;">
                    <div class="card" style="text-align: center; padding: 30px;">
                        <h3 style="color: var(--primary-color); font-size: 32px;">0</h3>
                        <p>Active Bookings</p>
                    </div>
                    <div class="card" style="text-align: center; padding: 30px;">
                        <h3 style="color: var(--primary-color); font-size: 32px;">0</h3>
                        <p>Completed Services</p>
                    </div>
                    <div class="card" style="text-align: center; padding: 30px;">
                        <h3 style="color: var(--primary-color); font-size: 32px;">$0</h3>
                        <p>Total Spent</p>
                    </div>
                </div>

                <h3 style="margin-top: 40px; margin-bottom: 20px;">Quick Actions</h3>
                <div class="grid grid-2">
                    <a href="<?php echo BASE_URL; ?>pages/services.php" class="btn btn-primary" style="padding: 20px; text-align: center; display: block;">
                        <i class="fas fa-search"></i> Browse Services
                    </a>
                    <a href="bookings.php" class="btn btn-secondary" style="padding: 20px; text-align: center; display: block;">
                        <i class="fas fa-calendar"></i> View My Bookings
                    </a>
                </div>

                <div style="background-color: var(--light-color); padding: 20px; border-radius: 10px; margin-top: 30px;">
                    <h4>Account Information</h4>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
                    <p><strong>Member Since:</strong> <?php echo formatDate($user['created_at']); ?></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
