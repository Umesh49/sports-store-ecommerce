<?php

require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove') {
    $product_id = intval($_POST['product_id']);
    
    $delete_query = "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($delete_query);
    
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("ii", $user_id, $product_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Item removed from wishlist!";
    } else {
        $_SESSION['error'] = "Error removing item from wishlist.";
    }
    
    $stmt->close();
    header('Location: wishlist.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity'] ?? 1);
    
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['product_id'] === $product_id) {
            $item['quantity'] += $quantity;
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        
        $prod_stmt = $conn->prepare("SELECT name, price FROM products WHERE id = ?");
        $prod_stmt->bind_param("i", $product_id);
        $prod_stmt->execute();
        $prod_result = $prod_stmt->get_result();
        $product = $prod_result->fetch_assoc();
        $prod_stmt->close();
        
        if ($product) {
            $_SESSION['cart'][] = [
                'product_id' => $product_id,
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity
            ];
        }
    }
    
    $delete_query = "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $stmt->close();
    
    $_SESSION['message'] = "Item added to cart!";
    header('Location: wishlist.php');
    exit();
}


$wishlist_query = "
    SELECT p.id, p.name, p.description, p.price, p.image_url, p.category
    FROM products p
    INNER JOIN wishlist w ON p.id = w.product_id
    WHERE w.user_id = ?
    ORDER BY w.added_at DESC
";

$stmt = $conn->prepare($wishlist_query);

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$wishlist_result = $stmt->get_result();
$wishlist_items = $wishlist_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$recommended_query = "
    SELECT id, name, category, price, image_url
    FROM products
    ORDER BY RAND()
    LIMIT 4
";

$recommended_result = $conn->query($recommended_query);

if (!$recommended_result) {
    die("Query failed: " . $conn->error);
}

$recommended_items = $recommended_result->fetch_all(MYSQLI_ASSOC);

$page_title = "Sports Store | Wishlist";
include 'includes/header.php';
?>

    <main class="ss-section">
        <div class="ss-container wishlist-container">
            <div class="page-header">
                <div class="header-content">
                    <h1 class="page-title">My Wishlist</h1>
                    <p class="ss-text-muted"><?php echo count($wishlist_items); ?> items saved for later</p>
                </div>
                <a href="products.php" class="ss-button ss-button-ghost">Browse Products</a>
            </div>

            <?php if (!empty($wishlist_items)): ?>
                <div class="ss-grid ss-grid-4">
                    <?php foreach ($wishlist_items as $item): ?>
                        <article class="ss-card wishlist-card">
                            <div class="ss-card-media">
                                <?php if (!empty($item['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>" />
                                <?php else: ?>
                                    <div class="wishlist-no-image">
                                        No Image Available
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="ss-card-body">
                                <h3 class="ss-card-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="ss-card-text"><?php echo htmlspecialchars($item['category']); ?> • <?php echo htmlspecialchars(substr($item['description'], 0, 30)); ?>...</p>
                                <p class="ss-price">£<?php echo number_format($item['price'], 2); ?></p>
                                <div class="card-actions">
                                    <a href="product.php?id=<?php echo $item['id']; ?>" class="ss-button ss-button-ghost">View Details</a>
                                    <form method="POST" class="wishlist-form-full-width">
                                        <input type="hidden" name="action" value="add_to_cart">
                                        <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="ss-button ss-button-primary wishlist-add-to-cart-btn">Add to Cart</button>
                                    </form>
                                </div>
                                <form method="POST" class="wishlist-remove-form">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="ss-button ss-button-ghost wishlist-remove-btn">Remove from Wishlist</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    
                    <?php
                    
                    $ghost_count = 4 - count($wishlist_items);
                    if ($ghost_count > 0):
                        for ($i = 0; $i < $ghost_count; $i++):
                    ?>
                        <div class="ss-card wishlist-card ghost-grid-item"></div>
                    <?php 
                        endfor;
                    endif; 
                    ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-card">
                        <div class="empty-icon">♥</div>
                        <h2 class="empty-title">Your Wishlist is Empty</h2>
                        <p class="empty-text">Start adding items to your wishlist by clicking the heart icon on product pages.</p>
                        <a href="products.php" class="ss-button ss-button-primary">Browse Products</a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($recommended_items)): ?>
                <section class="recommended-section">
                    <div class="ss-toolbar">
                        <h2 class="section-title">You Might Also Like</h2>
                        <a class="ss-button ss-button-ghost" href="products.php">See all</a>
                    </div>
                    <div class="ss-grid ss-grid-4">
                        <?php 
                        foreach ($recommended_items as $product): ?>
                            <a class="ss-card product-card" href="product.php?id=<?php echo $product['id']; ?>">
                                <div class="ss-card-media">
                                    <?php if (!empty($product['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>" />
                                    <?php else: ?>
                                        <div class="recommended-no-image">
                                            No Image
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="ss-card-body">
                                    <h3 class="ss-card-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                                    <div class="ss-card-text"><?php echo htmlspecialchars($product['category']); ?></div>
                                    <div class="ss-price">£<?php echo number_format($product['price'], 2); ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        
                        <?php
                        
                        $ghost_count = 4 - count($recommended_items);
                        if ($ghost_count > 0):
                            for ($i = 0; $i < $ghost_count; $i++):
                        ?>
                            <div class="ss-card product-card ghost-grid-item"></div>
                        <?php 
                            endfor;
                        endif; 
                        ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>