<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/rider.php';

$context = require_rider_context();
$riderId = (int) $context['rider']['id'];

$orders = rider_fetch_all(
    rider_order_select_sql('o.rider_id = ? AND o.order_status = ? ORDER BY o.delivered_at DESC, o.updated_at DESC'),
    'is',
    [$riderId, 'Delivered']
);

rider_page_start('Delivery History', 'history', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Completed Deliveries</h2>
            <p>Delivered orders assigned to your rider account.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('rider/dashboard.php')) ?>">Dashboard</a>
    </div>

    <?php if ($orders === []): ?>
        <div class="delivery-grid">
            <article class="placeholder-card">
                <h3>No completed deliveries yet</h3>
                <p>Delivered trips will appear here after COD confirmation and delivery completion.</p>
            </article>
        </div>
    <?php else: ?>
        <div class="delivery-grid">
            <?php foreach ($orders as $order): ?>
                <article class="delivery-card">
                    <div class="delivery-card-head">
                        <div>
                            <p class="eyebrow"><?= e($order['order_code']) ?></p>
                            <h3><?= e($order['store_name']) ?></h3>
                            <p><?= e($order['delivery_address']) ?></p>
                        </div>
                        <?= rider_status_badge($order['order_status']) ?>
                    </div>
                    <div class="delivery-meta">
                        <span><?= e($order['customer_name']) ?></span>
                        <span><?= e(rider_money($order['total'])) ?></span>
                        <?= rider_status_badge($order['payment_status']) ?>
                    </div>
                    <div class="delivery-meta">
                        <span>Delivered <?= e(rider_format_datetime($order['delivered_at'] ?? $order['updated_at'])) ?></span>
                    </div>
                    <a class="btn btn-secondary" href="<?= e(app_url('rider/delivery-details.php?order_id=' . (int) $order['id'])) ?>">View receipt</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php rider_page_end(); ?>
