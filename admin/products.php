<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');
$allowedStatuses = ['Available', 'Unavailable', 'Out of Stock'];
$status = in_array((string) ($_GET['status'] ?? ''), $allowedStatuses, true) ? (string) $_GET['status'] : '';
$where = $status === '' ? '' : 'WHERE p.status = ?';

$products = admin_fetch_all(
    "SELECT
        p.*,
        s.store_name,
        s.status AS store_status,
        u.full_name AS merchant_name,
        (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.product_id = p.id) AS sold_quantity,
        (SELECT COALESCE(SUM(oi.subtotal), 0) FROM order_items oi WHERE oi.product_id = p.id) AS sold_total
     FROM products p
     INNER JOIN stores s ON s.id = p.store_id
     INNER JOIN merchants m ON m.id = p.merchant_id
     INNER JOIN users u ON u.id = m.user_id
     {$where}
     ORDER BY p.updated_at DESC, p.created_at DESC
     LIMIT 150",
    $status === '' ? '' : 's',
    $status === '' ? [] : [$status]
);

$summary = [
    'Products' => admin_count('SELECT COUNT(*) AS total FROM products'),
    'Available' => admin_count("SELECT COUNT(*) AS total FROM products WHERE status = 'Available'"),
    'Out of stock' => admin_count("SELECT COUNT(*) AS total FROM products WHERE status = 'Out of Stock'"),
    'Unavailable' => admin_count("SELECT COUNT(*) AS total FROM products WHERE status = 'Unavailable'"),
];

admin_page_start('Products', 'products', $admin);
?>
<section class="stat-grid">
    <?php foreach ($summary as $label => $value): ?>
        <article class="stat-card">
            <span><?= e($label) ?></span>
            <strong><?= e($value) ?></strong>
        </article>
    <?php endforeach; ?>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Product Monitor</h2>
            <p>Read-only product availability and sales activity across stores.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('admin/products.php')) ?>">Clear filter</a>
    </div>
    <form method="get" action="<?= e(app_url('admin/products.php')) ?>" class="filter-bar">
        <label>
            Product status
            <select name="status">
                <option value="">All statuses</option>
                <?php foreach ($allowedStatuses as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            &nbsp;
            <button type="submit" class="btn btn-primary">Apply filter</button>
        </label>
    </form>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Store</th>
                    <th>Merchant</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Sold</th>
                    <th>Revenue</th>
                    <th>Updated</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($products === []): ?>
                    <?php admin_table_empty('No products found for this filter.', 9); ?>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td>
                            <strong><?= e($product['name']) ?></strong><br>
                            <small><?= e($product['category'] ?? 'Uncategorized') ?></small>
                        </td>
                        <td>
                            <?= e($product['store_name']) ?><br>
                            <small><?= admin_status_badge($product['store_status']) ?></small>
                        </td>
                        <td><?= e($product['merchant_name']) ?></td>
                        <td><?= e(admin_money($product['price'])) ?></td>
                        <td><?= e($product['stock']) ?></td>
                        <td><?= admin_status_badge($product['status']) ?></td>
                        <td><?= e($product['sold_quantity']) ?></td>
                        <td><?= e(admin_money($product['sold_total'])) ?></td>
                        <td><?= e(admin_format_datetime($product['updated_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_page_end(); ?>
