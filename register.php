<?php

require_once 'config.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($first_name)) {
        $errors['first_name'] = 'First name is required';
    } elseif (strlen($first_name) < 2) {
        $errors['first_name'] = 'First name must be at least 2 characters';
    }

    if (empty($last_name)) {
        $errors['last_name'] = 'Last name is required';
    } elseif (strlen($last_name) < 2) {
        $errors['last_name'] = 'Last name must be at least 2 characters';
    }

    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!validateEmail($email)) {
        $errors['email'] = 'Please enter a valid email address';
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors['password'] = 'Password must contain at least one uppercase letter';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors['password'] = 'Password must contain at least one lowercase letter';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Password must contain at least one number';
    }
    
    if (!empty($password) && $password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $errors['email'] = 'Email already registered';
        }
        $stmt->close();
    }

    if (empty($errors)) {
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (email, password, first_name, last_name) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $email, $hashed_password, $first_name, $last_name);
        
        if ($stmt->execute()) {
            $success = true;
            
            $_POST = [];
            
            header("Refresh: 2; url=login.php");
        } else {
            $errors['database'] = 'Error creating account. Please try again.';
        }
        $stmt->close();
    }
}

$page_title = "Sports Store | Register";
include 'includes/header.php';
?>

    <main class="ss-container ss-section">
        <div class="auth-container">
            <div class="ss-card">
                <div class="ss-card-body register-card-body">
                    <div class="register-header">
                        <h1 class="page-title">Create Your Account</h1>
                        <p class="ss-text-muted">Join thousands of athletes shopping with us</p>
                    </div>

                    <?php if ($success): ?>
                        <div class="ss-info-box register-success-box">
                            <div class="ss-info-box-title">Success</div>
                            <p>Account created successfully! Redirecting to login...</p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors['database'])): ?>
                        <div class="auth-error-box">
                            <?php echo htmlspecialchars($errors['database']); ?>
                        </div>
                    <?php endif; ?>

                    <form action="register.php" method="post" class="ss-form" novalidate>
                        <div class="ss-form-row ss-form-row-2">
                            <div>
                                <label class="ss-label" for="first_name">First name *</label>
                                <input id="first_name" class="ss-input" type="text" name="first_name" placeholder="John" required value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                                <?php if (!empty($errors['first_name'])): ?>
                                    <p class="form-field-error"><?php echo htmlspecialchars($errors['first_name']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label class="ss-label" for="last_name">Last name *</label>
                                <input id="last_name" class="ss-input" type="text" name="last_name" placeholder="Smith" required value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                                <?php if (!empty($errors['last_name'])): ?>
                                    <p class="form-field-error"><?php echo htmlspecialchars($errors['last_name']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="ss-form-row">
                            <label class="ss-label" for="reg_email">Email address *</label>
                            <input id="reg_email" class="ss-input" type="email" name="email" placeholder="you@example.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            <?php if (!empty($errors['email'])): ?>
                                <p class="form-field-error"><?php echo htmlspecialchars($errors['email']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="ss-form-row">
                            <label class="ss-label" for="reg_password">Password *</label>
                            <input id="reg_password" class="ss-input" type="password" name="password" placeholder="At least 8 characters" required minlength="8">
                            <p class="password-hint">Must contain: 8+ characters, uppercase, lowercase, and number</p>
                            <?php if (!empty($errors['password'])): ?>
                                <p class="form-field-error"><?php echo htmlspecialchars($errors['password']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="ss-form-row">
                            <label class="ss-label" for="confirm_password">Confirm password *</label>
                            <input id="confirm_password" class="ss-input" type="password" name="confirm_password" placeholder="Re-enter your password" required minlength="8">
                            <?php if (!empty($errors['confirm_password'])): ?>
                                <p class="form-field-error"><?php echo htmlspecialchars($errors['confirm_password']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="ss-form-row">
                            <label class="ss-checkbox-label">
                                <input type="checkbox" name="terms" required>
                                <span>I agree to the <a href="#" class="auth-link">Terms of Service</a> and <a href="#" class="auth-link">Privacy Policy</a></span>
                            </label>
                        </div>

                        <button class="ss-button ss-button-primary ss-button-full" type="submit">
                            Create Account
                        </button>
                    </form>

                    <hr class="ss-divider">

                    <p class="ss-text-muted auth-footer-text">
                        Already have an account? <a href="login.php" class="auth-link">Sign in</a>
                    </p>
                </div>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>