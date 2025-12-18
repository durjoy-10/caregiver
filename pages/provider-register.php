<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Ensure verification column exists for providers
@$conn->query("ALTER TABLE service_providers ADD COLUMN IF NOT EXISTS verification_token VARCHAR(255) DEFAULT NULL");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $experience_years = intval($_POST['experience_years']);
    $hourly_rate = floatval($_POST['hourly_rate']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $services = isset($_POST['services']) ? $_POST['services'] : [];

    $errors = [];

    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || 
        empty($address) || empty($city) || empty($password) || empty($services)) {
        $errors[] = isset($lang['error_required']) ? $lang['error_required'] : "Please fill all required fields and select at least one service.";
    }

    // Validate email
    if (!isValidEmail($email)) {
        $errors[] = isset($lang['error_invalid_email']) ? $lang['error_invalid_email'] : "Invalid email format.";
    }

    // Validate phone (Bangladesh 11-digit format: 01XXXXXXXXX)
    if (!preg_match('/^01\d{9}$/', $phone)) {
        $errors[] = isset($lang['error_invalid_phone']) ? $lang['error_invalid_phone'] : "Invalid phone number (use 01XXXXXXXXX).";
    }

    // Validate password
    if ($password !== $confirm_password) {
        $errors[] = isset($lang['error_password_mismatch']) ? $lang['error_password_mismatch'] : "Passwords do not match.";
    }

    if (strlen($password) < 6) {
        $errors[] = isset($lang['error_password_length']) ? $lang['error_password_length'] : "Password must be at least 6 characters.";
    }

    // Check if email already exists
    if (getProviderByEmail($email, $conn)) {
        $errors[] = isset($lang['error_email_exists']) ? $lang['error_email_exists'] : "This email is already registered.";
    }

    // Validate experience and rate
    if ($experience_years < 0) {
        $errors[] = isset($lang['error_experience_invalid']) ? $lang['error_experience_invalid'] : "Experience years must be valid.";
    }

    if ($hourly_rate <= 0) {
        $errors[] = isset($lang['error_hourly_rate']) ? $lang['error_hourly_rate'] : "Hourly rate must be greater than zero.";
    }

    // Handle NID image upload
    $nid_image_filename = null;
    if (isset($_FILES['nid_image']) && $_FILES['nid_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['nid_image'];
        // Handle PHP upload errors with clear messages
        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $errors[] = isset($lang['error_file_too_large']) ? $lang['error_file_too_large'] : "NID image is too large (max 5MB).";
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $errors[] = isset($lang['error_file_partial']) ? $lang['error_file_partial'] : "File was only partially uploaded.";
                    break;
                case UPLOAD_ERR_NO_TMP_DIR:
                case UPLOAD_ERR_CANT_WRITE:
                case UPLOAD_ERR_EXTENSION:
                default:
                    $errors[] = isset($lang['error_file_upload']) ? $lang['error_file_upload'] : "Error uploading file.";
            }
        } else {
            // Size check
            if ($file['size'] > 5 * 1024 * 1024) {
                $errors[] = isset($lang['error_file_too_large']) ? $lang['error_file_too_large'] : "NID image is too large (max 5MB).";
            } else {
                // Validate MIME using finfo
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                $allowed = ['image/jpeg', 'image/png'];
                if (!in_array($mime, $allowed)) {
                    $errors[] = isset($lang['error_file_upload']) ? $lang['error_file_upload'] : "Only JPG or PNG images allowed.";
                } else {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                        $errors[] = isset($lang['error_file_upload']) ? $lang['error_file_upload'] : "Only JPG or PNG images allowed.";
                    } else {
                        $nid_image_filename = 'nid_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                        // Ensure NID directory exists
                        $nid_dir = __DIR__ . '/../assets/images/nid/';
                        if (!is_dir($nid_dir) && !mkdir($nid_dir, 0755, true)) {
                            $errors[] = isset($lang['error_file_upload']) ? $lang['error_file_upload'] : "Failed to create NID directory.";
                        } else {
                            $dest = $nid_dir . $nid_image_filename;
                            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                                $errors[] = isset($lang['error_file_upload']) ? $lang['error_file_upload'] : "Failed to save NID image.";
                                error_log('provider-register: move_uploaded_file failed for NID: ' . $dest . ' php_error=' . print_r(error_get_last(), true));
                            }
                        }
                    }
                }
            }
        }
    } else {
        $errors[] = isset($lang['error_nid_required']) ? $lang['error_nid_required'] : "NID image is required.";
    }

    // Handle profile picture upload (optional)
    $profile_pic_filename = null;
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['profile_pic'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $errors[] = isset($lang['error_profile_too_large']) ? $lang['error_profile_too_large'] : "Profile picture is too large (max 2MB).";
                    break;
                default:
                    $errors[] = isset($lang['error_profile_upload']) ? $lang['error_profile_upload'] : "Error uploading profile picture.";
            }
        } else {
            if ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = isset($lang['error_profile_too_large']) ? $lang['error_profile_too_large'] : "Profile picture is too large (max 2MB).";
            } else {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                $allowed = ['image/jpeg', 'image/png'];
                if (!in_array($mime, $allowed)) {
                    $errors[] = isset($lang['error_profile_upload']) ? $lang['error_profile_upload'] : "Only JPG or PNG images allowed.";
                } else {
                    // Ensure directory exists and is writable
                    $profile_dir = __DIR__ . '/../assets/images/profiles/';
                    if (!is_dir($profile_dir) && !mkdir($profile_dir, 0755, true)) {
                        $errors[] = isset($lang['error_profile_upload']) ? $lang['error_profile_upload'] : "Failed to create profile directory.";
                    } else {
                        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                        if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                            $errors[] = isset($lang['error_profile_upload']) ? $lang['error_profile_upload'] : "Only JPG or PNG images allowed.";
                        } else {
                            $profile_pic_filename = 'profile_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                            $dest = $profile_dir . $profile_pic_filename;
                            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                                $errors[] = isset($lang['error_profile_upload']) ? $lang['error_profile_upload'] : "Failed to save profile picture.";
                                error_log('provider-register: move_uploaded_file failed for profile: ' . $dest . ' php_error=' . print_r(error_get_last(), true));
                                $profile_pic_filename = null;
                            }
                        }
                    }
                }
            }
        }
    }
    // Note: profile_pic is optional, so if no file uploaded or upload fails, $profile_pic_filename remains null

    // If no errors, insert provider and services
    if (empty($errors)) {
        $hashed_password = hashPassword($password);
        $status = 'pending';
        $is_active = 0;

        $insertSql = "INSERT INTO service_providers 
                      (first_name, last_name, email, phone, address, city, password, 
                       experience_years, hourly_rate, profile_pic, nid_image, status, is_active) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($insertSql);
        if ($stmt === false) {
            error_log('provider-register: prepare failed - ' . $conn->error);
            $errors[] = isset($lang['error_account_create']) ? $lang['error_account_create'] : "Server error. Please try again later.";
        } else {
            $stmt->bind_param(
                "sssssssidsssi",
                $first_name,
                $last_name,
                $email,
                $phone,
                $address,
                $city,
                $hashed_password,
                $experience_years,
                $hourly_rate,
                $profile_pic_filename,
                $nid_image_filename,
                $status,
                $is_active
            );

            if (!$stmt->execute()) {
                error_log('provider-register: execute failed - ' . $stmt->error);
                $errors[] = isset($lang['error_account_create']) ? $lang['error_account_create'] : "Server error. Please try again later.";
            } else {
                $provider_id = $conn->insert_id;

                // Generate verification token and update provider row (email verification)
                $verification_token = bin2hex(random_bytes(32));
                $u = $conn->prepare("UPDATE service_providers SET verification_token = ? WHERE provider_id = ?");
                if ($u) {
                    $u->bind_param('si', $verification_token, $provider_id);
                    @$u->execute();
                }

                // send verification email if mail helper exists
                if (file_exists(__DIR__ . '/../includes/mail.php')) {
                    require_once __DIR__ . '/../includes/mail.php';
                    $verifyUrl = BASE_URL . 'pages/verify.php?type=provider&token=' . $verification_token;
                    $subject = 'Verify your CareGiver provider account';
                    $body = "Hello " . htmlspecialchars($first_name) . ",<br><br>Thanks for registering as a provider at CareGiver. Please verify your email by clicking:<br><br><a href=\"$verifyUrl\">Verify Email</a><br><br>After email verification, admin will review your profile for approval.<br><br>Best,<br>CareGiver Team";
                    sendMail($email, $first_name . ' ' . $last_name, $subject, $body);
                }

                // notify admin about new provider registration
                $msg = 'New provider registered: ' . $first_name . ' ' . $last_name;
                $n = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('provider', 0, ?)");
                $n->bind_param('s', $msg);
                @$n->execute();

                // Insert provider services
                $serviceStmt = $conn->prepare("INSERT INTO provider_services (provider_id, service_id) VALUES (?, ?)");
                if ($serviceStmt === false) {
                    error_log('provider-register: provider_services prepare failed - ' . $conn->error);
                    $errors[] = isset($lang['error_account_create']) ? $lang['error_account_create'] : "Server error. Please try again later.";
                } else {
                    foreach ($services as $svc) {
                        $svcId = intval($svc);
                        $serviceStmt->bind_param('ii', $provider_id, $svcId);
                        $serviceStmt->execute();
                    }
                    $serviceStmt->close();
                }

                $success = isset($lang['success_registration']) ? $lang['success_registration'] : "Registration submitted! Please wait for admin approval.";
                $_POST = []; // Clear form
            }
        }
    }
}

$page_title = 'সেবা প্রদানকারী নিবন্ধন';
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container" style="max-width: 700px; margin: 50px auto; padding: 20px;">
        <div class="card">
                    <div class="card-header">
                        <h2 style="text-align: center; margin: 0;"><?php echo htmlspecialchars($lang['provider_register_title'] ?? 'Service Provider Registration'); ?></h2>
                    </div>
            <div class="card-body">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success" style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <strong><?php echo htmlspecialchars($lang['register_submit'] ?? 'Success'); ?></strong> <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <strong>ত্রুটি:</strong>
                        <?php foreach ($errors as $error): ?>
                            <p style="margin: 5px 0;">• <?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <h3 style="color: var(--primary-color); margin-bottom: 20px; margin-top: 20px;" data-i18n="personal_info"><?php echo htmlspecialchars($lang['personal_info'] ?? 'Personal Information'); ?></h3>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="first_name" data-i18n="first_name"><?php echo htmlspecialchars($lang['first_name'] ?? 'First Name'); ?> *</label>
                            <input type="text" id="first_name" name="first_name" required value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;" placeholder="<?php echo htmlspecialchars($lang['first_name'] ?? 'First Name'); ?>">
                        </div>

                        <div class="form-group">
                            <label for="last_name" data-i18n="last_name"><?php echo htmlspecialchars($lang['last_name'] ?? 'Last Name'); ?> *</label>
                            <input type="text" id="last_name" name="last_name" required value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;" placeholder="<?php echo htmlspecialchars($lang['last_name'] ?? 'Last Name'); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email" data-i18n="email"><?php echo htmlspecialchars($lang['email'] ?? 'Email Address'); ?> *</label>
                        <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;" placeholder="<?php echo htmlspecialchars($lang['email'] ?? 'Email Address'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="phone" data-i18n="phone"><?php echo htmlspecialchars($lang['phone'] ?? 'Phone Number (01XXXXXXXXX)'); ?> *</label>
                        <input type="tel" id="phone" name="phone" required pattern="01[0-9]{9}" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" placeholder="01812345678" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                    </div>

                    <h3 style="color: var(--primary-color); margin-bottom: 20px; margin-top: 20px;" data-i18n="address"><?php echo htmlspecialchars($lang['address'] ?? 'Full Address'); ?></h3>

                    <div class="form-group">
                        <label for="address" data-i18n="address"><?php echo htmlspecialchars($lang['address'] ?? 'Full Address'); ?> *</label>
                        <textarea id="address" name="address" required rows="3" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="city" data-i18n="city"><?php echo htmlspecialchars($lang['city'] ?? 'City/Area'); ?> *</label>
                        <input type="text" id="city" name="city" required value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>" placeholder="ঢাকা" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                    </div>

                    <h3 style="color: var(--primary-color); margin-bottom: 20px; margin-top: 20px;" data-i18n="professional_info"><?php echo htmlspecialchars($lang['professional_info'] ?? 'Professional Information'); ?></h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="experience_years" data-i18n="experience_years"><?php echo htmlspecialchars($lang['experience_years'] ?? 'Experience (years)'); ?> *</label>
                            <input type="number" id="experience_years" name="experience_years" min="0" required value="<?php echo isset($_POST['experience_years']) ? htmlspecialchars($_POST['experience_years']) : ''; ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>

                        <div class="form-group">
                            <label for="hourly_rate" data-i18n="hourly_rate"><?php echo htmlspecialchars($lang['hourly_rate'] ?? 'Hourly Rate (৳)'); ?> *</label>
                            <input type="number" id="hourly_rate" name="hourly_rate" min="1" step="1" required value="<?php echo isset($_POST['hourly_rate']) ? htmlspecialchars($_POST['hourly_rate']) : ''; ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                    </div>

                    <h3 style="color: var(--primary-color); margin-bottom: 20px; margin-top: 20px;" data-i18n="select_services"><?php echo htmlspecialchars($lang['select_services'] ?? 'Select Services'); ?></h3>

                    <div style="background-color: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <p style="margin-top: 0; color: #666;" data-i18n="services_instructions"><?php echo htmlspecialchars($lang['services_instructions'] ?? 'Select the services you can provide (at least one)'); ?> *</p>
                        <?php
                        $all_services = getAllServices($conn);
                        foreach ($all_services as $service):
                        ?>
                            <label style="display: block; margin-bottom: 12px; cursor: pointer;">
                                <input type="checkbox" name="services[]" value="<?php echo $service['service_id']; ?>" 
                                       <?php echo isset($_POST['services']) && in_array($service['service_id'], $_POST['services']) ? 'checked' : ''; ?> 
                                       style="margin-right: 10px;">
                                <span><?php echo htmlspecialchars($service['service_name']); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <h3 style="color: var(--primary-color); margin-bottom: 20px; margin-top: 20px;"><?php echo htmlspecialchars($lang['select_services'] ?? 'Documents & Photos'); ?></h3>

                    <div class="form-group">
                        <label for="nid_image" data-i18n="nid_label"><?php echo htmlspecialchars($lang['nid_label'] ?? 'National ID (NID) image (JPG/PNG, max 5MB)'); ?> *</label>
                        <div style="border: 2px dashed var(--primary-color); padding: 20px; border-radius: 8px; text-align: center; background-color: #f8f9fa;">
                            <input type="file" id="nid_image" name="nid_image" accept="image/jpeg,image/png" required style="width: 100%;">
                            <p style="color: #666; margin-top: 10px; font-size: 14px;" data-i18n="nid_help"><?php echo htmlspecialchars($lang['nid_help'] ?? 'Upload a clear photo of your NID. Required for verification.'); ?></p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="profile_pic" data-i18n="profile_pic_label"><?php echo htmlspecialchars($lang['profile_pic_label'] ?? 'Profile picture (JPG/PNG, max 2MB) - optional'); ?></label>
                        <div style="border: 2px dashed #ddd; padding: 20px; border-radius: 8px; text-align: center; background-color: #f8f9fa;">
                            <input type="file" id="profile_pic" name="profile_pic" accept="image/jpeg,image/png" style="width: 100%;">
                            <p style="color: #666; margin-top: 10px; font-size: 14px;" data-i18n="profile_pic_help"><?php echo htmlspecialchars($lang['profile_pic_help'] ?? 'Upload a professional portrait'); ?></p>
                        </div>
                    </div>

                    <h3 style="color: var(--primary-color); margin-bottom: 20px; margin-top: 20px;" data-i18n="password_heading"><?php echo htmlspecialchars($lang['password_heading'] ?? 'Password'); ?></h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="password" data-i18n="password_heading"><?php echo htmlspecialchars($lang['password_heading'] ?? 'Password'); ?> (<?php echo htmlspecialchars($lang['error_password_length'] ?? 'min 6'); ?>) *</label>
                            <input type="password" id="password" name="password" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password" data-i18n="confirm_password"><?php echo htmlspecialchars($lang['confirm_password'] ?? 'Confirm Password'); ?> *</label>
                            <input type="password" id="confirm_password" name="confirm_password" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 30px; padding: 15px; font-size: 16px;" data-i18n="register_submit"><?php echo htmlspecialchars($lang['register_submit'] ?? 'Register'); ?></button>
                </form>

                <div style="text-align: center; margin-top: 20px;">
                    <p><?php echo htmlspecialchars($lang['already_account'] ?? 'Already have an account?'); ?> <a href="provider-login.php" style="color: var(--primary-color); text-decoration: none;"><?php echo htmlspecialchars($lang['login_here'] ?? 'Login here'); ?></a></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
