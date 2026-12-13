<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$cart_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');

    if ($action === 'update') {
        $product_id = intval($_POST['product_id'] ?? 0);
        $quantity   = intval($_POST['quantity'] ?? 0);
        $size       = sanitize($_POST['size'] ?? '');
        $color      = sanitize($_POST['color'] ?? '');

        if ($product_id <= 0) {
            $cart_error = 'Invalid product.';
        } elseif ($quantity < 1) {
            $cart_error = 'Quantity must be at least 1.';
        } elseif ($quantity > 10) {
            $cart_error = 'Maximum 10 items allowed per product.';
        } else {
            $found = false;
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['product_id'] === $product_id &&
                    $item['size'] === $size &&
                    $item['color'] === $color) {

                    $item['quantity'] = $quantity;   
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $cart_error = 'Item not found in cart.';
            }
        }
    }

    elseif ($action === 'remove') {
        $product_id = intval($_POST['product_id'] ?? 0);
        $size       = sanitize($_POST['size'] ?? '');
        $color      = sanitize($_POST['color'] ?? '');

        if ($product_id > 0) {
            $_SESSION['cart'] = array_filter($_SESSION['cart'],
                fn($i) => !($i['product_id'] === $product_id && $i['size'] === $size && $i['color'] === $color)
            );
            $_SESSION['cart'] = array_values($_SESSION['cart']);
        }
    }

    elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
    }

    
    if ($cart_error) {
        $_SESSION['cart_error'] = $cart_error;
    }
    redirect('cart.php');
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_items_with_details = [];
foreach ($_SESSION['cart'] as $item) {
    $stmt = $conn->prepare("SELECT id, name, price, image_url, sku FROM products WHERE id = ?");
    $stmt->bind_param("i", $item['product_id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        $cart_items_with_details[] = array_merge($item, $product);
    } else {
        $cart_items_with_details[] = $item;
    }
    $stmt->close();
}

$subtotal = 0;
foreach ($cart_items_with_details as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$tax_rate = 0.20;
$tax      = $subtotal * $tax_rate;
$shipping = $subtotal >= 50 ? 0 : 4.99;
$total    = $subtotal + $tax + $shipping;

$cart_error = $_SESSION['cart_error'] ?? '';
unset($_SESSION['cart_error']);

$page_title = "Sports Store | Cart";
include 'includes/header.php';
?>

<main class="ss-container ss-section">
    <div class="stack-lg">
        <div class="page-header">
            <div class="header-content">
                <h1 class="page-title">Shopping Cart</h1>
                <p class="ss-text-muted"><?php echo count($cart_items_with_details); ?> items in your cart</p>
            </div>
        </div>

        <?php if ($cart_error): ?>
            <div class="ss-info-box alert-error">
                <div class="ss-info-box-title">Error: <?php echo htmlspecialchars($cart_error); ?></div>
            </div>
        <?php endif; ?>

        <?php if (empty($cart_items_with_details)): ?>
            <div class="empty-state">
                <div class="empty-icon">Shopping Cart</div>
                <h2 class="empty-title">Your cart is empty</h2>
                <p class="empty-text">Start shopping to add items to your cart.</p>
                <a class="ss-button ss-button-primary" href="products.php">Shop Now</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="stack">
                    <?php foreach ($cart_items_with_details as $index => $item): ?>
                        <div class="ss-card">
                            <div class="ss-card-body">
                                <div class="cart-item">
                                    <div class="ss-card-media cart-item-image">
                                        <?php if (!empty($item['image_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>"
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>">
                                        <?php else: ?>
                                            <div class="cart-item-no-image"><span>No Image</span></div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="cart-item-details">
                                        <div>
                                            <h3 class="ss-card-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                                            <p class="ss-text-muted sku-text">SKU: <?php echo htmlspecialchars($item['sku'] ?? 'N/A'); ?></p>
                                        </div>

                                        <?php if (!empty($item['size']) || !empty($item['color'])): ?>
                                            <div class="cart-item-attributes">
                                                <?php if (!empty($item['size'])): ?>
                                                    <span>Size: <strong><?php echo htmlspecialchars($item['size']); ?></strong></span>
                                                <?php endif; ?>
                                                <?php if (!empty($item['color'])): ?>
                                                    <span>Color: <strong><?php echo htmlspecialchars($item['color']); ?></strong></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <form method="post" action="cart.php" class="cart-item-form">
                                            <div class="spread">
                                                <div class="cart-item-qty">
                                                    <label class="ss-label" for="qty-<?php echo $index; ?>">Qty:</label>
                                                    <input id="qty-<?php echo $index; ?>"
                                                           class="ss-input qty-input"
                                                           type="number"
                                                           name="quantity"
                                                           min="1"
                                                           max="10"
                                                           value="<?php echo $item['quantity']; ?>"
                                                           required>
                                                </div>
                                                <strong class="ss-price">£<?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                                            </div>

                                            <div class="cart-item-actions">
                                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                <input type="hidden" name="size" value="<?php echo htmlspecialchars($item['size'] ?? ''); ?>">
                                                <input type="hidden" name="color" value="<?php echo htmlspecialchars($item['color'] ?? ''); ?>">
                                                <button class="ss-button ss-button-ghost" type="submit" name="action" value="update">Update</button>
                                                <button class="ss-button ss-button-ghost cart-item-remove" type="submit" name="action" value="remove">Remove</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <aside class="stack">
                    <div class="ss-card" aria-label="Order summary">
                        <div class="info-body">
                            <h2 class="sidebar-title">Order Summary</h2>
                            <div class="stack-sm">
                                <div class="spread">
                                    <span>Subtotal (<?php echo count($cart_items_with_details); ?> items)</span>
                                    <strong>£<?php echo number_format($subtotal, 2); ?></strong>
                                </div>
                                <div class="spread">
                                    <span>Shipping</span>
                                    <?php if ($shipping === 0): ?>
                                        <span class="ss-text-muted shipping-free">FREE</span>
                                    <?php else: ?>
                                        <span>£<?php echo number_format($shipping, 2); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="spread">
                                    <span>Estimated Tax (20%)</span>
                                    <span>£<?php echo number_format($tax, 2); ?></span>
                                </div>

                                <hr class="divider">

                                <div class="spread">
                                    <strong class="ss-text-lg">Total</strong>
                                    <strong class="product-price">£<?php echo number_format($total, 2); ?></strong>
                                </div>

                                <a class="ss-button ss-button-primary ss-button-full" href="checkout.php">
                                    Proceed to Checkout
                                </a>
                                <a class="ss-button ss-button-ghost ss-button-full" href="products.php">
                                    Continue Shopping
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="ss-info-box">
                        <div class="ss-info-box-title">Free Shipping</div>
                        <p>You're eligible for free standard shipping on orders over £50!</p>
                    </div>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    
    document.querySelectorAll('.qty-input').forEach(input => {
        input.addEventListener('input', () => {
            if (parseInt(input.value) > 10) {
                input.setCustomValidity('Maximum 10 items allowed');
            } else {
                input.setCustomValidity('');
            }
        });
    });

    document.querySelectorAll('.qty-input').forEach(input => {
        input.addEventListener('blur', () => {
            let val = parseInt(input.value);
            if (isNaN(val) || val < 1) val = 1;
            if (val > 10) val = 10;
            input.value = val;
        });
    });
});
</script>