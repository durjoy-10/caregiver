<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'caregiver_db');

// Create connection (wrap in try/catch to provide helpful guidance when DB is down)
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
    // If mysqli is configured to throw exceptions this will catch them; also check connect_error
    if ($conn->connect_error) {
        throw new Exception($conn->connect_error);
    }
} catch (Throwable $e) {
    // Log the low-level error for debugging
    error_log('Database connection error: ' . $e->getMessage());

    // Friendly message for developer / local environment
    http_response_code(500);
    echo '<h2>Database connection error</h2>';
    echo '<p>The application could not connect to the database. Please check the following:</p>';
    echo '<ul>';
    echo '<li>Make sure your database server (MySQL) is running (start MySQL in XAMPP control panel).</li>';
    echo '<li>Verify DB credentials in <strong>includes/config.php</strong> (DB_HOST, DB_USER, DB_PASSWORD, DB_NAME).</li>';
    echo '<li>If MySQL listens on a non-standard port, update DB_HOST to include it (e.g. localhost:3307).</li>';
    echo '<li>Check the PHP error log for details (server error logs).</li>';
    echo '</ul>';
    echo '<p style="color:#a00;"><strong>Error details:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    exit;
}

// Set charset to UTF-8
$conn->set_charset("utf8");

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL
define('BASE_URL', 'http://localhost/caregiver/');

// SMTP / Mail settings - adjust these to your sending account
// NOTE: For Gmail use, set SMTP_USER to your Gmail address and SMTP_PASS to the app password.
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'mahianika721@gmail.com');
define('SMTP_PASS', 'dqek xzlv hval gykm');
define('MAIL_FROM', 'mahianika721@gmail.com');
define('MAIL_FROM_NAME', 'CareGiver');

// Google Maps API Key (set your key here)
define('GOOGLE_MAPS_API_KEY', '');

// Load language system
// Load utility functions (ensure available for header and other includes)
require_once __DIR__ . '/functions.php';

// Load language system
require_once __DIR__ . '/lang.php';
?>
