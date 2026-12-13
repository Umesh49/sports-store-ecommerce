<?php

require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$orders = [];
while ($order = $result->fetch_assoc()) {
    $orders[] = $order;
}
$stmt->close();

$page_title = "Sports Store | Orders";
include 'includes/header.php';
?>

    <main class="ss-section">
        <div class="ss-container orders-container">
            <div class="page-header">
                <h1 class="page-title">Order History</h1>
                <p class="ss-text-muted">View and track all your orders</p>
            </div>

            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📦</div>
                    <h2 class="empty-title">No orders yet</h2>
                    <p class="empty-text">Start shopping to place your first order.</p>
                    <a class="ss-button ss-button-primary" href="products.php">Browse Products</a>
                </div>
            <?php else: ?>
                <div class="orders-list">
                    <?php foreach ($orders as $order): ?>
                        <div class="ss-card order-card">
                            <div class="ss-card-body order-body">
                                <div class="order-header">
                                    <div class="order-info">
                                        <strong class="order-number">Order #<?php echo htmlspecialchars($order['order_number']); ?></strong>
                                        <p class="order-date">Placed on <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                                    </div>
                                    <span class="status-badge <?php 
                                        if ($order['status'] === 'Delivered') echo 'delivered';
                                        elseif ($order['status'] === 'Shipped') echo 'shipped';
                                        elseif ($order['status'] === 'Processing') echo 'processing';
                                    ?>">
                                        <?php echo htmlspecialchars($order['status']); ?>
                                    </span>
                                </div>

                                <div class="order-details">
                                    <div class="detail-item">
                                        <p class="detail-label">Total</p>
                                        <strong class="order-total">£<?php echo number_format($order['total_amount'], 2); ?></strong>
                                    </div>
                                </div>

                                <div class="order-actions">
                                    <a class="ss-button ss-button-primary" href="products.php">Buy Again</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>