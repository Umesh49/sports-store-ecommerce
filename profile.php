<?php

require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$errors = [];
$success = false;
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update-profile') {
        $first_name = sanitize($_POST['first_name'] ?? '');
        $last_name = sanitize($_POST['last_name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $dob = sanitize($_POST['dob'] ?? '');

        if (empty($first_name)) {
            $errors['first_name'] = 'First name is required';
        }
        if (empty($last_name)) {
            $errors['last_name'] = 'Last name is required';
        }

        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, date_of_birth = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $first_name, $last_name, $phone, $dob, $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['first_name'] = $first_name;
                $_SESSION['last_name'] = $last_name;
                $success = true;
                $user['first_name'] = $first_name;
                $user['last_name'] = $last_name;
                $user['phone'] = $phone;
                $user['date_of_birth'] = $dob;
            } else {
                $errors['database'] = 'Error updating profile';
            }
            $stmt->close();
        }
    } elseif ($_POST['action'] === 'update-password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password)) {
            $errors['current_password'] = 'Current password is required';
        } elseif (!password_verify($current_password, $user['password'])) {
            $errors['current_password'] = 'Incorrect current password';
        }

        if (empty($new_password)) {
            $errors['new_password'] = 'New password is required';
        } elseif (!validatePassword($new_password)) {
            $errors['new_password'] = 'Password must be at least 8 characters';
        }

        if ($new_password !== $confirm_password) {
            $errors['confirm_password'] = 'Passwords do not match';
        }

        if (empty($errors)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($stmt->execute()) {
                $success = true;
            } else {
                $errors['database'] = 'Error updating password';
            }
            $stmt->close();
        }
    }
}

$page_title = "Sports Store | Profile";
include 'includes/header.php';
?>

    <main class="ss-section">
        <div class="ss-container stack-lg">
            <div class="page-header">
                <h1 class="page-title">My Profile</h1>
                <p class="ss-text-muted">Manage your account information and preferences</p>
            </div>

            <?php if ($success): ?>
                <div class="ss-info-box profile-success-box">
                    <div class="ss-info-box-title profile-success-box-title">Changes saved successfully</div>
                </div>
            <?php endif; ?>

            <div class="ss-grid ss-grid-2">
                <section class="ss-card">
                    <div class="info-body">
                        <h2 class="form-title">Personal Information</h2>
                        <form method="post" action="profile.php" class="ss-form" novalidate>
                            <div class="form-row-split">
                                <div class="form-field">
                                    <label class="ss-label" for="firstName">First name</label>
                                    <input id="firstName" class="ss-input" type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required />
                                    <?php if (!empty($errors['first_name'])): ?>
                                        <p class="form-field-error"><?php echo $errors['first_name']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="form-field">
                                    <label class="ss-label" for="lastName">Last name</label>
                                    <input id="lastName" class="ss-input" type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required />
                                    <?php if (!empty($errors['last_name'])): ?>
                                        <p class="form-field-error"><?php echo $errors['last_name']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="form-field">
                                <label class="ss-label" for="pemail">Email address</label>
                                <input id="pemail" class="ss-input" type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly />
                            </div>

                            <div class="form-field">
                                <label class="ss-label" for="phone">Phone number</label>
                                <input id="phone" class="ss-input" type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" />
                            </div>

                            <div class="form-field">
                                <label class="ss-label" for="dob">Date of birth</label>
                                <input id="dob" class="ss-input" type="date" name="dob" value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>" />
                            </div>

                            <button class="ss-button ss-button-primary" type="submit" name="action" value="update-profile">Save Changes</button>
                        </form>
                    </div>
                </section>

                <div class="stack">
                    <section class="ss-card">
                        <div class="info-body">
                            <h2 class="form-title">Change Password</h2>
                            <form method="post" action="profile.php" class="ss-form" novalidate>
                                <div class="form-field">
                                    <label class="ss-label" for="currentPassword">Current password</label>
                                    <input id="currentPassword" class="ss-input" type="password" name="current_password" required />
                                    <?php if (!empty($errors['current_password'])): ?>
                                        <p class="form-field-error"><?php echo $errors['current_password']; ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="form-field">
                                    <label class="ss-label" for="newPassword">New password</label>
                                    <input id="newPassword" class="ss-input" type="password" name="new_password" minlength="8" required />
                                    <?php if (!empty($errors['new_password'])): ?>
                                        <p class="form-field-error"><?php echo $errors['new_password']; ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="form-field">
                                    <label class="ss-label" for="confirmPassword">Confirm new password</label>
                                    <input id="confirmPassword" class="ss-input" type="password" name="confirm_password" minlength="8" required />
                                    <?php if (!empty($errors['confirm_password'])): ?>
                                        <p class="form-field-error"><?php echo $errors['confirm_password']; ?></p>
                                    <?php endif; ?>
                                </div>

                                <button class="ss-button ss-button-primary" type="submit" name="action" value="update-password">Update Password</button>
                            </form>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>