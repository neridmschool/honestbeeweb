<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/merchant.php';

$context = require_merchant_context();
$merchantId = (int) $context['merchant']['id'];

$summary = [
    'Products' => merchant_count('SELECT COUNT(*) AS total FROM products WHERE merchant_id = ?', 'i', [$merchantId]),
    'Available' => merchant_count("SELECT COUNT(*) AS total FROM products WHERE merchant_id = ? AND status = 'Available'", 'i', [$merchantId]),
    'Out of stock' => merchant_count("SELECT COUNT(*) AS total FROM products WHERE merchant_id = ? AND status = 'Out of Stock'", 'i', [$merchantId]),
    'Unavailable' => merchant_count("SELECT COUNT(*) AS total FROM products WHERE merchant_id = ? AND status = 'Unavailable'", 'i', [$merchantId]),
    'Orders' => merchant_count('SELECT COUNT(*) AS total FROM orders WHERE merchant_id = ?', 'i', [$merchantId]),
    'Delivered orders' => merchant_count("SELECT COUNT(*) AS total FROM orders WHERE merchant_id = ? AND order_status = 'Delivered'", 'i', [$merchantId]),
    'Sales' => merchant_money((float) (merchant_fetch_one(
        "SELECT COALESCE(SUM(total), 0) AS total_sales FROM orders WHERE merchant_id = ? AND order_status = 'Delivered'",
        'i',
        [$merchantId]
    )['total_sales'] ?? 0)),
];

$statusRows = merchant_fetch_all(
    'SELECT status, COUNT(*) AS total FROM products WHERE merchant_id = ? GROUP BY status ORDER BY status ASC',
    'i',
    [$merchantId]
);

$orderStatusRows = merchant_fetch_all(
    'SELECT order_status, COUNT(*) AS total FROM orders WHERE merchant_id = ? GROUP BY order_status ORDER BY order_status ASC',
    'i',
    [$merchantId]
);

merchant_page_start('Merchant Analytics', 'analytics', $context);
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
            <h2>Product Status Breakdown</h2>
            <p>Inventory health for the products in your own store.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="merchant-table">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Products</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($statusRows === []): ?>
                    <?php merchant_table_empty('No product data yet.', 2); ?>
                <?php endif; ?>
                <?php foreach ($statusRows as $row): ?>
                    <tr>
                        <td><?= merchant_status_badge($row['status']) ?></td>
                        <td><?= e($row['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Order Status Breakdown</h2>
            <p>Live order status mix for customer orders assigned to your store.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="merchant-table">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Orders</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orderStatusRows === []): ?>
                    <?php merchant_table_empty('No order data yet.', 2); ?>
                <?php endif; ?>
                <?php foreach ($orderStatusRows as $row): ?>
                    <tr>
                        <td><?= merchant_status_badge($row['order_status']) ?></td>
                        <td><?= e($row['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php merchant_page_end(); ?>
