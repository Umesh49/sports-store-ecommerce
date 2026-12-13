<?php

require_once 'config.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!validateEmail($email)) {
        $errors['email'] = 'Please enter a valid email address';
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required';
    }

    
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id, password, first_name, last_name FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $password_verified = false;
            
            if (password_verify($password, $user['password'])) {
                $password_verified = true;
            } 
            
            elseif ($password === $user['password']) {
                $password_verified = true;
                
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $hashed_password, $user['id']);
                $update_stmt->execute();
                $update_stmt->close();
            }
            
            if ($password_verified) {
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $email;
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                
                $_SESSION['is_admin'] = ($email === 'admin@sportsstore.co.uk');
                redirect('index.php');
            } else {
                $errors['password'] = 'Incorrect password';
            }
        } else {
            $errors['email'] = 'Email not found';
        }
        $stmt->close();
    }
}

$page_title = "Sports Store | Login";
include 'includes/header.php';
?>

    <main class="ss-container ss-section">
        <div class="login-container">
            <div class="ss-card">
                <div class="ss-card-body register-card-body">
                    <div class="login-header">
                        <h1 class="page-title">Welcome Back</h1>
                        <p class="ss-text-muted">Sign in to your account to continue</p>
                    </div>

                    <?php if (!empty($errors) && !empty($errors['email'])): ?>
                        <div class="auth-error-box">
                            <?php echo htmlspecialchars($errors['email']); ?>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="post" class="ss-form" novalidate>
                        <div class="ss-form-row">
                            <label class="ss-label" for="email">Email address</label>
                            <input id="email" class="ss-input" type="email" name="email" placeholder="you@example.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            <?php if (!empty($errors['email']) && strpos($errors['email'], 'valid') !== false): ?>
                                <p class="form-field-error"><?php echo htmlspecialchars($errors['email']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="ss-form-row">
                            <label class="ss-label" for="password">Password</label>
                            <input id="password" class="ss-input" type="password" name="password" placeholder="Enter your password" required minlength="8">
                            <?php if (!empty($errors['password'])): ?>
                                <p class="form-field-error"><?php echo htmlspecialchars($errors['password']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="login-options">
                            <label class="ss-checkbox-label-center">
                                <input type="checkbox" name="remember"> 
                                <span>Remember me</span>
                            </label>
                            <a href="#" class="forgot-link">Forgot password?</a>
                        </div>

                        <button class="ss-button ss-button-primary ss-button-full" type="submit">
                            Sign in
                        </button>
                    </form>

                    <hr class="ss-divider">

                    <p class="ss-text-muted auth-footer-text">
                        Don't have an account? <a href="register.php" class="auth-link">Create one now</a>
                    </p>
                </div>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>