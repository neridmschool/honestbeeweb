<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/merchant.php';

$context = require_merchant_context();
$merchant = $context['merchant'];
$store = $context['store'];
$merchantId = (int) $merchant['id'];
$storeId = (int) $store['id'];

$stats = [
    'Total products' => merchant_count('SELECT COUNT(*) AS total FROM products WHERE merchant_id = ?', 'i', [$merchantId]),
    'Available' => merchant_count("SELECT COUNT(*) AS total FROM products WHERE merchant_id = ? AND status = 'Available'", 'i', [$merchantId]),
    'Out of stock' => merchant_count("SELECT COUNT(*) AS total FROM products WHERE merchant_id = ? AND status = 'Out of Stock'", 'i', [$merchantId]),
    'Unavailable' => merchant_count("SELECT COUNT(*) AS total FROM products WHERE merchant_id = ? AND status = 'Unavailable'", 'i', [$merchantId]),
    'Pending orders' => merchant_count("SELECT COUNT(*) AS total FROM orders WHERE merchant_id = ? AND store_id = ? AND order_status = 'Pending'", 'ii', [$merchantId, $storeId]),
    'Accepted orders' => merchant_count("SELECT COUNT(*) AS total FROM orders WHERE merchant_id = ? AND store_id = ? AND order_status = 'Accepted'", 'ii', [$merchantId, $storeId]),
    'Ready pickup' => merchant_count("SELECT COUNT(*) AS total FROM orders WHERE merchant_id = ? AND store_id = ? AND order_status = 'Ready for Pickup'", 'ii', [$merchantId, $storeId]),
    'Incoming orders' => merchant_count(
        "SELECT COUNT(*) AS total FROM orders WHERE merchant_id = ? AND store_id = ? AND order_status IN ('Pending', 'Accepted', 'Preparing', 'Ready for Pickup')",
        'ii',
        [$merchantId, $storeId]
    ),
    'Completed orders' => merchant_count("SELECT COUNT(*) AS total FROM orders WHERE merchant_id = ? AND store_id = ? AND order_status = 'Delivered'", 'ii', [$merchantId, $storeId]),
    'Total sales' => merchant_money((float) (merchant_fetch_one(
        "SELECT COALESCE(SUM(total), 0) AS total_sales FROM orders WHERE merchant_id = ? AND store_id = ? AND order_status = 'Delivered'",
        'ii',
        [$merchantId, $storeId]
    )['total_sales'] ?? 0)),
];

$latestProducts = merchant_fetch_all(
    'SELECT id, name, category, price, stock, status, updated_at
     FROM products
     WHERE merchant_id = ? AND store_id = ?
     ORDER BY updated_at DESC
     LIMIT 5',
    'ii',
    [$merchantId, $storeId]
);

$recentOrders = merchant_fetch_all(
    'SELECT id, order_code, order_status, payment_status, total, created_at
     FROM orders
     WHERE merchant_id = ? AND store_id = ?
     ORDER BY created_at DESC
     LIMIT 5',
    'ii',
    [$merchantId, $storeId]
);

merchant_page_start('Merchant Dashboard', 'dashboard', $context);
?>
<section class="stat-grid">
    <?php foreach ($stats as $label => $value): ?>
        <article class="stat-card">
            <span><?= e($label) ?></span>
            <strong><?= e($value) ?></strong>
        </article>
    <?php endforeach; ?>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Store Snapshot</h2>
            <p><?= e($store['store_name']) ?> is currently <?= merchant_status_badge($store['status']) ?></p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('merchant/store.php')) ?>">Edit store</a>
    </div>
    <div class="form-grid">
        <label>
            Category
            <input type="text" value="<?= e($store['category'] ?? 'N/A') ?>" readonly>
        </label>
        <label>
            Hours
            <input type="text" value="<?= e(($store['opening_time'] ?? 'N/A') . ' - ' . ($store['closing_time'] ?? 'N/A')) ?>" readonly>
        </label>
        <label class="full-span">
            Address
            <textarea rows="2" readonly><?= e($store['address'] ?? 'N/A') ?></textarea>
        </label>
    </div>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Recent Products</h2>
            <p>Latest products updated in your store.</p>
        </div>
        <a class="btn btn-primary" href="<?= e(app_url('merchant/products.php')) ?>">Manage products</a>
    </div>
    <div class="table-wrap">
        <table class="merchant-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Updated</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($latestProducts === []): ?>
                    <?php merchant_table_empty('No products yet. Add your first product from Product Management.', 6); ?>
                <?php endif; ?>
                <?php foreach ($latestProducts as $product): ?>
                    <tr>
                        <td><strong><?= e($product['name']) ?></strong></td>
                        <td><?= e($product['category'] ?? 'N/A') ?></td>
                        <td><?= e(merchant_money($product['price'])) ?></td>
                        <td><?= e($product['stock']) ?></td>
                        <td><?= merchant_status_badge($product['status']) ?></td>
                        <td><?= e(merchant_format_datetime($product['updated_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Recent Orders</h2>
            <p>Recent customer orders for your store. Open the order queue to advance valid statuses.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('merchant/orders.php')) ?>">View orders</a>
    </div>
    <div class="table-wrap">
        <table class="merchant-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Total</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentOrders === []): ?>
                    <?php merchant_table_empty('No orders yet. Customer checkout orders will appear here.', 5); ?>
                <?php endif; ?>
                <?php foreach ($recentOrders as $order): ?>
                    <tr>
                        <td><a href="<?= e(app_url('merchant/order-details.php?order_id=' . (int) $order['id'])) ?>"><strong><?= e($order['order_code']) ?></strong></a></td>
                        <td><?= merchant_status_badge($order['order_status']) ?></td>
                        <td><?= merchant_status_badge($order['payment_status']) ?></td>
                        <td><?= e(merchant_money($order['total'])) ?></td>
                        <td><?= e(merchant_format_datetime($order['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php merchant_page_end(); ?>
