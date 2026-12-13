<?php
require_once 'config.php';

$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'featured';
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

$sizes = [];
if (isset($_GET['size']) && is_array($_GET['size'])) {
    $sizes = array_filter(array_map('trim', $_GET['size']));
}

$brands = [];
if (isset($_GET['brand']) && is_array($_GET['brand'])) {
    $brands = array_filter(array_map('trim', $_GET['brand']));
}

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

$items_per_page = 12;
$offset = ($page - 1) * $items_per_page;

$where_clauses = [];
$params = [];
$param_types = '';

if (!empty($category)) {
    $where_clauses[] = "category = ?";
    $params[] = $category;
    $param_types .= 's';
}

if (!empty($search)) {
    $where_clauses[] = "(name LIKE ? OR description LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $param_types .= 'ss';
}

if (!empty($sizes)) {
    $size_placeholders = implode(',', array_fill(0, count($sizes), '?'));
    $where_clauses[] = "size IN ($size_placeholders)";
    foreach ($sizes as $size) {
        $params[] = $size;
        $param_types .= 's';
    }
}

if (!empty($brands)) {
    $brand_placeholders = implode(',', array_fill(0, count($brands), '?'));
    $where_clauses[] = "brand IN ($brand_placeholders)";
    foreach ($brands as $brand) {
        $params[] = $brand;
        $param_types .= 's';
    }
}

$where_clause = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$order_clause = 'ORDER BY created_at DESC';
if ($sort === 'price-asc') {
    $order_clause = 'ORDER BY price ASC';
} elseif ($sort === 'price-desc') {
    $order_clause = 'ORDER BY price DESC';
} elseif ($sort === 'name-asc') {
    $order_clause = 'ORDER BY name ASC';
}

$count_query = "SELECT COUNT(*) as total FROM products $where_clause";
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($param_types, ...$params);
}
$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total_products = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_products / $items_per_page);
$count_stmt->close();

$products_query = "SELECT id, name, price, image_url, category FROM products $where_clause $order_clause LIMIT ? OFFSET ?";
$params[] = $items_per_page;
$params[] = $offset;
$param_types .= 'ii';

$products_stmt = $conn->prepare($products_query);
if (!empty($params)) {
    $products_stmt->bind_param($param_types, ...$params);
}
$products_stmt->execute();
$products_result = $products_stmt->get_result();
$products = [];
while ($product = $products_result->fetch_assoc()) {
    $products[] = $product;
}
$products_stmt->close();

$categories_query = "SELECT DISTINCT category FROM products ORDER BY category ASC";
$categories_result = $conn->query($categories_query);
$categories = [];
while ($cat = $categories_result->fetch_assoc()) {
    $categories[] = $cat['category'];
}

$brands_query = "SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL ORDER BY brand ASC";
$brands_result = $conn->query($brands_query);
$all_brands = [];
while ($brand = $brands_result->fetch_assoc()) {
    $all_brands[] = $brand['brand'];
}

function build_pagination_url($page, $category, $search, $sort, $sizes, $brands) {
    $url = "products.php?page=" . $page;
    if (!empty($category)) {
        $url .= "&category=" . urlencode($category);
    }
    if (!empty($search)) {
        $url .= "&q=" . urlencode($search);
    }
    if ($sort !== 'featured') {
        $url .= "&sort=" . urlencode($sort);
    }
    if (!empty($sizes)) {
        foreach ($sizes as $size) {
            $url .= "&size[]=" . urlencode($size);
        }
    }
    if (!empty($brands)) {
        foreach ($brands as $brand) {
            $url .= "&brand[]=" . urlencode($brand);
        }
    }
    return $url;
}
include 'includes/header.php';
?>

<main class="ss-container ss-section">
  <nav class="ss-breadcrumbs" aria-label="Breadcrumbs">
    <a href="index.php">Home</a>
    <span aria-hidden="true">/</span>
    <span>Products</span>
  </nav>

  <div class="page-header">
    <h1 class="page-title">All Products</h1>
    <p class="ss-text-muted">Browse our complete collection of sports equipment and apparel</p>
  </div>

  <div class="search-toolbar">
    <div class="ss-card">
      <div class="ss-card-body toolbar-body">
        <form role="search" class="toolbar-form" id="search-form" method="get" action="products.php">
          <div class="toolbar-controls">
            <div class="form-control">
              <label class="ss-label" for="q">Search products</label>
              <input id="q" class="ss-input" type="search" name="q" placeholder="Search by name or keyword..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="form-control">
              <label class="ss-label" for="category">Category</label>
              <select id="category" name="category" aria-label="Category" class="ss-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-control">
              <label class="ss-label" for="sort">Sort by</label>
              <select id="sort" name="sort" aria-label="Sort" class="ss-select">
                <option value="featured" <?php echo $sort === 'featured' ? 'selected' : ''; ?>>Featured</option>
                <option value="price-asc" <?php echo $sort === 'price-asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price-desc" <?php echo $sort === 'price-desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                <option value="name-asc" <?php echo $sort === 'name-asc' ? 'selected' : ''; ?>>Name: A-Z</option>
              </select>
            </div>
          </div>
          <div class="toolbar-actions">
            <button class="ss-button ss-button-primary" type="submit">Apply</button>
            <button class="ss-button ss-button-ghost" type="reset">Clear</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="products-info">
    <span class="ss-text-muted">
      Showing <?php echo !empty($products) ? (($page - 1) * $items_per_page + 1) : 0; ?>
      to <?php echo min($page * $items_per_page, $total_products); ?>
      of <?php echo $total_products; ?> products
    </span>
  </div>

  <div class="ss-products-layout">
    <aside class="ss-filters" aria-labelledby="filter-heading">
      <div class="ss-card">
        <div class="ss-card-body filters-body">
          <h2 id="filter-heading" class="filters-title">Filters</h2>
          <form class="filters-form" method="get" action="products.php">
            <input type="hidden" name="q" value="<?php echo htmlspecialchars($search); ?>">
            <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
            <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">

            <div class="filter-group">
              <label class="ss-label">Size</label>
              <div class="filter-options">
                <?php foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL'] as $size): ?>
                  <label class="filter-option">
                    <input type="checkbox" name="size[]" value="<?php echo $size; ?>" <?php echo in_array($size, $sizes) ? 'checked' : ''; ?>>
                    <?php echo $size; ?>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="filter-group">
              <label class="ss-label">Brand</label>
              <div class="filter-options">
                <?php foreach ($all_brands as $brand): ?>
                  <label class="filter-option">
                    <input type="checkbox" name="brand[]" value="<?php echo htmlspecialchars($brand); ?>" <?php echo in_array($brand, $brands) ? 'checked' : ''; ?>>
                    <?php echo htmlspecialchars($brand); ?>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="filter-actions">
              <button class="ss-button ss-button-primary filter-btn" type="submit">Apply Filters</button>
              <a class="ss-button ss-button-ghost filter-btn" href="products.php">Reset</a>
            </div>
          </form>
        </div>
      </div>
    </aside>

    <section aria-label="Product grid">
      <?php if (empty($products)): ?>
        <div class="ss-grid ss-grid-4">
          <div class="empty-state empty-full-width">
            <div class="empty-icon">Empty box</div>
            <h2 class="empty-title">No products found</h2>
            <p class="empty-text">Try adjusting your search or filter criteria.</p>
            <a class="ss-button ss-button-primary" href="products.php">View all products</a>
          </div>
        </div>
      <?php else: ?>
        <div class="ss-grid ss-grid-4">
          <?php foreach ($products as $product): ?>
            <a class="ss-card product-card" href="product.php?id=<?php echo $product['id']; ?>">
              <div class="ss-card-media">
                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" />
              </div>
              <div class="ss-card-body">
                <h3 class="ss-card-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                <div class="ss-card-text"><?php echo htmlspecialchars($product['category']); ?> • Sizes 6–12</div>
                <div class="ss-price">£<?php echo number_format($product['price'], 2); ?></div>
              </div>
            </a>
          <?php endforeach; ?>

          <?php for ($i = count($products); $i < 4; $i++): ?>
            <div class="ss-card product-card product-placeholder"></div>
          <?php endfor; ?>
        </div>

        <?php if ($total_pages > 1): ?>
          <div class="ss-pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
              <a class="ss-button ss-button-ghost" href="<?php echo build_pagination_url($page - 1, $category, $search, $sort, $sizes, $brands); ?>" aria-label="Previous page">Prev</a>
            <?php else: ?>
              <button class="ss-button ss-button-ghost" disabled aria-label="Previous page">Prev</button>
            <?php endif; ?>

            <?php for ($i = 1; $i <= min($total_pages, 5); $i++): ?>
              <?php if ($i === $page): ?>
                <button class="ss-button ss-button-primary" aria-current="page"><?php echo $i; ?></button>
              <?php else: ?>
                <a class="ss-button ss-button-ghost" href="<?php echo build_pagination_url($i, $category, $search, $sort, $sizes, $brands); ?>"><?php echo $i; ?></a>
              <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
              <a class="ss-button ss-button-ghost" href="<?php echo build_pagination_url($page + 1, $category, $search, $sort, $sizes, $brands); ?>" aria-label="Next page">Next</a>
            <?php else: ?>
              <button class="ss-button ss-button-ghost" disabled aria-label="Next page">Next</button>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php include 'includes/footer.php'; ?>