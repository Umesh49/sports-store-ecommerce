<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['user_id']);
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

$current_page = basename($_SERVER['PHP_SELF']);

$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cart_count = count($_SESSION['cart']);
}

if (!isset($page_title)) {
    $page_title = 'Sports Store';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="styles/theme.css" />
</head>
<body>
    <header class="ss-header" role="banner">
        <div class="ss-container ss-header-inner">
            <a class="ss-logo" href="index.php">
                <span class="ss-logo-mark" aria-hidden="true">SS</span>
                <span>Sports Store</span>
            </a>
            <nav class="ss-nav" aria-label="Primary">
                <a href="index.php" <?php echo $current_page === 'index.php' ? 'aria-current="page"' : ''; ?>>Home</a>
                <a href="products.php" <?php echo $current_page === 'products.php' ? 'aria-current="page"' : ''; ?>>Products</a>
                
                <?php if (!$is_logged_in): ?>
                    <a href="about.php" <?php echo $current_page === 'about.php' ? 'aria-current="page"' : ''; ?>>About</a>
                    <a href="contact.php" <?php echo $current_page === 'contact.php' ? 'aria-current="page"' : ''; ?>>Contact</a>
                <?php endif; ?>

                <?php if ($is_logged_in): ?>
                    <a href="orders.php" <?php echo $current_page === 'orders.php' ? 'aria-current="page"' : ''; ?>>Orders</a>
                    <?php if ($is_admin): ?>
                        <a href="admin.php" <?php echo $current_page === 'admin.php' ? 'aria-current="page"' : ''; ?>>Admin</a>
                    <?php endif; ?>
                    <a href="wishlist.php" <?php echo $current_page === 'wishlist.php' ? 'aria-current="page"' : ''; ?>>Wishlist</a>
                <?php endif; ?>
                <a href="cart.php" <?php echo $current_page === 'cart.php' ? 'aria-current="page"' : ''; ?>>Cart</a>
            </nav>
            <div class="ss-header-actions">
                <?php if ($is_logged_in): ?>
                    <a class="ss-button ss-button-ghost" href="profile.php">Profile</a>
                    <a class="ss-button ss-button-primary" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="ss-button ss-button-ghost" href="login.php">Login</a>
                    <a class="ss-button ss-button-primary" href="register.php">Sign up</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="ss-container session-message-container">
            <div class="ss-info-box session-success-box">
                <div class="ss-info-box-title session-success-box-title"><?php echo htmlspecialchars($_SESSION['message']); ?></div>
            </div>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="ss-container session-message-container">
            <div class="ss-info-box session-error-box">
                <div class="ss-info-box-title session-error-box-title">✗ <?php echo htmlspecialchars($_SESSION['error']); ?></div>
            </div>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>