<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
$search = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));

$categoryRows = customer_fetch_all(
    'SELECT DISTINCT s.category
     FROM stores s
     INNER JOIN merchants m ON m.id = s.merchant_id
     INNER JOIN users mu ON mu.id = m.user_id
     WHERE s.status = ? AND m.approval_status = ? AND mu.status = ?
        AND s.category IS NOT NULL AND s.category <> ?
     ORDER BY s.category ASC',
    'ssss',
    ['open', 'approved', 'approved', '']
);

$sql = 'SELECT
            s.id,
            s.store_name,
            s.category,
            s.address,
            s.opening_time,
            s.closing_time,
            s.image,
            COUNT(p.id) AS available_products
        FROM stores s
        INNER JOIN merchants m ON m.id = s.merchant_id
        INNER JOIN users mu ON mu.id = m.user_id
        LEFT JOIN products p ON p.store_id = s.id AND p.status = ? AND p.stock > 0
        WHERE s.status = ? AND m.approval_status = ? AND mu.status = ?';
$types = 'ssss';
$params = ['Available', 'open', 'approved', 'approved'];

if ($search !== '') {
    $like = '%' . $search . '%';
    $sql .= ' AND (s.store_name LIKE ? OR s.category LIKE ? OR s.address LIKE ?)';
    $types .= 'sss';
    array_push($params, $like, $like, $like);
}

if ($category !== '') {
    $sql .= ' AND s.category = ?';
    $types .= 's';
    $params[] = $category;
}

$sql .= ' GROUP BY s.id, s.store_name, s.category, s.address, s.opening_time, s.closing_time, s.image
          ORDER BY available_products DESC, s.store_name ASC';

$stores = customer_fetch_all($sql, $types, $params);

customer_page_start('Browse Stores', 'stores', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Open Stores</h2>
            <p>Only approved merchants with open stores appear here.</p>
        </div>
    </div>
    <form method="get" action="<?= e(app_url('customer/stores.php')) ?>" class="filter-form">
        <label>
            Search
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Store, category, address">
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
            <a class="btn btn-secondary" href="<?= e(app_url('customer/stores.php')) ?>">Reset</a>
        </div>
    </form>

    <?php if ($stores === []): ?>
        <div class="store-grid">
            <article class="placeholder-card">
                <h3>No stores found</h3>
                <p>Try another search or wait for approved merchants to add products.</p>
            </article>
        </div>
    <?php else: ?>
        <div class="store-grid">
            <?php foreach ($stores as $store): ?>
                <article class="store-card">
                    <div class="store-media">
                        <?php if (!empty($store['image'])): ?>
                            <img src="<?= e($store['image']) ?>" alt="<?= e($store['store_name']) ?>">
                        <?php else: ?>
                            <span><?= e($store['category'] ?? 'Store') ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3><?= e($store['store_name']) ?></h3>
                        <p><?= e($store['address'] ?? 'Address not set') ?></p>
                    </div>
                    <div class="card-meta">
                        <span class="category-pill"><?= e($store['category'] ?? 'General') ?></span>
                        <span><?= e($store['available_products']) ?> available</span>
                    </div>
                    <div class="card-meta">
                        <span><?= e($store['opening_time'] ?? 'Any time') ?></span>
                        <span><?= e($store['closing_time'] ?? 'Open schedule') ?></span>
                    </div>
                    <a class="btn btn-primary" href="<?= e(app_url('customer/store.php?id=' . (int) $store['id'])) ?>">View products</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php customer_page_end(); ?>
