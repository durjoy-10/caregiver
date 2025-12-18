<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = isset($lang['invalid_credentials']) ? $lang['invalid_credentials'] : "Email and password are required";
    } elseif (!isValidEmail($email)) {
        $error = isset($lang['invalid_credentials']) ? $lang['invalid_credentials'] : "Invalid email format";
    } else {
        $provider = getProviderByEmail($email, $conn);
        
        if ($provider && verifyPassword($password, $provider['password'])) {
            // Check if provider is approved
            if ($provider['status'] !== 'approved') {
                $error = isset($lang['account_pending']) ? $lang['account_pending'] : "Your account is not yet approved.";
            } elseif (!$provider['is_active']) {
                $error = isset($lang['account_inactive']) ? $lang['account_inactive'] : "Your account has been deactivated";
            } else {
                $_SESSION['provider_id'] = $provider['provider_id'];
                $_SESSION['provider_name'] = $provider['first_name'] . ' ' . $provider['last_name'];
                $_SESSION['provider_email'] = $provider['email'];
                $_SESSION['profile_pic'] = !empty($provider['profile_pic']) ? $provider['profile_pic'] : null;
                header("Location: " . BASE_URL . "provider/dashboard.php");
                exit();
            }
        } else {
            $error = isset($lang['invalid_credentials']) ? $lang['invalid_credentials'] : "Invalid email or password";
        }
    }
}

$page_title = 'সেবা প্রদানকারী লগইন';
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container" style="max-width: 500px; margin: 50px auto;">
        <div class="card">
            <div class="card-header">
                <h2 style="text-align: center; margin: 0;"><?php echo htmlspecialchars($lang['provider_login'] ?? 'Provider Login'); ?></h2>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" style="background-color: #f8d7da; color: #721c24; padding: 12px; border-radius: 5px; margin-bottom: 20px;">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email"><?php echo htmlspecialchars($lang['email'] ?? 'Email'); ?></label>
                        <input type="email" id="email" name="email" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                    </div>

                    <div class="form-group">
                        <label for="password"><?php echo htmlspecialchars($lang['password'] ?? 'Password'); ?></label>
                        <input type="password" id="password" name="password" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;"><?php echo htmlspecialchars($lang['login_title'] ?? 'Login'); ?></button>
                </form>

                <div style="text-align: center; margin-top: 20px;">
                    <p><?php echo htmlspecialchars($lang['no_account'] ?? "Don't have an account?"); ?> <a href="provider-register.php" style="color: var(--primary-color); text-decoration: none;"><?php echo htmlspecialchars($lang['register_here'] ?? 'Register here'); ?></a></p>
                    <p><a href="<?php echo BASE_URL; ?>" style="color: var(--primary-color); text-decoration: none;"><?php echo htmlspecialchars($lang['back_home'] ?? 'Back to Home'); ?></a></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
