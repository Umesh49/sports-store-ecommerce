<?php

require_once 'config.php';

$featured_query = "SELECT id, name, price, image_url, category FROM products LIMIT 4";
$featured_result = $conn->query($featured_query);
$featured_products = [];
if ($featured_result) {
    while ($product = $featured_result->fetch_assoc()) {
        $featured_products[] = $product;
    }
}

$page_title = "Sports Store | Home";
include 'includes/header.php';
?>

    <main id="content">
        <section class="ss-section ss-container">
            <div class="ss-hero" role="region" aria-label="Welcome">
                <div class="ss-hero-bg">
                    <img src="https://images.unsplash.com/photo-1461896836934-ffe607ba8211?w=1400&h=600&fit=crop&q=80" alt="" aria-hidden="true" />
                </div>
                <div class="ss-hero-content">
                    <span class="ss-badge">2025 Collection</span>
                    <h1 class="ss-hero-title">Elevate Your Game with Premium Sports Gear</h1>
                    <p class="ss-hero-text">Discover performance footwear, apparel, and equipment from the world's leading brands.</p>
                    <div class="ss-actions">
                        <a class="ss-button ss-button-white" href="products.php">Shop Now</a>
                        <a class="ss-button ss-button-outline-white" href="products.php">Browse Categories</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="ss-section ss-container" aria-labelledby="sport-categories-heading">
            <h2 id="sport-categories-heading" class="section-heading ss-text-left">Shop by Sport</h2>
            <div class="ss-grid ss-grid-2">
                <a class="ss-category-card" href="products.php?category=running">
                    <img src="https://images.unsplash.com/photo-1552674605-db6ffd4facb5?w=600&h=400&fit=crop&q=80" alt="Running gear" />
                    <div class="ss-category-overlay">
                        <h3 class="ss-category-title">Running</h3>
                    </div>
                </a>
                <a class="ss-category-card" href="products.php?category=football">
                    <img src="https://images.unsplash.com/photo-1579952363873-27f3bade9f55?w=600&h=400&fit=crop&q=80" alt="Football gear" />
                    <div class="ss-category-overlay">
                        <h3 class="ss-category-title">Football</h3>
                    </div>
                </a>
                <a class="ss-category-card" href="products.php?category=basketball">
                    <img src="https://images.unsplash.com/photo-1546519638-68e109498ffc?w=600&h=400&fit=crop&q=80" alt="Basketball gear" />
                    <div class="ss-category-overlay">
                        <h3 class="ss-category-title">Basketball</h3>
                    </div>
                </a>
                <a class="ss-category-card" href="products.php?category=gym">
                    <img src="https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=600&h=400&fit=crop&q=80" alt="Gym training gear" />
                    <div class="ss-category-overlay">
                        <h3 class="ss-category-title">Gym Training</h3>
                    </div>
                </a>
            </div>
        </section>

        <section class="ss-section ss-container" aria-labelledby="featured-heading">
            <div class="ss-toolbar">
                <h2 id="featured-heading" class="section-heading">Featured Products</h2>
                <a class="ss-button ss-button-ghost" href="products.php">View All</a>
            </div>
            <div class="ss-grid ss-grid-4">
                <?php foreach ($featured_products as $product): ?>
                    <a class="ss-card" href="product.php?id=<?php echo $product['id']; ?>">
                        <div class="ss-card-media">
                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" />
                        </div>
                        <div class="ss-card-body ss-text-left">
                            <h3 class="ss-card-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="ss-card-text"><?php echo htmlspecialchars($product['category']); ?></div>
                            <div class="ss-price">£<?php echo number_format($product['price'], 2); ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

<?php include 'includes/footer.php'; ?>