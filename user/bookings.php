<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isUserLoggedIn()) {
    redirectToLogin('user');
}

$user = getUserById($_SESSION['user_id'], $conn);
$page_title = 'My Bookings';
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container">
        <div class="dashboard" style="margin: 50px auto;">
            <!-- Sidebar -->
            <aside class="sidebar">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="bookings.php" class="active">My Bookings</a></li>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </aside>

            <!-- Content -->
            <div class="dashboard-content">
                <h2>My Bookings</h2>
                
                <?php
                $stmt = $conn->prepare("
                    SELECT b.*, sp.first_name, sp.last_name, s.service_name 
                    FROM bookings b 
                    JOIN service_providers sp ON b.provider_id = sp.provider_id 
                    JOIN services s ON b.service_id = s.service_id 
                    WHERE b.user_id = ? 
                    ORDER BY b.created_at DESC
                ");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $result = $stmt->get_result();
                $bookings = $result->fetch_all(MYSQLI_ASSOC);

                if (empty($bookings)):
                ?>
                    <div class="alert alert-info">
                        <p>You haven't made any bookings yet. <a href="<?php echo BASE_URL; ?>pages/services.php">Browse services</a> to get started.</p>
                    </div>
                <?php else: ?>
                    <table class="table" style="margin-top: 20px;">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Provider</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($booking['service_name']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></td>
                                    <td><?php echo formatDate($booking['booking_date']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['booking_time']); ?></td>
                                    <td>
                                        <span style="
                                            background-color: <?php 
                                                echo ($booking['status'] == 'Completed') ? '#d4edda' : 
                                                     (($booking['status'] == 'Cancelled') ? '#f8d7da' : '#d1ecf1');
                                            ?>;
                                            padding: 5px 10px; 
                                            border-radius: 5px;
                                        ">
                                            <?php echo htmlspecialchars($booking['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatCurrency($booking['total_amount']); ?></td>
                                    <td>
                                        <a href="#" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">View</a>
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
