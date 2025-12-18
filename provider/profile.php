<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isProviderLoggedIn()) {
    redirectToLogin('provider');
}

$provider = getProviderById($_SESSION['provider_id'], $conn);
$page_title = 'My Profile';
$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $state = sanitize($_POST['state']);
    $country = sanitize($_POST['country']);
    $pincode = sanitize($_POST['pincode']);
    $bio = sanitize($_POST['bio']);
    $experience_years = intval($_POST['experience_years']);
    $hourly_rate = floatval($_POST['hourly_rate']);

    if (empty($first_name) || empty($last_name) || empty($phone)) {
        $errors[] = "Required fields are missing";
    } elseif ($hourly_rate <= 0) {
        $errors[] = "Hourly rate must be greater than 0";
    } else {
        $stmt = $conn->prepare("UPDATE service_providers SET first_name=?, last_name=?, phone=?, address=?, city=?, state=?, country=?, pincode=?, bio=?, experience_years=?, hourly_rate=? WHERE provider_id=?");
        $stmt->bind_param("ssssssssssii", $first_name, $last_name, $phone, $address, $city, $state, $country, $pincode, $bio, $experience_years, $hourly_rate, $_SESSION['provider_id']);
        
        if ($stmt->execute()) {
            $success = "Profile updated successfully!";
            $_SESSION['provider_name'] = $first_name . ' ' . $last_name;
            $provider = getProviderById($_SESSION['provider_id'], $conn);
        } else {
            $errors[] = "Error updating profile. Please try again.";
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
                    <li><a href="bookings.php">Bookings</a></li>
                    <li><a href="profile.php" class="active">My Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </aside>

            <!-- Content -->
            <div class="dashboard-content">
                <h2>My Profile</h2>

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

                <form method="POST" action="">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="first_name">First Name</label>
                            <input type="text" id="first_name" name="first_name" required value="<?php echo htmlspecialchars($provider['first_name']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="last_name">Last Name</label>
                            <input type="text" id="last_name" name="last_name" required value="<?php echo htmlspecialchars($provider['last_name']); ?>">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="email">Email (Read-only)</label>
                            <input type="email" id="email" name="email" disabled value="<?php echo htmlspecialchars($provider['email']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" required value="<?php echo htmlspecialchars($provider['phone']); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="bio">Bio</label>
                        <textarea id="bio" name="bio"><?php echo htmlspecialchars($provider['bio'] ?? ''); ?></textarea>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="experience_years">Years of Experience</label>
                            <input type="number" id="experience_years" name="experience_years" min="0" value="<?php echo htmlspecialchars($provider['experience_years']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="hourly_rate">Hourly Rate ($)</label>
                            <input type="number" id="hourly_rate" name="hourly_rate" min="1" step="0.01" required value="<?php echo htmlspecialchars($provider['hourly_rate']); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($provider['address'] ?? ''); ?>">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="city">City</label>
                            <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($provider['city'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="state">State</label>
                            <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($provider['state'] ?? ''); ?>">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="country">Country</label>
                            <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($provider['country'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="pincode">Pincode</label>
                            <input type="text" id="pincode" name="pincode" value="<?php echo htmlspecialchars($provider['pincode'] ?? ''); ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
