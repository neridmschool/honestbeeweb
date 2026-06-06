<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
$customerId = (int) $context['customer']['id'];

$orders = customer_fetch_all(
    'SELECT o.id, o.order_code, o.order_status, o.payment_status, o.total, o.created_at, s.store_name
     FROM orders o
     INNER JOIN stores s ON s.id = o.store_id
     WHERE o.customer_id = ?
     ORDER BY o.created_at DESC',
    'i',
    [$customerId]
);

customer_page_start('Order History', 'orders', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Your Orders</h2>
            <p>Only orders created by your customer account are listed.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('customer/stores.php')) ?>">Shop again</a>
    </div>

    <?php if ($orders === []): ?>
        <div class="order-grid">
            <article class="placeholder-card">
                <h3>No orders yet</h3>
                <p>Checkout from one open store to create your first order.</p>
                <a class="btn btn-primary" href="<?= e(app_url('customer/stores.php')) ?>">Browse stores</a>
            </article>
        </div>
    <?php else: ?>
        <div class="order-grid">
            <?php foreach ($orders as $order): ?>
                <article class="order-card">
                    <div>
                        <h3><?= e($order['order_code']) ?></h3>
                        <p><?= e($order['store_name']) ?></p>
                    </div>
                    <div class="order-meta">
                        <?= customer_status_badge($order['order_status']) ?>
                        <?= customer_status_badge($order['payment_status']) ?>
                    </div>
                    <div class="order-meta">
                        <strong><?= e(customer_money($order['total'])) ?></strong>
                        <span><?= e(customer_format_datetime($order['created_at'])) ?></span>
                    </div>
                    <a class="btn btn-primary" href="<?= e(app_url('customer/tracking.php?order_id=' . (int) $order['id'])) ?>">Open tracking</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php customer_page_end(); ?>
