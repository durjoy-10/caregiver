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
        $user = getUserByEmail($email, $conn);
        
        if ($user && verifyPassword($password, $user['password'])) {
            if ($user['is_active']) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_email'] = $user['email'];
                // profile pic in session
                $_SESSION['profile_pic'] = !empty($user['profile_pic']) ? $user['profile_pic'] : null;
                header("Location: " . BASE_URL . "user/dashboard.php");
                exit();
            } else {
                $error = "Your account has been deactivated";
            }
        } else {
            $error = "Invalid email or password";
        }
    }
}

$page_title = 'User Login';
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container" style="max-width: 500px; margin: 50px auto;">
        <div class="card">
            <div class="card-header">
                <h2 style="text-align: center; margin: 0;" data-i18n="forms.login.title"><?php echo htmlspecialchars($lang['user_login'] ?? 'User Login'); ?></h2>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email" data-i18n="forms.login.email_label">Email Address</label>
                        <input type="email" id="email" name="email" required data-i18n="forms.login.email_placeholder">
                    </div>

                    <div class="form-group">
                        <label for="password" data-i18n="forms.login.password_label">Password</label>
                        <input type="password" id="password" name="password" required data-i18n="forms.login.password_placeholder">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;" data-i18n="forms.login.submit">Login</button>
                </form>

                <div style="text-align: center; margin-top: 20px;">
                    <p><span data-i18n="forms.login.no_account">Don't have an account?</span> <a href="user-register.php" style="color: var(--primary-color);" data-i18n="forms.login.register_link">Register here</a></p>
                    <p><a href="<?php echo BASE_URL; ?>" style="color: var(--primary-color);" data-i18n="forms.login.back_home">Back to Home</a></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
