<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
$search = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));

$categoryRows = customer_fetch_all(
    'SELECT DISTINCT p.category
     FROM products p
     INNER JOIN stores s ON s.id = p.store_id
     INNER JOIN merchants m ON m.id = p.merchant_id
     INNER JOIN users mu ON mu.id = m.user_id
     WHERE p.status = ? AND p.stock > 0 AND s.status = ? AND m.approval_status = ? AND mu.status = ?
        AND p.category IS NOT NULL AND p.category <> ?
     ORDER BY p.category ASC',
    'sssss',
    ['Available', 'open', 'approved', 'approved', '']
);

$sql = 'SELECT
            p.id,
            p.name,
            p.description,
            p.category,
            p.price,
            p.stock,
            p.image,
            p.status,
            s.id AS store_id,
            s.store_name
        FROM products p
        INNER JOIN stores s ON s.id = p.store_id
        INNER JOIN merchants m ON m.id = p.merchant_id
        INNER JOIN users mu ON mu.id = m.user_id
        WHERE p.status = ? AND p.stock > 0 AND s.status = ? AND m.approval_status = ? AND mu.status = ?';
$types = 'ssss';
$params = ['Available', 'open', 'approved', 'approved'];

if ($search !== '') {
    $like = '%' . $search . '%';
    $sql .= ' AND (p.name LIKE ? OR p.category LIKE ? OR p.description LIKE ? OR s.store_name LIKE ?)';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}

if ($category !== '') {
    $sql .= ' AND p.category = ?';
    $types .= 's';
    $params[] = $category;
}

$sql .= ' ORDER BY p.updated_at DESC, p.name ASC';

$products = customer_fetch_all($sql, $types, $params);

customer_page_start('Browse Products', 'products', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Available Products</h2>
            <p>Products are pulled from approved merchants and open stores only.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('customer/cart.php')) ?>">View cart</a>
    </div>
    <form method="get" action="<?= e(app_url('customer/products.php')) ?>" class="filter-form">
        <label>
            Search
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Product, category, store">
        </label>
        <label>
            Category
            <select name="category">
                <option value="">All categories</option>
                <?php foreach ($categoryRows as $row): ?>
                    <option value="<?= e($row['category']) ?>" <?= $category === (string) $row['category'] ? 'selected' : '' ?>>
                        <?= e($row['category']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="inline-actions">
            <button type="submit" class="btn btn-primary">Apply filters</button>
            <a class="btn btn-secondary" href="<?= e(app_url('customer/products.php')) ?>">Reset</a>
        </div>
    </form>

    <?php if ($products === []): ?>
        <div class="product-grid">
            <article class="placeholder-card">
                <h3>No available products</h3>
                <p>Try another filter or check open stores.</p>
            </article>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <article class="product-card">
                    <div class="product-media">
                        <?php if (!empty($product['image'])): ?>
                            <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
                        <?php else: ?>
                            <span><?= e($product['category'] ?? 'Product') ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3><?= e($product['name']) ?></h3>
                        <p><?= e($product['description'] ?? 'No description yet.') ?></p>
                    </div>
                    <div class="product-meta">
                        <strong><?= e(customer_money($product['price'])) ?></strong>
                        <span>Stock: <?= e($product['stock']) ?></span>
                        <?= customer_status_badge($product['status']) ?>
                    </div>
                    <div class="card-meta">
                        <a class="category-pill" href="<?= e(app_url('customer/store.php?id=' . (int) $product['store_id'])) ?>">
                            <?= e($product['store_name']) ?>
                        </a>
                    </div>
                    <form method="post" action="<?= e(app_url('customer/cart-action.php')) ?>" class="inline-actions">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                        <input type="hidden" name="return_to" value="customer/products.php<?= $category !== '' ? '?category=' . e(urlencode($category)) : '' ?>">
                        <label>
                            Quantity
                            <input type="number" name="quantity" min="1" max="<?= e($product['stock']) ?>" value="1">
                        </label>
                        <button type="submit" class="btn btn-primary">Add to cart</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php customer_page_end(); ?>
