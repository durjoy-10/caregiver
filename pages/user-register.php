<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Ensure verification columns exist (safe migration if DB missing columns)
@$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_verified TINYINT(1) DEFAULT 0");
@$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS verification_token VARCHAR(255) DEFAULT NULL");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    $errors = [];

    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($password)) {
        $errors[] = "All fields are required";
    }

    if (!isValidEmail($email)) {
        $errors[] = "Invalid email format";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long";
    }

    if (getUserByEmail($email, $conn)) {
        $errors[] = "Email already exists";
    }

    // Handle profile picture upload
    $profile_pic_filename = null;
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $file = $_FILES['profile_pic'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Error uploading profile image";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = "Profile image must be less than 2MB";
        } elseif (!in_array(mime_content_type($file['tmp_name']), $allowed)) {
            $errors[] = "Only JPG, PNG or WEBP images allowed";
        } else {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $profile_pic_filename = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $dest = __DIR__ . '/../assets/images/profiles/' . $profile_pic_filename;
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                $errors[] = "Failed to save profile image";
            }
        }
    }

    if (empty($errors)) {
        $hashed_password = hashPassword($password);
        $verification_token = bin2hex(random_bytes(32));
        $is_verified = 0;

        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, phone, password, profile_pic, is_verified, verification_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssis", $first_name, $last_name, $email, $phone, $hashed_password, $profile_pic_filename, $is_verified, $verification_token);

        if ($stmt->execute()) {
            // send verification email (if mail helper exists)
            if (file_exists(__DIR__ . '/../includes/mail.php')) {
                require_once __DIR__ . '/../includes/mail.php';
                $verifyUrl = BASE_URL . 'pages/verify.php?type=user&token=' . $verification_token;
                $subject = 'Verify your CareGiver account';
                $body = "Hello " . htmlspecialchars($first_name) . ",<br><br>Thank you for registering at CareGiver. Please verify your email by clicking the link below:<br><br><a href=\"$verifyUrl\">Verify Email</a><br><br>If you didn't register, you can ignore this email.<br><br>Best,<br>CareGiver Team";
                sendMail($email, $first_name . ' ' . $last_name, $subject, $body);
            }

            // notify admin about new user registration
            $msg = 'New user registered: ' . $first_name . ' ' . $last_name;
            $n = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('provider', 0, ?)");
            $n->bind_param('s', $msg);
            @$n->execute();

            $success = "Registration successful! Please check your email to verify your account.";
            header("Refresh: 2; url=user-login.php");
        } else {
            $errors[] = "Error creating account. Please try again.";
            // attempt to remove uploaded file if DB failed
            if ($profile_pic_filename && file_exists(__DIR__ . '/../assets/images/profiles/' . $profile_pic_filename)) {
                @unlink(__DIR__ . '/../assets/images/profiles/' . $profile_pic_filename);
            }
        }
    }
}

$page_title = 'User Registration';
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container" style="max-width: 500px; margin: 50px auto;">
        <div class="card">
            <div class="card-header">
                <h2 style="text-align: center; margin: 0;" data-i18n="forms.register.title">Create Account</h2>
            </div>
            <div class="card-body">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="first_name" data-i18n="forms.register.first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" required value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" data-i18n="forms.register.first_name_placeholder">
                    </div>

                    <div class="form-group">
                        <label for="last_name" data-i18n="forms.register.last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" required value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" data-i18n="forms.register.last_name_placeholder">
                    </div>

                    <div class="form-group">
                        <label for="email" data-i18n="forms.register.email">Email Address</label>
                        <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" data-i18n="forms.register.email_placeholder">
                    </div>

                    <div class="form-group">
                        <label for="phone" data-i18n="forms.register.phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" data-i18n="forms.register.phone_placeholder">
                    </div>

                    <div class="form-group">
                        <label for="password" data-i18n="forms.register.password">Password</label>
                        <input type="password" id="password" name="password" required data-i18n="forms.register.password_placeholder">
                    </div>

                    <div class="form-group">
                        <label for="confirm_password" data-i18n="forms.register.confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>

                    <div class="form-group">
                        <label for="profile_pic">Profile Picture</label>
                        <input type="file" id="profile_pic" name="profile_pic" accept="image/*">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;" data-i18n="forms.register.submit">Register</button>
                </form>

                <div style="text-align: center; margin-top: 20px;">
                    <p>Already have an account? <a href="user-login.php" style="color: var(--primary-color);">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
