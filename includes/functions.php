<?php
// Security and Utility Functions

// Hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Check if user is logged in
function isUserLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if provider is logged in
function isProviderLoggedIn() {
    return isset($_SESSION['provider_id']);
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Redirect to login
function redirectToLogin($type = 'user') {
    if ($type == 'user') {
        header("Location: " . BASE_URL . "pages/user-login.php");
    } elseif ($type == 'provider') {
        header("Location: " . BASE_URL . "pages/provider-login.php");
    } elseif ($type == 'admin') {
        header("Location: " . BASE_URL . "pages/admin-login.php");
    }
    exit();
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Generate unique token
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Format date
function formatDate($date) {
    return date('d-m-Y', strtotime($date));
}

// Format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Get user by email
function getUserByEmail($email, $conn) {
    $email = sanitize($email);
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Get provider by email
function getProviderByEmail($email, $conn) {
    $email = sanitize($email);
    $stmt = $conn->prepare("SELECT * FROM service_providers WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Get admin by email
function getAdminByEmail($email, $conn) {
    $email = sanitize($email);
    $stmt = $conn->prepare("SELECT * FROM admin WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Get user by ID
function getUserById($user_id, $conn) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Get provider by ID
function getProviderById($provider_id, $conn) {
    $stmt = $conn->prepare("SELECT * FROM service_providers WHERE provider_id = ?");
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Get all services
function getAllServices($conn) {
    $result = $conn->query("SELECT * FROM services WHERE is_active = TRUE");
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Get service name by ID
function getServiceName($service_id, $conn) {
    $stmt = $conn->prepare("SELECT service_name FROM services WHERE service_id = ?");
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ? $result['service_name'] : 'N/A';
}

// Pagination
function getPaginatedResults($query, $conn, $page = 1, $limit = 10) {
    $offset = ($page - 1) * $limit;
    $result = $conn->query($query . " LIMIT " . $limit . " OFFSET " . $offset);
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Get total count
function getTotalCount($query, $conn) {
    $countQuery = "SELECT COUNT(*) as total FROM (" . $query . ") as temp";
    $result = $conn->query($countQuery);
    $row = $result->fetch_assoc();
    return $row['total'];
}

// Log activity
function logActivity($user_id, $action, $conn) {
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, created_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("is", $user_id, $action);
    $stmt->execute();
}
?>
