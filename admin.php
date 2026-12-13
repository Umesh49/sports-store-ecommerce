<?php

require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$errors = [];
$success = false;
$edit_product = null;
$edit_mode = false;

$product_id = intval($_GET['edit'] ?? 0);
if ($product_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_product = $result->fetch_assoc();
        $edit_mode = true;
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');

    if ($action === 'add-product' || $action === 'update-product') {
        $sku = sanitize($_POST['sku'] ?? '');
        $name = sanitize($_POST['name'] ?? '');
        $category = sanitize($_POST['category'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $cost_price = floatval($_POST['cost'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $status = sanitize($_POST['status'] ?? '');
        $brand = sanitize($_POST['brand'] ?? '');
        $description = sanitize($_POST['desc'] ?? '');
        $image_url = sanitize($_POST['image'] ?? '');

        if (empty($sku)) $errors['sku'] = 'SKU is required';
        if (empty($name)) $errors['name'] = 'Product name is required';
        if (empty($category)) $errors['category'] = 'Category is required';
        if ($price <= 0) $errors['price'] = 'Valid price is required';
        if ($stock < 0) $errors['stock'] = 'Stock cannot be negative';

        if (empty($errors)) {
            if ($action === 'add-product') {
                
                $check_stmt = $conn->prepare("SELECT id FROM products WHERE sku = ?");
                $check_stmt->bind_param("s", $sku);
                $check_stmt->execute();
                if ($check_stmt->get_result()->num_rows > 0) {
                    $errors['sku'] = 'SKU already exists';
                }
                $check_stmt->close();
            } else if ($action === 'update-product') {
                
                $current_id = intval($_POST['product_id'] ?? 0);
                $check_stmt = $conn->prepare("SELECT id FROM products WHERE sku = ? AND id != ?");
                $check_stmt->bind_param("si", $sku, $current_id);
                $check_stmt->execute();
                if ($check_stmt->get_result()->num_rows > 0) {
                    $errors['sku'] = 'SKU already exists for another product';
                }
                $check_stmt->close();
            }

            if (empty($errors)) {
                if ($action === 'add-product') {
                    $stmt = $conn->prepare("INSERT INTO products (sku, name, category, price, cost_price, stock, status, brand, description, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssddiisss", $sku, $name, $category, $price, $cost_price, $stock, $status, $brand, $description, $image_url);
                } else {
                    $product_id = intval($_POST['product_id'] ?? 0);
                    $stmt = $conn->prepare("UPDATE products SET sku = ?, name = ?, category = ?, price = ?, cost_price = ?, stock = ?, status = ?, brand = ?, description = ?, image_url = ? WHERE id = ?");
                    $stmt->bind_param("sssddiisssi", $sku, $name, $category, $price, $cost_price, $stock, $status, $brand, $description, $image_url, $product_id);
                }

                if ($stmt->execute()) {
                    $success = true;
                    if ($action === 'add-product') {
                        $_POST = []; 
                    } else {
                        
                        header("Location: admin.php?success=1");
                        exit;
                    }
                } else {
                    $errors['database'] = 'Error saving product';
                }
                $stmt->close();
            }
        }
    } elseif ($action === 'delete-product') {
        $product_id = intval($_POST['product_id'] ?? 0);
        if ($product_id > 0) {
            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param("i", $product_id);
            if ($stmt->execute()) {
                $success = true;
            } else {
                $errors['database'] = 'Error deleting product';
            }
            $stmt->close();
        }
    }
}

$category_filter = sanitize($_GET['category'] ?? '');

$query = "SELECT * FROM products";
if (!empty($category_filter)) {
    $query .= " WHERE category = '" . $conn->real_escape_string($category_filter) . "'";
}
$query .= " ORDER BY created_at DESC";

$products_result = $conn->query($query);
$products = [];
while ($product = $products_result->fetch_assoc()) {
    $products[] = $product;
}

$categories_result = $conn->query("SELECT DISTINCT category FROM products ORDER BY category");
$categories = [];
while ($cat = $categories_result->fetch_assoc()) {
    $categories[] = $cat['category'];
}

$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$in_stock = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock > 0")->fetch_assoc()['count'];
$low_stock = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock > 0 AND stock <= 10")->fetch_assoc()['count'];
$out_of_stock = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock = 0")->fetch_assoc()['count'];

$page_title = "Sports Store | Admin";
include 'includes/header.php';
?>

    <main class="ss-container ss-section">
        <div class="stack-lg">
            <div class="page-header">
                <div class="header-content">
                    <h1 class="page-title">Product Catalogue Management</h1>
                    <p class="ss-text-muted ss-text-lg">Add, update, or remove products from the store inventory</p>
                </div>
            </div>

            <?php if ($success || !empty($_GET['success'])): ?>
                <div class="ss-info-box ss-success-box">
                    <div class="ss-info-box-title ss-success-box-title">Operation completed successfully</div>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors) && !empty($errors['database'])): ?>
                <div class="ss-error-box">
                    <?php echo $errors['database']; ?>
                </div>
            <?php endif; ?>

            <div class="ss-grid ss-grid-4">
                <div class="ss-card stat-card">
                    <div class="ss-stat-number"><?php echo $total_products; ?></div>
                    <div class="ss-stat-label">Total Products</div>
                </div>
                <div class="ss-card stat-card">
                    <div class="ss-stat-number"><?php echo $in_stock; ?></div>
                    <div class="ss-stat-label">In Stock</div>
                </div>
                <div class="ss-card stat-card">
                    <div class="ss-stat-number"><?php echo $low_stock; ?></div>
                    <div class="ss-stat-label">Low Stock</div>
                </div>
                <div class="ss-card stat-card">
                    <div class="ss-stat-number"><?php echo $out_of_stock; ?></div>
                    <div class="ss-stat-label">Out of Stock</div>
                </div>
            </div>

            <section aria-labelledby="catalogue">
                <div class="ss-toolbar">
                    <h2 id="catalogue" class="section-heading">Product Catalogue</h2>
                    <div class="ss-actions">
                        <select class="ss-select" onchange="window.location.href='admin.php?category=' + this.value;" aria-label="Filter by category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category_filter === $cat ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="ss-card">
                    <div class="product-list">
                        <?php foreach ($products as $product): ?>
                            <div class="product-item">
                                <div class="product-header">
                                    <div>
                                        <div class="product-sku"><?php echo htmlspecialchars($product['sku']); ?></div>
                                        <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                                    </div>
                                    <span class="status-badge delivered"><?php echo htmlspecialchars($product['status']); ?></span>
                                </div>
                                <div class="product-details">
                                    <div class="product-detail">
                                        <span class="detail-label">Category</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($product['category']); ?></span>
                                    </div>
                                    <div class="product-detail">
                                        <span class="detail-label">Price</span>
                                        <span class="detail-value">£<?php echo number_format($product['price'], 2); ?></span>
                                    </div>
                                    <div class="product-detail">
                                        <span class="detail-label">Stock</span>
                                        <span class="detail-value"><?php echo $product['stock']; ?></span>
                                    </div>
                                </div>
                                <div class="product-actions">
                                    <a href="admin.php?edit=<?php echo $product['id']; ?>#add-product" class="ss-button ss-button-ghost">Edit</a>
                                    <form method="post" class="form-inline">
                                        <input type="hidden" name="action" value="delete-product">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <button class="ss-button ss-button-ghost cart-item-remove" type="submit" onclick="return confirm('Are you sure?')">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section class="ss-card" aria-labelledby="add-product">
                <div class="info-body">
                    <h2 id="add-product" class="form-title"><?php echo $edit_mode ? 'Update Product' : 'Add New Product'; ?></h2>
                    <form method="post" action="admin.php" class="ss-form" novalidate>
                        <?php if ($edit_mode): ?>
                            <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                            <input type="hidden" name="action" value="update-product">
                        <?php else: ?>
                            <input type="hidden" name="action" value="add-product">
                        <?php endif; ?>

                        <div class="ss-form-row ss-form-row-3">
                            <div class="form-field">
                                <label class="ss-label" for="sku">SKU *</label>
                                <input id="sku" class="ss-input" type="text" name="sku" placeholder="SKU-001" required value="<?php echo $edit_mode ? htmlspecialchars($edit_product['sku']) : ($_POST['sku'] ?? ''); ?>">
                                <?php if (!empty($errors['sku'])): ?>
                                    <p class="form-field-error"><?php echo $errors['sku']; ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="form-field">
                                <label class="ss-label" for="name">Product Name *</label>
                                <input id="name" class="ss-input" type="text" name="name" placeholder="Velocity Run Shoe" required value="<?php echo $edit_mode ? htmlspecialchars($edit_product['name']) : ($_POST['name'] ?? ''); ?>">
                                <?php if (!empty($errors['name'])): ?>
                                    <p class="form-field-error"><?php echo $errors['name']; ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="form-field">
                                <label class="ss-label" for="category">Category *</label>
                                <select id="category" name="category" class="ss-select" required>
                                    <option value="">Select category</option>
                                    <option value="Running" <?php echo ($edit_mode ? $edit_product['category'] : ($_POST['category'] ?? '')) === 'Running' ? 'selected' : ''; ?>>Running</option>
                                    <option value="Football" <?php echo ($edit_mode ? $edit_product['category'] : ($_POST['category'] ?? '')) === 'Football' ? 'selected' : ''; ?>>Football</option>
                                    <option value="Basketball" <?php echo ($edit_mode ? $edit_product['category'] : ($_POST['category'] ?? '')) === 'Basketball' ? 'selected' : ''; ?>>Basketball</option>
                                    <option value="Tennis" <?php echo ($edit_mode ? $edit_product['category'] : ($_POST['category'] ?? '')) === 'Tennis' ? 'selected' : ''; ?>>Tennis</option>
                                    <option value="Gym & Fitness" <?php echo ($edit_mode ? $edit_product['category'] : ($_POST['category'] ?? '')) === 'Gym & Fitness' ? 'selected' : ''; ?>>Gym & Fitness</option>
                                    <option value="Apparel" <?php echo ($edit_mode ? $edit_product['category'] : ($_POST['category'] ?? '')) === 'Apparel' ? 'selected' : ''; ?>>Apparel</option>
                                    <option value="Accessories" <?php echo ($edit_mode ? $edit_product['category'] : ($_POST['category'] ?? '')) === 'Accessories' ? 'selected' : ''; ?>>Accessories</option>
                                </select>
                                <?php if (!empty($errors['category'])): ?>
                                    <p class="form-field-error"><?php echo $errors['category']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="ss-form-row ss-form-row-3">
                            <div class="form-field">
                                <label class="ss-label" for="price">Price (£) *</label>
                                <input id="price" class="ss-input" type="number" name="price" min="0" step="0.01" placeholder="89.99" required value="<?php echo $edit_mode ? htmlspecialchars($edit_product['price']) : ($_POST['price'] ?? ''); ?>">
                                <?php if (!empty($errors['price'])): ?>
                                    <p class="form-field-error"><?php echo $errors['price']; ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="form-field">
                                <label class="ss-label" for="cost">Cost Price (£)</label>
                                <input id="cost" class="ss-input" type="number" name="cost" min="0" step="0.01" placeholder="45.00" value="<?php echo $edit_mode ? htmlspecialchars($edit_product['cost_price']) : ($_POST['cost'] ?? ''); ?>">
                            </div>
                            <div class="form-field">
                                <label class="ss-label" for="stock">Stock Quantity *</label>
                                <input id="stock" class="ss-input" type="number" name="stock" min="0" step="1" placeholder="42" required value="<?php echo $edit_mode ? htmlspecialchars($edit_product['stock']) : ($_POST['stock'] ?? ''); ?>">
                                <?php if (!empty($errors['stock'])): ?>
                                    <p class="form-field-error"><?php echo $errors['stock']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="ss-form-row ss-form-row-2">
                            <div class="form-field">
                                <label class="ss-label" for="status">Availability *</label>
                                <select id="status" name="status" class="ss-select" required>
                                    <option value="In stock" <?php echo ($edit_mode ? $edit_product['status'] : ($_POST['status'] ?? '')) === 'In stock' ? 'selected' : ''; ?>>In stock</option>
                                    <option value="Low stock" <?php echo ($edit_mode ? $edit_product['status'] : ($_POST['status'] ?? '')) === 'Low stock' ? 'selected' : ''; ?>>Low stock</option>
                                    <option value="Out of stock" <?php echo ($edit_mode ? $edit_product['status'] : ($_POST['status'] ?? '')) === 'Out of stock' ? 'selected' : ''; ?>>Out of stock</option>
                                    <option value="Discontinued" <?php echo ($edit_mode ? $edit_product['status'] : ($_POST['status'] ?? '')) === 'Discontinued' ? 'selected' : ''; ?>>Discontinued</option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label class="ss-label" for="brand">Brand</label>
                                <input id="brand" class="ss-input" type="text" name="brand" placeholder="Nike" value="<?php echo $edit_mode ? htmlspecialchars($edit_product['brand']) : ($_POST['brand'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-field">
                            <label class="ss-label" for="desc">Product Description</label>
                            <textarea id="desc" class="ss-textarea" name="desc" placeholder="Enter detailed product description..." rows="4"><?php echo $edit_mode ? htmlspecialchars($edit_product['description']) : ($_POST['desc'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-field">
                            <label class="ss-label" for="image">Product Image URL</label>
                            <input id="image" class="ss-input" type="url" name="image" placeholder="https://example.com/image.jpg" value="<?php echo $edit_mode ? htmlspecialchars($edit_product['image_url']) : ($_POST['image'] ?? ''); ?>">
                        </div>

                        <div class="ss-actions">
                            <?php if ($edit_mode): ?>
                                <a href="admin.php" class="ss-button ss-button-ghost">Cancel</a>
                            <?php else: ?>
                                <button class="ss-button ss-button-ghost" type="reset">Clear Form</button>
                            <?php endif; ?>
                            <button class="ss-button ss-button-primary" type="submit"><?php echo $edit_mode ? 'Update Product' : 'Save Product'; ?></button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>