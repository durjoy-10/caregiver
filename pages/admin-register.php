<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $errors[] = 'All fields are required';
    }

    if (!isValidEmail($email)) {
        $errors[] = 'Invalid email address';
    }

    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }

    // Prevent duplicate admin emails
    if (getAdminByEmail($email, $conn)) {
        $errors[] = 'An admin with this email already exists';
    }

    if (empty($errors)) {
        $hash = hashPassword($password);
        $role = 'Admin';
        $is_active = 1;

        $stmt = $conn->prepare("INSERT INTO admin (first_name, last_name, email, password, phone, role, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->bind_param('sssssis', $first_name, $last_name, $email, $hash, $phone, $role, $is_active);
        if ($stmt->execute()) {
            $success = 'Admin account created successfully. You can now login.';
            header('Refresh:2; url=admin-login.php');
            exit;
        } else {
            $errors[] = 'Failed to create admin: ' . $conn->error;
        }
    }
}

$page_title = 'Admin Registration';
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container" style="max-width: 600px; margin: 50px auto;">
        <div class="card">
            <div class="card-header">
                <h2 style="text-align:center; margin:0;">Admin Registration</h2>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?>
                            <p><?php echo htmlspecialchars($e); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="post" action="">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <div class="form-group">
                            <label for="first_name">First name</label>
                            <input type="text" id="first_name" name="first_name" required value="<?php echo isset($_POST['first_name'])?htmlspecialchars($_POST['first_name']):''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last name</label>
                            <input type="text" id="last_name" name="last_name" required value="<?php echo isset($_POST['last_name'])?htmlspecialchars($_POST['last_name']):''; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email'])?htmlspecialchars($_POST['email']):''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" value="<?php echo isset($_POST['phone'])?htmlspecialchars($_POST['phone']):''; ?>">
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%; margin-top:12px;">Register Admin</button>
                </form>

                <div style="text-align:center; margin-top:12px;">
                    <a href="admin-login.php">Back to Admin Login</a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
