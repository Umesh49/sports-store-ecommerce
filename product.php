<?php
require_once 'config.php';

$product_id = intval($_GET['id'] ?? 0);

if ($product_id <= 0) {
    redirect('products.php');
}

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirect('products.php');
}

$product = $result->fetch_assoc();
$stmt->close();

$options_stmt = $conn->prepare("SELECT option_type, option_value FROM product_options WHERE product_id = ? ORDER BY option_type, option_value");
$options_stmt->bind_param("i", $product_id);
$options_stmt->execute();
$options_result = $options_stmt->get_result();

$sizes = [];
$colors = [];
while ($option = $options_result->fetch_assoc()) {
    if ($option['option_type'] === 'size') {
        $sizes[] = $option['option_value'];
    } elseif ($option['option_type'] === 'color') {
        $colors[] = $option['option_value'];
    }
}
$options_stmt->close();

$cart_message = '';
$cart_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add-to-cart') {
    if (!isLoggedIn()) {
        redirect('login.php');
    }

    $quantity = intval($_POST['quantity'] ?? 0);
    $selected_size = sanitize($_POST['size'] ?? '');
    $selected_color = sanitize($_POST['color'] ?? '');

    
    if ($quantity < 1) {
        $cart_error = 'Quantity must be at least 1';
    } elseif ($quantity > 10) {
        $cart_error = 'Maximum 10 items allowed per order';
    } elseif (!empty($sizes) && empty($selected_size)) {
        $cart_error = 'Please select a size';
    } elseif (!empty($colors) && empty($selected_color)) {
        $cart_error = 'Please select a color';
    } else {
        
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['product_id'] === $product_id && 
                $item['size'] === $selected_size && 
                $item['color'] === $selected_color) {
                $item['quantity'] += $quantity;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $_SESSION['cart'][] = [
                'product_id' => $product_id,
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'size' => $selected_size,
                'color' => $selected_color
            ];
        }

        $cart_message = 'Product added to cart!';
    }
}

$related_query = "SELECT id, name, price, image_url, category FROM products 
                  WHERE category = ? AND id != ? LIMIT 4";
$related_stmt = $conn->prepare($related_query);
$related_stmt->bind_param("si", $product['category'], $product_id);
$related_stmt->execute();
$related_result = $related_stmt->get_result();
$related_products = [];
while ($related = $related_result->fetch_assoc()) {
    $related_products[] = $related;
}
$related_stmt->close();

$page_title = "Sports Store | " . htmlspecialchars($product['name']);
include 'includes/header.php';

$features = !empty($product['features']) ? explode('|', $product['features']) : [];
?>

<main class="ss-container ss-section">
    <nav class="ss-breadcrumbs" aria-label="Breadcrumbs">
        <a href="index.php">Home</a>
        <span aria-hidden="true">/</span>
        <a href="products.php">Products</a>
        <span aria-hidden="true">/</span>
        <a href="products.php?category=<?php echo urlencode($product['category']); ?>">
            <?php echo htmlspecialchars($product['category']); ?>
        </a>
        <span aria-hidden="true">/</span>
        <span><?php echo htmlspecialchars($product['name']); ?></span>
    </nav>

    <?php if (!empty($cart_message)): ?>
        <div class="ss-info-box alert-success">
            <div class="ss-info-box-title"><?php echo $cart_message; ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($cart_error)): ?>
        <div class="ss-info-box alert-error">
            <div class="ss-info-box-title"><?php echo $cart_error; ?></div>
        </div>
    <?php endif; ?>

    <article class="product-layout">
        <div class="ss-card product-gallery">
            <div class="gallery-track" id="galleryTrack">
                <div class="gallery-slide active">
                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?> - Front View" />
                </div>
            </div>
            <div class="gallery-controls">
                <span class="gallery-indicator" id="indicator">1 / 1</span>
            </div>
        </div>

        <div class="product-info">
            <div class="ss-card info-card">
                <div class="ss-card-body info-body">
                    <div class="product-header1">
                        <span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span>
                        <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                        <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                    </div>

                    <div class="product-pricing">
                        <div class="product-price">£<?php echo number_format($product['price'], 2); ?></div>
                        <span class="stock-badge">
                            <span class="stock-dot"></span>
                            <?php echo htmlspecialchars($product['status']); ?>
                        </span>
                    </div>

                    <div class="divider"></div>

                    <?php if (isLoggedIn()): ?>
                        <form action="product.php?id=<?php echo $product_id; ?>" method="post" class="product-form" novalidate>

                            <?php if (!empty($sizes)): ?>
                                <div class="form-field">
                                    <label class="ss-label" for="size">Size <span class="required">*</span></label>
                                    <select id="size" class="ss-select" name="size" required>
                                        <option value="">Select size</option>
                                        <?php foreach ($sizes as $size): ?>
                                            <option value="<?php echo htmlspecialchars($size); ?>">
                                                <?php echo htmlspecialchars($size); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php else: ?>
                                <p class="ss-text-muted"><strong>Size:</strong> One Size</p>
                            <?php endif; ?>

                            <?php if (!empty($colors)): ?>
                                <div class="form-field">
                                    <label class="ss-label" for="color">Color <span class="required">*</span></label>
                                    <select id="color" class="ss-select" name="color" required>
                                        <option value="">Select color</option>
                                        <?php foreach ($colors as $color): ?>
                                            <option value="<?php echo htmlspecialchars($color); ?>">
                                                <?php echo htmlspecialchars($color); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php else: ?>
                                <p class="ss-text-muted"><strong>Color:</strong> Standard</p>
                            <?php endif; ?>

                            <div class="form-field">
                                <label class="ss-label" for="qty">Quantity</label>
                                <input id="qty" class="ss-input qty-input"
                                       type="number" name="quantity"
                                       min="1" max="10" value="1" required>
                                <small class="ss-text-muted">Max 10 per order</small>
                            </div>

                            <div class="form-actions">
                                <button class="ss-button ss-button-primary add-cart-btn" type="submit" name="action" value="add-to-cart">
                                    Add to Cart
                                </button>
                                <button class="ss-button ss-button-ghost wishlist-btn" type="button" id="wishlistBtn">
                                    Wishlist
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="login-prompt">
                            <p class="ss-text-muted">Please log in to add items to your cart.</p>
                            <a class="ss-button ss-button-primary" href="login.php">Log In</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ss-card details-card">
                <div class="ss-card-body details-body">
                    <details class="detail-item" open>
                        <summary class="detail-summary">Product Information</summary>
                        <p class="detail-content">
                            <strong>SKU:</strong> <?php echo htmlspecialchars($product['sku']); ?><br>
                            <strong>Brand:</strong> <?php echo htmlspecialchars($product['brand'] ?? 'N/A'); ?><br>
                            <strong>Category:</strong> <?php echo htmlspecialchars($product['category']); ?><br>
                            <strong>Stock:</strong> <?php echo htmlspecialchars($product['stock']); ?> units available
                        </p>
                    </details>

                    <?php if (!empty($features)): ?>
                        <details class="detail-item">
                            <summary class="detail-summary">Features & Specifications</summary>
                            <p class="detail-content">
                                <strong>Key Features:</strong><br>
                                <?php foreach ($features as $feature): ?>
                                    <?php echo htmlspecialchars(trim($feature)); ?><br>
                                <?php endforeach; ?>
                                <?php if (!empty($product['weight']) && $product['weight'] !== 'N/A'): ?>
                                    <br><strong>Weight:</strong> <?php echo htmlspecialchars($product['weight']); ?>
                                <?php endif; ?>
                                <?php if (!empty($product['drop_value']) && $product['drop_value'] !== 'N/A'): ?>
                                    <br><strong>Drop:</strong> <?php echo htmlspecialchars($product['drop_value']); ?>
                                <?php endif; ?>
                            </p>
                        </details>
                    <?php endif; ?>

                    <?php if (!empty($product['sizing_guide'])): ?>
                        <details class="detail-item">
                            <summary class="detail-summary">Sizing Guide</summary>
                            <p class="detail-content">
                                <?php echo nl2br(htmlspecialchars($product['sizing_guide'])); ?>
                            </p>
                        </details>
                    <?php endif; ?>

                    <?php if (!empty($product['delivery_info'])): ?>
                        <details class="detail-item">
                            <summary class="detail-summary">Delivery & Returns</summary>
                            <p class="detail-content">
                                <?php echo nl2br(htmlspecialchars($product['delivery_info'])); ?>
                            </p>
                        </details>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </article>

    <?php if (!empty($related_products)): ?>
        <section class="related-section">
            <div class="ss-toolbar">
                <h2 class="section-title">You May Also Like</h2>
                <a class="ss-button ss-button-ghost" href="products.php">View All</a>
            </div>
            <div class="ss-grid ss-grid-4">
                <?php foreach ($related_products as $related): ?>
                    <a class="ss-card product-card" href="product.php?id=<?php echo $related['id']; ?>">
                        <div class="ss-card-media">
                            <img src="<?php echo htmlspecialchars($related['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($related['name']); ?>" />
                        </div>
                        <div class="ss-card-body">
                            <h3 class="ss-card-title"><?php echo htmlspecialchars($related['name']); ?></h3>
                            <div class="ss-card-text"><?php echo htmlspecialchars($related['category']); ?></div>
                            <div class="ss-price">£<?php echo number_format($related['price'], 2); ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>

                <?php 
                $ghost_count = 4 - count($related_products);
                for ($i = 0; $i < $ghost_count; $i++): 
                ?>
                    <div class="ss-card product-card product-placeholder"></div>
                <?php endfor; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const wishlistBtn = document.getElementById('wishlistBtn');
    const productId = <?php echo $product_id; ?>;

    if (wishlistBtn) {
        fetch(`wishlist-check.php?product_id=${productId}`)
            .then(res => res.json())
            .then(data => {
                if (data.in_wishlist) {
                    wishlistBtn.classList.add('active');
                    wishlistBtn.innerHTML = 'In Wishlist';
                }
            });

        wishlistBtn.addEventListener('click', function() {
            fetch('wishlist-toggle.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `product_id=${productId}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.error === 'not_logged_in') {
                    window.location.href = 'login.php';
                } else if (data.success) {
                    if (data.added) {
                        wishlistBtn.classList.add('active');
                        wishlistBtn.innerHTML = 'In Wishlist';
                    } else {
                        wishlistBtn.classList.remove('active');
                        wishlistBtn.innerHTML = 'Wishlist';
                    }
                }
            });
        });
    }
});
</script>