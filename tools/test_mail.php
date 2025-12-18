<?php
// Test script to diagnose mail sending and PHPMailer SMTP errors.
require_once __DIR__ . '/../includes/config.php';
// Prefer Composer autoload if present
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
require_once __DIR__ . '/../includes/mail.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

// Set recipient (change if you want another address)
$to = SMTP_USER; // send to the SMTP user by default
$toName = 'CareGiver Test';

echo "Running mail test...\n";

// Try PHPMailer directly to get detailed SMTP debug
try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;

    // Enable verbose debug output to stdout
    $mail->SMTPDebug = SMTP::DEBUG_SERVER; // change to SMTP::DEBUG_OFF to silence
    $mail->Debugoutput = function($str, $level) { echo "SMTP DEBUG [$level]: $str\n"; };

    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->addAddress($to, $toName);

    $mail->isHTML(true);
    $mail->Subject = 'CareGiver SMTP test';
    $mail->Body = 'This is a test message from CareGiver SMTP test script.';

    if ($mail->send()) {
        echo "Message sent successfully to $to\n";
    } else {
        echo "Message not sent. Mailer returned false.\n";
    }
} catch (Exception $e) {
    echo "PHPMailer exception: " . $e->getMessage() . "\n";
}

// Also test the wrapper function (fallback)
echo "\nTesting sendMail() wrapper...\n";
$ok = sendMail($to, $toName, 'CareGiver wrapper test', 'HTML body from sendMail() wrapper');
echo 'sendMail() returned: ' . ($ok ? 'true' : 'false') . "\n";

?>
