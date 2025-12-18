<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Email and password are required";
    } elseif (!isValidEmail($email)) {
        $error = "Invalid email format";
    } else {
        $admin = getAdminByEmail($email, $conn);
        
        if ($admin) {
            // Normal: password stored as bcrypt
            if (verifyPassword($password, $admin['password'])) {
                if ($admin['is_active']) {
                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['admin_name'] = $admin['first_name'] . ' ' . $admin['last_name'];
                    $_SESSION['admin_email'] = $admin['email'];
                    header("Location: " . BASE_URL . "admin/dashboard.php");
                    exit();
                } else {
                    $error = "Your account has been deactivated";
                }
            } else {
                // Backwards-compatibility: some installs may have stored plaintext password
                // If provided password matches stored value exactly, upgrade to bcrypt and login
                if ($admin['password'] === $password) {
                    $newHash = hashPassword($password);
                    $upd = $conn->prepare("UPDATE admin SET password = ? WHERE admin_id = ?");
                    if ($upd) {
                        $upd->bind_param('si', $newHash, $admin['admin_id']);
                        $upd->execute();
                        $upd->close();
                    }

                    if ($admin['is_active']) {
                        $_SESSION['admin_id'] = $admin['admin_id'];
                        $_SESSION['admin_name'] = $admin['first_name'] . ' ' . $admin['last_name'];
                        $_SESSION['admin_email'] = $admin['email'];
                        header("Location: " . BASE_URL . "admin/dashboard.php");
                        exit();
                    } else {
                        $error = "Your account has been deactivated";
                    }
                } else {
                    $error = "Invalid email or password";
                }
            }
        } else {
            $error = "Invalid email or password";
        }
    }
}

$page_title = 'Admin Login';
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container" style="max-width: 500px; margin: 50px auto;">
        <div class="card">
            <div class="card-header">
                <h2 style="text-align: center; margin: 0;"><?php echo htmlspecialchars($lang['admin_login'] ?? 'Admin Login'); ?></h2>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email"><?php echo htmlspecialchars($lang['email'] ?? 'Email Address'); ?></label>
                        <input type="email" id="email" name="email" required>
                    </div>

                    <div class="form-group">
                        <label for="password"><?php echo htmlspecialchars($lang['password'] ?? 'Password'); ?></label>
                        <input type="password" id="password" name="password" required>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;"><?php echo htmlspecialchars($lang['login_title'] ?? 'Login'); ?></button>
                </form>

                <div style="text-align: center; margin-top: 20px;">
                    <p><a href="<?php echo BASE_URL; ?>" style="color: var(--primary-color);">Back to Home</a></p>
                    <p>Don't have an admin account? <a href="admin-register.php" style="color: var(--primary-color);">Register here</a></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
