<?php

require_once 'config.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    
    if (empty($name)) {
        $errors['name'] = 'Name is required';
    } elseif (strlen($name) < 2) {
        $errors['name'] = 'Name must be at least 2 characters';
    }

    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!validateEmail($email)) {
        $errors['email'] = 'Invalid email address';
    }

    if (empty($subject)) {
        $errors['subject'] = 'Subject is required';
    }

    if (empty($message)) {
        $errors['message'] = 'Message is required';
    } elseif (strlen($message) < 10) {
        $errors['message'] = 'Message must be at least 10 characters';
    }

    
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);

        if ($stmt->execute()) {
            $success = true;
        } else {
            $errors['database'] = 'Error sending message. Please try again.';
        }
        $stmt->close();
    }
}

$page_title = "Sports Store | Contact";
include 'includes/header.php';
?>
    <main class="ss-section">
        <div class="ss-container contact-container">
            <div class="contact-hero">
                <h1 class="contact-title">Get In Touch</h1>
                <p class="contact-subtitle">Have a question or need help? Our team is here to assist you. Send us a message and we'll respond as soon as possible.</p>
            </div>

            <div class="contact-grid">
                <section class="ss-card contact-form-card">
                    <div class="ss-card-body form-body">
                        <h2 class="form-title">Send Us a Message</h2>

                        <?php if ($success): ?>
                            <div class="ss-info-box contact-success-box">
                                <div class="ss-info-box-title contact-success-box-title">Message sent successfully</div>
                                <p>Thank you for contacting us. We'll respond shortly!</p>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($errors['database'])): ?>
                            <div class="contact-error-box">
                                <?php echo $errors['database']; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="contact.php" class="ss-form" novalidate>
                            <div class="form-row-split">
                                <div class="form-field">
                                    <label class="ss-label" for="cname">Full Name *</label>
                                    <input id="cname" class="ss-input" type="text" name="name" placeholder="John Smith" required value="<?php echo $_POST['name'] ?? ''; ?>" />
                                    <?php if (!empty($errors['name'])): ?>
                                        <p class="form-field-error"><?php echo $errors['name']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="form-field">
                                    <label class="ss-label" for="cemail">Email Address *</label>
                                    <input id="cemail" class="ss-input" type="email" name="email" placeholder="you@example.com" required value="<?php echo $_POST['email'] ?? ''; ?>" />
                                    <?php if (!empty($errors['email'])): ?>
                                        <p class="form-field-error"><?php echo $errors['email']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="form-row-split">
                                <div class="form-field">
                                    <label class="ss-label" for="cphone">Phone Number</label>
                                    <input id="cphone" class="ss-input" type="tel" name="phone" placeholder="+44 20 1234 5678" value="<?php echo $_POST['phone'] ?? ''; ?>" />
                                </div>
                                <div class="form-field">
                                    <label class="ss-label" for="csubject">Subject *</label>
                                    <select id="csubject" name="subject" class="ss-select" required>
                                        <option value="">Select a topic</option>
                                        <option value="General Inquiry" <?php echo ($_POST['subject'] ?? '') === 'General Inquiry' ? 'selected' : ''; ?>>General Inquiry</option>
                                        <option value="Order Status" <?php echo ($_POST['subject'] ?? '') === 'Order Status' ? 'selected' : ''; ?>>Order Status</option>
                                        <option value="Product Question" <?php echo ($_POST['subject'] ?? '') === 'Product Question' ? 'selected' : ''; ?>>Product Question</option>
                                        <option value="Returns & Refunds" <?php echo ($_POST['subject'] ?? '') === 'Returns & Refunds' ? 'selected' : ''; ?>>Returns & Refunds</option>
                                        <option value="Technical Support" <?php echo ($_POST['subject'] ?? '') === 'Technical Support' ? 'selected' : ''; ?>>Technical Support</option>
                                    </select>
                                    <?php if (!empty($errors['subject'])): ?>
                                        <p class="form-field-error"><?php echo $errors['subject']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="form-field">
                                <label class="ss-label" for="cmsg">Message *</label>
                                <textarea id="cmsg" class="ss-textarea" name="message" placeholder="Tell us how we can help you..." required><?php echo $_POST['message'] ?? ''; ?></textarea>
                                <?php if (!empty($errors['message'])): ?>
                                    <p class="form-field-error"><?php echo $errors['message']; ?></p>
                                <?php endif; ?>
                            </div>
                            <button class="ss-button ss-button-primary submit-btn" type="submit">Send Message</button>
                        </form>
                    </div>
                </section>

                <aside class="contact-sidebar">
                    <div class="ss-card sidebar-card">
                        <h3 class="sidebar-title">Customer Support</h3>
                        <div class="contact-list">
                            <div class="contact-item">
                                <span class="contact-icon">🕐</span>
                                <div class="contact-details">
                                    <strong>Business Hours</strong>
                                    <p class="ss-text-muted">Monday – Friday: 9:00 AM – 5:00 PM<br>
                                        Saturday: 10:00 AM – 4:00 PM<br>
                                        Sunday: Closed</p>
                                </div>
                            </div>
                            <div class="contact-item">
                                <span class="contact-icon">📧</span>
                                <div class="contact-details">
                                    <strong>Email</strong>
                                    <p>help@sports-store.example<br>
                                        <span class="ss-text-muted">Response within 24 hours</span>
                                    </p>
                                </div>
                            </div>
                            <div class="contact-item">
                                <span class="contact-icon">📞</span>
                                <div class="contact-details">
                                    <strong>Phone</strong>
                                    <p>+44 20 1234 5678<br>
                                        <span class="ss-text-muted">Mon-Fri, 9 AM - 5 PM</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ss-card sidebar-card">
                        <h3 class="sidebar-title">Visit Our Store</h3>
                        <div class="contact-list">
                            <div class="contact-item">
                                <span class="contact-icon">📍</span>
                                <div class="contact-details">
                                    <strong>Address</strong>
                                    <p>123 Stadium Way<br>
                                        London, SW19 5AE<br>
                                        United Kingdom</p>
                                </div>
                            </div>
                            <div class="contact-item">
                                <span class="contact-icon">🚗</span>
                                <div class="contact-details">
                                    <strong>Parking</strong>
                                    <p class="ss-text-muted">Free parking available for customers</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>

            <div class="info-banner">
                <div class="info-banner-title">Need Immediate Assistance?</div>
                <p class="info-banner-text">For urgent matters or order issues, please call our customer support line at +44 20 1234 5678 during business hours.</p>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>