<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isAdminLoggedIn()) {
    redirectToLogin('admin');
}

$page_title = 'Manage Bookings';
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
                    <li><a href="providers.php">Providers</a></li>
                    <li><a href="bookings.php" class="active">Bookings</a></li>
                    <li><a href="services.php">Services</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </aside>

            <!-- Content -->
            <div class="dashboard-content">
                <h2>Manage Bookings</h2>
                
                <?php
                $result = $conn->query("
                    SELECT b.*, u.first_name as u_fname, u.last_name as u_lname, 
                           sp.first_name as p_fname, sp.last_name as p_lname, s.service_name
                    FROM bookings b
                    JOIN users u ON b.user_id = u.user_id
                    JOIN service_providers sp ON b.provider_id = sp.provider_id
                    JOIN services s ON b.service_id = s.service_id
                    ORDER BY b.created_at DESC
                ");
                $bookings = $result->fetch_all(MYSQLI_ASSOC);

                if (empty($bookings)):
                ?>
                    <div class="alert alert-info">
                        <p>No bookings found.</p>
                    </div>
                <?php else: ?>
                    <table class="table" style="margin-top: 20px;">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Service</th>
                                <th>User</th>
                                <th>Provider</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <td><?php echo $booking['booking_id']; ?></td>
                                    <td><?php echo htmlspecialchars($booking['service_name']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['u_fname'] . ' ' . $booking['u_lname']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['p_fname'] . ' ' . $booking['p_lname']); ?></td>
                                    <td><?php echo formatDate($booking['booking_date']); ?></td>
                                    <td>
                                        <span style="background-color: <?php 
                                            echo ($booking['status'] == 'Completed') ? '#d4edda' : 
                                                 (($booking['status'] == 'Cancelled') ? '#f8d7da' : '#d1ecf1');
                                        ?>; padding: 5px 10px; border-radius: 5px;">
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
