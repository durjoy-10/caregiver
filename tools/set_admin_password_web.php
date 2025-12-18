<?php
// Small web utility to set admin password hash. Visit this via browser only.
require_once __DIR__ . '/../includes/config.php';

// New password to set (plain text)
$new_password_plain = '123456';
// Pre-generated bcrypt hash (kept stable so re-running is idempotent)
$hash = password_hash($new_password_plain, PASSWORD_BCRYPT);
$email = 'admin@caregiver.com';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update password
    $stmt = $conn->prepare("UPDATE admin SET password = ?, is_active = TRUE WHERE email = ?");
    $stmt->bind_param('ss', $hash, $email);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;
    echo '<p>Update executed: ' . ($ok ? 'OK' : 'FAILED') . '</p>';
    echo '<p>Rows affected: ' . $affected . '</p>';

    // Show current row
    $show = $conn->prepare("SELECT admin_id, first_name, last_name, email, password, is_active FROM admin WHERE email = ?");
    $show->bind_param('s', $email);
    $show->execute();
    $row = $show->get_result()->fetch_assoc();
    echo '<pre>' . htmlspecialchars(print_r($row, true)) . '</pre>';

    echo '<p><strong>Now try logging in at</strong> <a href="' . BASE_URL . 'pages/admin-login.php">' . BASE_URL . 'pages/admin-login.php</a> using:</p>';
    echo '<ul><li>Email: ' . htmlspecialchars($email) . '</li><li>Password: ' . htmlspecialchars($new_password_plain) . '</li></ul>';
    echo '<p>When you finish, delete this file: <code>tools/set_admin_password_web.php</code></p>';
    exit;
}

?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Set Admin Password</title>
</head>
<body style="font-family: Arial, sans-serif; max-width:800px; margin:40px;">
    <h2>Set admin password (web)</h2>
    <p>This utility will set the admin (<strong><?php echo htmlspecialchars($email); ?></strong>) password to <strong>123456</strong> (bcrypt-hashed). Use only from your local browser and delete the file afterwards.</p>
    <form method="post">
        <button type="submit" style="padding:10px 18px; font-size:16px;">Update Admin Password</button>
    </form>
    <hr>
    <p>If phpMyAdmin is easier, run this SQL in phpMyAdmin SQL tab instead:</p>
    <pre>UPDATE admin SET password = '<?php echo addslashes($hash); ?>' WHERE email = 'admin@caregiver.com';</pre>
</body>
</html>