<?php
require_once 'includes/bootstrap.php';
require_once 'includes/mailer.php';
require_once 'includes/email_templates.php';
$page_css = 'home';

include 'includes/header.php';

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if (!empty($name) && !empty($email) && !empty($subject) && !empty($message)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $subject, $message]);
            $success = true;

            // Notify admin with beautiful HTML email
            $admin_email = 'abbarkon@gmail.com';
            $admin_url   = APP_BASE_URL . '/admin/messages.php';
            $html = email_contact_notification($name, $email, $subject, $message, $admin_url);
            send_email($admin_email, "New Message: {$subject}", $html, $err, true);
        }
        catch (PDOException $e) {
            error_log('Contact form DB error: ' . $e->getMessage());
            $error = app_debug()
                ? ("DB error: " . $e->getMessage())
                : "Error submitting message. Please try again later.";
        }
    }
    else {
        $error = "Please fill in all required fields.";
    }
}
?>

<main class="section-padding" style="background: var(--bg-light); min-height: 60vh;">
    <div class="page-header">
        <div class="container">
            <h1>Customer Support</h1>
            <div class="breadcrumb">
                <a href="index.php">Home</a> / <span>Contact Us</span>
            </div>
        </div>
    </div>

    <div class="container" style="max-width: 800px; margin: 3rem auto;">
        <?php if ($success): ?>
            <div style="background: #fff; padding: 4rem 2rem; border-radius: 1rem; text-align: center; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                <div style="font-size: 4rem; color: var(--success); margin-bottom: 1rem;"><i class='bx bx-check-shield'></i></div>
                <h2 style="margin-bottom: 1rem;">Message Sent Successfully!</h2>
                <p style="color: var(--text-light); margin-bottom: 2rem;">Thank you for reaching out to Betty Support. We have received your inquiry and will respond to the email address provided within 24-48 hours.</p>
                <a href="index.php" class="btn btn-primary">Return to Store</a>
            </div>
        <?php
else: ?>
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem;">
                <!-- Contact Info Panel -->
                <div style="background: var(--primary-color); color: #fff; padding: 2rem; border-radius: 1rem;">
                    <h3 style="margin-bottom: 1.5rem; font-size: 1.5rem;">Get In Touch</h3>
                    <p style="margin-bottom: 2rem; opacity: 0.9;">Have a question about an order or need general assistance? We're here to help.</p>
                    
                    <div style="margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-start;">
                        <i class='bx bx-map' style="font-size: 1.5rem;"></i>
                        <div>
                            <strong style="display: block; margin-bottom: 0.2rem;">Headquarters</strong>
                            <span style="opacity: 0.8; font-size: 0.9rem;">Addis Ababa, Ethiopia</span>
                        </div>
                    </div>
                    <div style="margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-start;">
                        <i class='bx bx-map' style="font-size: 1.5rem;"></i>
                        <div>
                            <strong style="display: block; margin-bottom: 0.2rem;">Branch Office</strong>
                            <span style="opacity: 0.8; font-size: 0.9rem;">Hawassa, Ethiopia</span>
                        </div>
                    </div>
                    <div style="margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-start;">
                        <i class='bx bx-envelope' style="font-size: 1.5rem;"></i>
                        <div>
                            <strong style="display: block; margin-bottom: 0.2rem;">Email Support</strong>
                            <span style="opacity: 0.8; font-size: 0.9rem;">support@Bettystore.com</span>
                        </div>
                    </div>
                    <div style="display: flex; gap: 1rem; align-items: flex-start;">
                        <i class='bx bx-phone' style="font-size: 1.5rem;"></i>
                        <div>
                            <strong style="display: block; margin-bottom: 0.2rem;">Phone</strong>
                            <span style="opacity: 0.8; font-size: 0.9rem;">+251 911 723 366<br>Mon-Sat, 8am - 8pm</span>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div style="background: #fff; padding: 2rem; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                    <h3 style="margin-bottom: 1.5rem;">Send us a Message</h3>
                    <?php if ($error): ?>
                        <div style="color: #ef4444; margin-bottom: 1rem; font-size: 0.9rem;"><?php echo htmlspecialchars($error); ?></div>
                    <?php
    endif; ?>
                    <form action="contact.php" method="POST">
                        <?php echo csrf_field(); ?>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Full Name</label>
                                <input type="text" name="name" required style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 0.5rem; font-family: inherit;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Email Address</label>
                                <input type="email" name="email" required style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 0.5rem; font-family: inherit;">
                            </div>
                        </div>
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Subject (Include Order ID if applicable)</label>
                            <input type="text" name="subject" required style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 0.5rem; font-family: inherit;">
                        </div>
                        <div style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Message</label>
                            <textarea name="message" rows="5" required style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 0.5rem; font-family: inherit; resize: vertical;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" style="padding: 1rem 2rem;">Send Message <i class='bx bx-send'></i></button>
                    </form>
                </div>
            </div>
        <?php
endif; ?>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
