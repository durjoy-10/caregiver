<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

$page_title = 'Service Provider Registration';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $experience_years = intval($_POST['experience_years'] ?? 0);
    $hourly_rate = floatval($_POST['hourly_rate'] ?? 0);
    $services = isset($_POST['services']) && is_array($_POST['services']) ? array_map('intval', $_POST['services']) : [];

    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($password) || empty($address)) {
        $errors[] = "All fields are required";
    }

    if (!isValidEmail($email)) {
        $errors[] = "Invalid email format";
    }

    // Bangladesh phone validation (11 digits, starting with 01)
    if (!preg_match('/^01\d{9}$/', $phone)) {
        $errors[] = "Phone must be 11 digits starting with 01";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long";
    }

    if (getProviderByEmail($email, $conn)) {
        $errors[] = "Email already registered";
    }

    if ($experience_years < 0) {
        $errors[] = "Experience years must be valid";
    }

    if ($hourly_rate <= 0) {
        $errors[] = "Hourly rate must be greater than 0";
    }

    if (empty($services)) {
        $errors[] = "Please select at least one service";
    }

    // Handle NID image upload
    $nid_image_filename = null;
    if (isset($_FILES['nid_image']) && $_FILES['nid_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed = ['image/jpeg', 'image/png'];
        $file = $_FILES['nid_image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Error uploading NID image";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = "NID image must be less than 5MB";
        } elseif (!in_array(mime_content_type($file['tmp_name']), $allowed)) {
            $errors[] = "Only JPG or PNG images allowed for NID";
        } else {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $nid_image_filename = 'nid_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $dest = __DIR__ . '/../assets/images/nid/' . $nid_image_filename;
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                $errors[] = "Failed to save NID image";
            }
        }
    } else {
        $errors[] = "NID image is required";
    }

    // If no errors, insert provider
    if (empty($errors)) {
        $hashed_password = hashPassword($password);
        
        $stmt = $conn->prepare("INSERT INTO service_providers (first_name, last_name, email, phone, password, address, city, experience_years, hourly_rate, nid_image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("sssssssiss", $first_name, $last_name, $email, $phone, $hashed_password, $address, $city, $experience_years, $hourly_rate, $nid_image_filename);
        
        if ($stmt->execute()) {
            $provider_id = $conn->insert_id;
            
            // Insert selected services
            if (!empty($services)) {
                $service_stmt = $conn->prepare("INSERT INTO provider_services (provider_id, service_id) VALUES (?, ?)");
                foreach ($services as $service_id) {
                    $service_stmt->bind_param("ii", $provider_id, $service_id);
                    $service_stmt->execute();
                }
            }

            $success = "Registration submitted! Please wait for admin approval. You will be able to login once approved.";
            header("Refresh: 3; url=provider-login.php");
        } else {
            $errors[] = "Error creating account. Please try again.";
            // Remove uploaded NID if DB insert failed
            if ($nid_image_filename && file_exists(__DIR__ . '/../assets/images/nid/' . $nid_image_filename)) {
                @unlink(__DIR__ . '/../assets/images/nid/' . $nid_image_filename);
            }
        }
    }
}

$page_title = 'Service Provider Registration';
?>
<?php include '../includes/header.php'; ?>

<main>
    <div class="container" style="max-width: 700px; margin: 50px auto;">
        <div class="card">
            <div class="card-header">
                <h2 style="text-align: center; margin: 0; color: var(--primary-color);">Service Provider Registration</h2>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p style="margin: 5px 0;">• <?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <h4 style="color: var(--dark-color); margin-top: 20px;">Personal Information</h4>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="first_name">First Name *</label>
                            <input type="text" id="first_name" name="first_name" required value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="last_name">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" required value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number (Bangladesh) *</label>
                        <input type="tel" id="phone" name="phone" placeholder="01XXXXXXXXX" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        <small style="color: #666;">Format: 11 digits starting with 01 (e.g., 01700123456)</small>
                    </div>

                    <div class="form-group">
                        <label for="address">Address *</label>
                        <textarea id="address" name="address" required style="min-height: 80px;"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="city">City/Area</label>
                        <input type="text" id="city" name="city" value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>">
                    </div>

                    <h4 style="color: var(--dark-color); margin-top: 20px;">Professional Information</h4>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="experience_years">Years of Experience *</label>
                            <input type="number" id="experience_years" name="experience_years" min="0" max="100" required value="<?php echo isset($_POST['experience_years']) ? intval($_POST['experience_years']) : 0; ?>">
                        </div>

                        <div class="form-group">
                            <label for="hourly_rate">Hourly Rate (৳) *</label>
                            <input type="number" id="hourly_rate" name="hourly_rate" min="1" step="0.01" required value="<?php echo isset($_POST['hourly_rate']) ? floatval($_POST['hourly_rate']) : ''; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Services Offered * (Select at least one)</label>
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; max-height: 200px; overflow-y: auto;">
                            <?php
                            $all_services = getAllServices($conn);
                            foreach ($all_services as $service):
                            ?>
                                <label style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px; cursor: pointer;">
                                    <input type="checkbox" name="services[]" value="<?php echo $service['service_id']; ?>" style="width: 18px; height: 18px;">
                                    <span><?php echo htmlspecialchars($service['service_name']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nid_image">NID Image (Front/Back or Single) *</label>
                        <input type="file" id="nid_image" name="nid_image" accept="image/jpeg,image/png" required>
                        <small style="color: #666;">Max 5MB. JPG or PNG format.</small>
                    </div>

                    <h4 style="color: var(--dark-color); margin-top: 20px;">Security</h4>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="password">Password *</label>
                            <input type="password" id="password" name="password" required placeholder="At least 6 characters">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 10px; margin-top: 20px;">Submit for Approval</button>
                </form>

                <div style="text-align: center; margin-top: 20px;">
                    <p>Already registered? <a href="provider-login.php" style="color: var(--primary-color); font-weight: bold;">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
