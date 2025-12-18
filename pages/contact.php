<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $subject = sanitize($_POST['subject']);
    $message = sanitize($_POST['message']);

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $errors[] = "All fields are required";
    }

    if (!isValidEmail($email)) {
        $errors[] = "Invalid email format";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);
        
        if ($stmt->execute()) {
            $success = "Thank you for contacting us! We will get back to you soon.";
            $_POST = [];
        } else {
            $errors[] = "Error sending message. Please try again.";
        }
    }
}

$page_title = 'Contact Us';
?>
<?php include '../includes/header.php'; ?>

<main>
    <section class="hero">
        <div class="container">
            <h1 data-i18n="forms.contact.title">Contact Us</h1>
            <p data-i18n="forms.contact.intro">We'd love to hear from you. Get in touch with us today!</p>
        </div>
    </section>

    <section class="container" style="margin-bottom: 100px;">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px;">
            <div>
                <h2 data-i18n="forms.contact.title">Get In Touch</h2>
                <form method="POST" action="">
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $error): ?>
                                <p><?php echo $error; ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="name" data-i18n="forms.contact.name">Full Name</label>
                        <input type="text" id="name" name="name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" data-i18n="forms.contact.name_placeholder">
                    </div>

                    <div class="form-group">
                        <label for="email" data-i18n="forms.contact.email">Email Address</label>
                        <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" data-i18n="forms.contact.email_placeholder">
                    </div>

                    <div class="form-group">
                        <label for="phone" data-i18n="forms.contact.phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" data-i18n="forms.contact.phone">
                    </div>

                    <div class="form-group">
                        <label for="subject" data-i18n="forms.contact.subject">Subject</label>
                        <input type="text" id="subject" name="subject" required value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>" data-i18n="forms.contact.subject_placeholder">
                    </div>

                    <div class="form-group">
                        <label for="message" data-i18n="forms.contact.message">Message</label>
                        <textarea id="message" name="message" required data-i18n="forms.contact.message_placeholder"><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" data-i18n="forms.contact.submit">Send Message</button>
                </form>
            </div>

            <div>
                <h2>Contact Information</h2>
                <div style="background-color: var(--light-color); padding: 30px; border-radius: 10px; margin-bottom: 30px;">
                    <h4><i class="fas fa-map-marker-alt"></i> Address</h4>
                    <p>123 Care Street<br>City, State 12345<br>Country</p>
                </div>

                <div style="background-color: var(--light-color); padding: 30px; border-radius: 10px; margin-bottom: 30px;">
                    <h4><i class="fas fa-phone"></i> Phone</h4>
                    <p>+1 (555) 123-4567</p>
                </div>

                <div style="background-color: var(--light-color); padding: 30px; border-radius: 10px; margin-bottom: 30px;">
                    <h4><i class="fas fa-envelope"></i> Email</h4>
                    <p>info@caregiver.com</p>
                </div>

                <div style="background-color: var(--light-color); padding: 30px; border-radius: 10px;">
                    <h4><i class="fas fa-clock"></i> Business Hours</h4>
                    <p>Monday - Friday: 9:00 AM - 6:00 PM<br>Saturday: 10:00 AM - 4:00 PM<br>Sunday: Closed</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?>
