<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');
$allowedStatuses = ['open', 'closed', 'suspended'];
$status = in_array((string) ($_GET['status'] ?? ''), $allowedStatuses, true) ? (string) $_GET['status'] : '';
$where = $status === '' ? '' : 'WHERE s.status = ?';
$stores = admin_fetch_all(
    "SELECT s.*, m.store_name AS merchant_store_name, u.full_name AS owner_name, u.email AS owner_email,
            (SELECT COUNT(*) FROM products p WHERE p.store_id = s.id) AS product_count,
            (SELECT COUNT(*) FROM orders o WHERE o.store_id = s.id) AS order_count
     FROM stores s
     INNER JOIN merchants m ON m.id = s.merchant_id
     INNER JOIN users u ON u.id = m.user_id
     {$where}
     ORDER BY s.created_at DESC",
    $status === '' ? '' : 's',
    $status === '' ? [] : [$status]
);

admin_page_start('Stores', 'stores', $admin);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Store Directory</h2>
            <p>Monitor store ownership, status, product count, and order activity.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('admin/stores.php')) ?>">Clear filter</a>
    </div>
    <form method="get" action="<?= e(app_url('admin/stores.php')) ?>" class="filter-bar">
        <label>
            Store status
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
                    <th>Store</th>
                    <th>Owner</th>
                    <th>Category</th>
                    <th>Address</th>
                    <th>Products</th>
                    <th>Orders</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($stores === []): ?>
                    <?php admin_table_empty('No stores found for this filter.', 8); ?>
                <?php endif; ?>
                <?php foreach ($stores as $store): ?>
                    <tr>
                        <td><strong><?= e($store['store_name']) ?></strong></td>
                        <td>
                            <?= e($store['owner_name']) ?><br>
                            <small><?= e($store['owner_email']) ?></small>
                        </td>
                        <td><?= e($store['category'] ?? 'N/A') ?></td>
                        <td><?= e($store['address'] ?? 'N/A') ?></td>
                        <td><?= e($store['product_count']) ?></td>
                        <td><?= e($store['order_count']) ?></td>
                        <td><?= admin_status_badge($store['status']) ?></td>
                        <td><?= e(admin_format_datetime($store['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_page_end(); ?>
