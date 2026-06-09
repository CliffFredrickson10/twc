<?php
require_once '../config/database.php';
$pageTitle = 'Contact Us';

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (empty($name) || empty($email) || empty($message)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);
        
        if ($stmt->execute()) {
            $success = true;
        } else {
            $error = 'An error occurred. Please try again later.';
        }
        
        $stmt->close();
        $conn->close();
    }
}

include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1>Contact Us</h1>
        <p class="subtitle">We'd Love to Hear From You</p>
    </div>
</section>

<section class="contact-content">
    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success">
                <h3>Thank you for contacting us!</h3>
                <p>We've received your message and will get back to you as soon as possible.</p>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="contact-grid">
            <div class="contact-info">
                <h2>Get in Touch</h2>
                <p>Whether you have questions about our collection, need help booking an appointment, or just want to say hello, we're here to help.</p>
                
                <div class="contact-details">
                    <div class="contact-item">
                        <h3>Pretoria Studio</h3>
                        <p>123 Wedding Avenue<br>Pretoria, 0001</p>
                        <p><strong>Phone:</strong> +27 12 345 6789</p>
                        <p><strong>Email:</strong> pretoria@theweddingcollective.co.za</p>
                    </div>
                    
                    <div class="contact-item">
                        <h3>Cape Town Studio</h3>
                        <p>456 Bride Street<br>Cape Town, 8001</p>
                        <p><strong>Phone:</strong> +27 21 987 6543</p>
                        <p><strong>Email:</strong> capetown@theweddingcollective.co.za</p>
                    </div>
                    
                    <div class="contact-item">
                        <h3>General Inquiries</h3>
                        <p><strong>Email:</strong> info@theweddingcollective.co.za</p>
                    </div>
                    
                    <div class="contact-item">
                        <h3>Business Hours</h3>
                        <p>Tuesday - Saturday: 9:00 AM - 5:00 PM<br>
                        Sunday: By Appointment Only<br>
                        Monday: Closed</p>
                    </div>
                </div>
            </div>

            <div class="contact-form-wrapper">
                <h2>Send Us a Message</h2>
                <form method="POST" action="" class="contact-form">
                    <div class="form-group">
                        <label for="name">Your Name *</label>
                        <input type="text" id="name" name="name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject" value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" rows="6" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Send Message</button>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="cta-section">
    <div class="container">
        <h2>Ready to Book Your Appointment?</h2>
        <p>Schedule your personalized styling session today</p>
        <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary btn-large">Book Now</a>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
