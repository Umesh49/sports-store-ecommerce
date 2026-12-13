<?php
require_once 'config.php';

$page_title = "Sports Store | About";
include 'includes/header.php';
?>
    <main class="ss-section">
        <div class="ss-container about-container">
            <div class="about-hero">
                <h1 class="about-title">About Sports Store</h1>
                <p class="about-subtitle">We're passionate about helping athletes of all levels find the perfect gear to achieve their goals. Since 2015, we've been providing high-quality sports equipment with a focus on performance, durability, and design.</p>
            </div>

            <section class="mission-section">
                <h2 class="section-title">Our Mission</h2>
                <div class="mission-content">
                    <p>At Sports Store, we believe that everyone deserves access to quality sports equipment. Whether you're a professional athlete, weekend warrior, or just starting your fitness journey, we're here to support you with the best gear and expert advice.</p>
                    <p>We partner with leading brands and manufacturers to bring you products that meet the highest standards of quality and performance. Every item in our store is carefully selected and tested to ensure it meets our strict criteria.</p>
                </div>
            </section>

            <section class="features-section">
                <h2 class="section-title">Why Choose Us</h2>
                <div class="ss-grid ss-grid-3">
                    <div class="ss-card feature-card">
                        <div class="feature-icon">⭐</div>
                        <h3 class="feature-title">Quality First</h3>
                        <p class="feature-text">We curate gear tested and approved by professional athletes and sports enthusiasts.</p>
                    </div>
                    <div class="ss-card feature-card">
                        <div class="feature-icon">🚚</div>
                        <h3 class="feature-title">Fast Shipping</h3>
                        <p class="feature-text">Most orders ship within 24 hours. Free delivery on orders over £50.</p>
                    </div>
                    <div class="ss-card feature-card">
                        <div class="feature-icon">↩️</div>
                        <h3 class="feature-title">Easy Returns</h3>
                        <p class="feature-text">30-day hassle-free returns. Not satisfied? Send it back, no questions asked.</p>
                    </div>
                    <div class="ss-card feature-card">
                        <div class="feature-icon">💬</div>
                        <h3 class="feature-title">Expert Support</h3>
                        <p class="feature-text">Our team of sports enthusiasts is here to help you find exactly what you need.</p>
                    </div>
                    <div class="ss-card feature-card">
                        <div class="feature-icon">🔐</div>
                        <h3 class="feature-title">Secure Payment</h3>
                        <p class="feature-text">Shop with confidence using our encrypted, secure payment system.</p>
                    </div>
                    <div class="ss-card feature-card">
                        <div class="feature-icon">🏆</div>
                        <h3 class="feature-title">Best Brands</h3>
                        <p class="feature-text">We partner with the world's leading sports brands to bring you authentic products.</p>
                    </div>
                </div>
            </section>

            <section class="cta-section">
                <div class="ss-card cta-card">
                    <h2 class="cta-title">Ready to Get Started?</h2>
                    <p class="cta-text">Browse our collection and find the perfect gear for your sport.</p>
                    <div class="cta-actions">
                        <a class="ss-button ss-button-primary" href="products.php">Shop Now</a>
                        <a class="ss-button ss-button-ghost" href="contact.php">Contact Us</a>
                    </div>
                </div>
            </section>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>