<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isAdminLoggedIn()) {
    redirectToLogin('admin');
}

$page_title = 'Manage Services';
$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $service_name = sanitize($_POST['service_name']);
    $description = sanitize($_POST['description']);
    $icon = sanitize($_POST['icon']);

    if (empty($service_name)) {
        $errors[] = "Service name is required";
    } else {
        $stmt = $conn->prepare("INSERT INTO services (service_name, description, icon) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $service_name, $description, $icon);
        
        if ($stmt->execute()) {
            $success = "Service added successfully!";
        } else {
            $errors[] = "Error adding service. Please try again.";
        }
    }
}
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
                    <li><a href="bookings.php">Bookings</a></li>
                    <li><a href="services.php" class="active">Services</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </aside>

            <!-- Content -->
            <div class="dashboard-content">
                <h2>Manage Services</h2>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Add New Service Form -->
                <div class="card" style="margin-bottom: 30px;">
                    <div class="card-header">
                        <h4>Add New Service</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="add">
                            
                            <div class="form-group">
                                <label for="service_name">Service Name</label>
                                <input type="text" id="service_name" name="service_name" required>
                            </div>

                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description"></textarea>
                            </div>

                            <div class="form-group">
                                <label for="icon">Icon Class</label>
                                <input type="text" id="icon" name="icon" placeholder="e.g., child-care, nursing, etc." value="">
                            </div>

                            <button type="submit" class="btn btn-primary">Add Service</button>
                        </form>
                    </div>
                </div>

                <!-- Services List -->
                <h3 style="margin-top: 40px; margin-bottom: 20px;">Existing Services</h3>
                
                <?php
                $result = $conn->query("SELECT * FROM services ORDER BY service_id DESC");
                $services = $result->fetch_all(MYSQLI_ASSOC);

                if (empty($services)):
                ?>
                    <div class="alert alert-info">
                        <p>No services found.</p>
                    </div>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Service Name</th>
                                <th>Description</th>
                                <th>Icon</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($services as $service): ?>
                                <tr>
                                    <td><?php echo $service['service_id']; ?></td>
                                    <td><?php echo htmlspecialchars($service['service_name']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($service['description'] ?? '', 0, 50)); ?>...</td>
                                    <td><?php echo htmlspecialchars($service['icon']); ?></td>
                                    <td>
                                        <span style="background-color: <?php echo $service['is_active'] ? '#d4edda' : '#f8d7da'; ?>; padding: 5px 10px; border-radius: 5px;">
                                            <?php echo $service['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="#" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">Edit</a>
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
