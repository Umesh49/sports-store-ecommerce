<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    redirect('cart.php');
}

$errors = [];
$success = false;

$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$tax_rate = 0.20;
$tax = $subtotal * $tax_rate;
$shipping_method = sanitize($_POST['shipping'] ?? 'standard');
$shipping_costs = [
    'standard' => 4.99,
    'express' => 9.99,
    'next-day' => 14.99
];
$shipping = $subtotal >= 50 ? 0 : ($shipping_costs[$shipping_method] ?? 4.99);
$total = $subtotal + $tax + $shipping;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');

    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!validateEmail($email)) {
        $errors['email'] = 'Invalid email address';
    }

    if (empty($phone)) {
        $errors['phone'] = 'Phone number is required';
    }

    if (empty($address)) {
        $errors['address'] = 'Delivery address is required';
    }

    if (empty($errors)) {
        $order_number = 'SS-' . date('YmdHis') . rand(1000, 9999);
        $user_id = intval($_SESSION['user_id']);
        $total = floatval($total);

        $stmt = $conn->prepare("
            INSERT INTO orders 
            (order_number, user_id, total_amount, status, shipping_method, phone, address)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        if (!$stmt) {
            die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
        }

        $status = 'Processing';
        $stmt->bind_param(
            "sidssss",
            $order_number,
            $user_id,
            $total,
            $status,
            $shipping_method,
            $phone,
            $address
        );

        if ($stmt->execute()) {
            $order_id = $stmt->insert_id;
            $stmt->close();

            $items_stmt = $conn->prepare("
                INSERT INTO order_items
                (order_id, product_id, quantity, price, selected_size, selected_color)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            if (!$items_stmt) {
                die("Prepare failed for items: (" . $conn->errno . ") " . $conn->error);
            }

            foreach ($_SESSION['cart'] as $item) {
                $size = $item['size'] ?? null;
                $color = $item['color'] ?? null;
                $items_stmt->bind_param(
                    "iiidss",
                    $order_id,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price'],
                    $size,
                    $color
                );
                $items_stmt->execute();
            }
            $items_stmt->close();

            $_SESSION['cart'] = [];
            $success = true;

            header("Refresh: 2; url=orders.php");
            exit;
        } else {
            $errors['order'] = "Error creating order: " . $stmt->error;
            $stmt->close();
        }
    }
}

$page_title = "Sports Store | Checkout";
include 'includes/header.php';
?>

<main class="ss-container ss-section">
    <div class="stack-lg">
        <div class="page-header">
            <div class="header-content">
                <h1 class="page-title">Checkout</h1>
                <p class="ss-text-muted">Complete your order securely. All payment information is encrypted.</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="ss-info-box checkout-success-box">
                <div class="ss-info-box-title checkout-success-box-title">Order Created Successfully</div>
                <p>Your order has been placed. Redirecting to orders page...</p>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors['order'])): ?>
            <div class="checkout-error-box">
                <?php echo htmlspecialchars($errors['order']); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="checkout.php" class="ss-grid ss-grid-2 stack-lg" novalidate>
            <div class="stack-lg">
                <section class="ss-card">
                    <div class="info-body">
                        <h2 class="form-title">Contact Information</h2>
                        <div class="ss-form">
                            <div class="form-field">
                                <label class="ss-label" for="email">Email address *</label>
                                <input id="email" class="ss-input" type="email" name="email" value="<?php echo htmlspecialchars($_SESSION['email']); ?>" required readonly>
                            </div>
                            <div class="form-field">
                                <label class="ss-label" for="phone">Phone number *</label>
                                <input id="phone" class="ss-input" type="tel" name="phone" placeholder="+44 20 1234 5678" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                                <?php if (!empty($errors['phone'])): ?>
                                    <p class="form-field-error"><?php echo htmlspecialchars($errors['phone']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="ss-card">
                    <div class="info-body">
                        <h2 class="form-title">Shipping Method</h2>
                        <div class="stack-sm">
                            <?php
                            $shipping_options = [
                                'standard' => ['label' => 'Standard Shipping', 'time' => '5-7 business days', 'cost' => 4.99],
                                'express' => ['label' => 'Express Shipping', 'time' => '2-3 business days', 'cost' => 9.99],
                                'next-day' => ['label' => 'Next Day Delivery', 'time' => 'Order by 3 PM', 'cost' => 14.99],
                            ];
                            foreach ($shipping_options as $key => $option):
                                $disabled = ($key === 'standard' && $subtotal >= 50) ? 'disabled' : '';
                                $checked = ($key === ($_POST['shipping'] ?? 'standard')) ? 'checked' : '';
                                $display_cost = ($key === 'standard' && $subtotal >= 50) ? 'FREE' : '£' . number_format($option['cost'], 2);
                            ?>
                                <label class="ss-card shipping-option">
                                    <div class="shipping-option-content">
                                        <div class="shipping-option-info">
                                            <input type="radio" name="shipping" value="<?php echo $key; ?>" <?php echo $checked . ' ' . $disabled; ?>>
                                            <strong><?php echo $option['label']; ?></strong>
                                            <p class="ss-text-muted shipping-option-time"><?php echo $option['time']; ?></p>
                                        </div>
                                        <strong><?php echo $display_cost; ?></strong>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>

                <section class="ss-card">
                    <div class="ss-card-body">
                        <div class="form-field">
                            <label class="ss-label" for="address">Delivery Address *</label>
                            <textarea id="address" class="ss-textarea" name="address" placeholder="123 Main Street, London, SW1A 1AA, UK" required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                            <?php if (!empty($errors['address'])): ?>
                                <p class="form-field-error"><?php echo htmlspecialchars($errors['address']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="contact-sidebar">
                <div class="stack-lg">
                    <div class="ss-card" aria-label="Order summary">
                        <div class="sidebar-card">
                            <h2 class="sidebar-title">Order Summary</h2>
                            <div class="stack">
                                <div class="stack-sm">
                                    <?php foreach ($_SESSION['cart'] as $item): ?>
                                        <div class="spread">
                                            <span><?php echo htmlspecialchars($item['name']); ?> × <?php echo $item['quantity']; ?></span>
                                            <strong>£<?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <hr class="divider">

                                <div class="stack-sm">
                                    <div class="spread">
                                        <span>Subtotal (<?php echo count($_SESSION['cart']); ?> items)</span>
                                        <span>£<?php echo number_format($subtotal, 2); ?></span>
                                    </div>
                                    <div class="spread">
                                        <span>Shipping</span>
                                        <span><?php echo $shipping === 0 ? 'FREE' : '£' . number_format($shipping, 2); ?></span>
                                    </div>
                                    <div class="spread">
                                        <span>Tax (VAT 20%)</span>
                                        <span>£<?php echo number_format($tax, 2); ?></span>
                                    </div>
                                </div>

                                <hr class="divider">

                                <div class="spread">
                                    <strong class="ss-text-lg">Total</strong>
                                    <strong class="product-price">£<?php echo number_format($total, 2); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <section class="ss-card">
                        <div class="info-body">
                            <h2 class="form-title">Payment Information</h2>
                            <div class="ss-form">
                                <div class="form-field">
                                    <label class="ss-label" for="card">Card number *</label>
                                    <input id="card" class="ss-input" type="text" name="card" placeholder="1234 5678 9012 3456" maxlength="19" required value="<?php echo htmlspecialchars($_POST['card'] ?? ''); ?>">
                                    <?php if (!empty($errors['card'])): ?>
                                        <p class="form-field-error"><?php echo htmlspecialchars($errors['card']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="form-row-split">
                                    <div class="form-field">
                                        <label class="ss-label" for="exp">Expiry date *</label>
                                        <input id="exp" class="ss-input" type="text" name="exp" placeholder="MM / YY" maxlength="7" required value="<?php echo htmlspecialchars($_POST['exp'] ?? ''); ?>">
                                        <?php if (!empty($errors['exp'])): ?>
                                            <p class="form-field-error"><?php echo htmlspecialchars($errors['exp']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-field">
                                        <label class="ss-label" for="cvv">CVV *</label>
                                        <input id="cvv" class="ss-input" type="text" name="cvv" placeholder="123" maxlength="4" required value="<?php echo htmlspecialchars($_POST['cvv'] ?? ''); ?>">
                                        <?php if (!empty($errors['cvv'])): ?>
                                            <p class="form-field-error"><?php echo htmlspecialchars($errors['cvv']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="spread">
                        <a class="ss-button ss-button-ghost" href="cart.php">Back to Cart</a>
                        <button class="ss-button ss-button-primary" type="submit">Place Order</button>
                    </div>
                </div>
            </aside>
        </form>
    </div>
</main>

<?php include 'includes/footer.php'; ?>