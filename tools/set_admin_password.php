<?php
require_once __DIR__ . '/../includes/config.php';

$hash = '$2y$12$/91DAv1PooGmpPEFsqqGjuHR4zwA0cfT9zq.RptIMWjhVpnQ.WQfW';
$email = 'admin@caregiver.com';

$stmt = $conn->prepare("UPDATE admin SET password = ? WHERE email = ?");
$stmt->bind_param('ss', $hash, $email);
if ($stmt->execute()) {
    echo "Password updated.\n";
    $res = $conn->prepare("SELECT admin_id, email, password, is_active FROM admin WHERE email = ?");
    $res->bind_param('s', $email);
    $res->execute();
    $row = $res->get_result()->fetch_assoc();
    print_r($row);
} else {
    echo "Failed to update: " . $conn->error . "\n";
}

$stmt->close();
$conn->close();
?>