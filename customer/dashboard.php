<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
$customerId = (int) $context['customer']['id'];

$featuredStores = customer_fetch_all(
    'SELECT
        s.id,
        s.store_name,
        s.category,
        s.address,
        s.image,
        COUNT(p.id) AS available_products
     FROM stores s
     INNER JOIN merchants m ON m.id = s.merchant_id
     INNER JOIN users mu ON mu.id = m.user_id
     LEFT JOIN products p ON p.store_id = s.id AND p.status = ? AND p.stock > 0
     WHERE s.status = ? AND m.approval_status = ? AND mu.status = ?
     GROUP BY s.id, s.store_name, s.category, s.address, s.image
     ORDER BY available_products DESC, s.updated_at DESC
     LIMIT 4',
    'ssss',
    ['Available', 'open', 'approved', 'approved']
);

$categories = customer_fetch_all(
    'SELECT p.category, COUNT(*) AS total
     FROM products p
     INNER JOIN stores s ON s.id = p.store_id
     INNER JOIN merchants m ON m.id = p.merchant_id
     INNER JOIN users mu ON mu.id = m.user_id
     WHERE p.status = ? AND p.stock > 0 AND s.status = ? AND m.approval_status = ? AND mu.status = ?
        AND p.category IS NOT NULL AND p.category <> ?
     GROUP BY p.category
     ORDER BY total DESC, p.category ASC
     LIMIT 8',
    'sssss',
    ['Available', 'open', 'approved', 'approved', '']
);

$activeOrder = customer_fetch_one(
    'SELECT o.id, o.order_code, o.order_status, o.total, o.created_at, s.store_name
     FROM orders o
     INNER JOIN stores s ON s.id = o.store_id
     WHERE o.customer_id = ? AND o.order_status NOT IN (?, ?)
     ORDER BY o.created_at DESC
     LIMIT 1',
    'iss',
    [$customerId, 'Delivered', 'Cancelled']
);

$recentOrders = customer_fetch_all(
    'SELECT o.id, o.order_code, o.order_status, o.total, o.created_at, s.store_name
     FROM orders o
     INNER JOIN stores s ON s.id = o.store_id
     WHERE o.customer_id = ?
     ORDER BY o.created_at DESC
     LIMIT 5',
    'i',
    [$customerId]
);

$cartCount = customer_cart_count($customerId);
$openStoreCount = customer_count(
    'SELECT COUNT(*) AS total
     FROM stores s
     INNER JOIN merchants m ON m.id = s.merchant_id
     INNER JOIN users mu ON mu.id = m.user_id
     WHERE s.status = ? AND m.approval_status = ? AND mu.status = ?',
    'sss',
    ['open', 'approved', 'approved']
);
$availableProductCount = customer_count(
    'SELECT COUNT(*) AS total
     FROM products p
     INNER JOIN stores s ON s.id = p.store_id
     INNER JOIN merchants m ON m.id = p.merchant_id
     INNER JOIN users mu ON mu.id = m.user_id
     WHERE p.status = ? AND p.stock > 0 AND s.status = ? AND m.approval_status = ? AND mu.status = ?',
    'ssss',
    ['Available', 'open', 'approved', 'approved']
);

customer_page_start('Customer Dashboard', 'dashboard', $context);
?>
<section class="stat-grid">
    <article class="stat-card">
        <span>Open stores</span>
        <strong><?= e($openStoreCount) ?></strong>
    </article>
    <article class="stat-card">
        <span>Available products</span>
        <strong><?= e($availableProductCount) ?></strong>
    </article>
    <article class="stat-card">
        <span>Cart items</span>
        <strong><?= e($cartCount) ?></strong>
    </article>
    <article class="stat-card">
        <span>Recent orders</span>
        <strong><?= e(count($recentOrders)) ?></strong>
    </article>
</section>

<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Featured Stores</h2>
                    <p>Approved merchants with open storefronts and live products.</p>
                </div>
                <a class="btn btn-secondary" href="<?= e(app_url('customer/stores.php')) ?>">Browse all</a>
            </div>
            <?php if ($featuredStores === []): ?>
                <div class="store-grid">
                    <article class="placeholder-card">
                        <h3>No open stores yet</h3>
                        <p>Approved merchant products will appear here once stores are open.</p>
                    </article>
                </div>
            <?php else: ?>
                <div class="store-grid">
                    <?php foreach ($featuredStores as $store): ?>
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
                                <span><?= e($store['available_products']) ?> products</span>
                            </div>
                            <a class="btn btn-primary" href="<?= e(app_url('customer/store.php?id=' . (int) $store['id'])) ?>">Open store</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Recent Orders</h2>
                    <p>Your latest checkout records.</p>
                </div>
                <a class="btn btn-secondary" href="<?= e(app_url('customer/orders.php')) ?>">View history</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Store</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentOrders === []): ?>
                            <?php customer_table_empty('No orders yet.', 5); ?>
                        <?php else: ?>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><a href="<?= e(app_url('customer/tracking.php?order_id=' . (int) $order['id'])) ?>"><?= e($order['order_code']) ?></a></td>
                                    <td><?= e($order['store_name']) ?></td>
                                    <td><?= customer_status_badge($order['order_status']) ?></td>
                                    <td><?= e(customer_money($order['total'])) ?></td>
                                    <td><?= e(customer_format_datetime($order['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <aside>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Active Order</h2>
                    <p>Current delivery progress.</p>
                </div>
            </div>
            <?php if ($activeOrder === null): ?>
                <div class="plain-list">
                    <p>No active order right now.</p>
                    <a class="btn btn-primary" href="<?= e(app_url('customer/stores.php')) ?>">Start shopping</a>
                </div>
            <?php else: ?>
                <div class="plain-list">
                    <h3><?= e($activeOrder['order_code']) ?></h3>
                    <p><?= e($activeOrder['store_name']) ?></p>
                    <?= customer_status_badge($activeOrder['order_status']) ?>
                    <strong><?= e(customer_money($activeOrder['total'])) ?></strong>
                    <a class="btn btn-primary" href="<?= e(app_url('customer/tracking.php?order_id=' . (int) $activeOrder['id'])) ?>">Track order</a>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Categories</h2>
                    <p>Fresh product groups.</p>
                </div>
            </div>
            <div class="plain-list">
                <?php if ($categories === []): ?>
                    <p>No product categories yet.</p>
                <?php else: ?>
                    <?php foreach ($categories as $category): ?>
                        <a class="category-pill" href="<?= e(app_url('customer/products.php?category=' . urlencode((string) $category['category']))) ?>">
                            <?= e($category['category']) ?> (<?= e($category['total']) ?>)
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</section>
<?php customer_page_end(); ?>
