<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/rider.php';

$context = require_rider_context();
$riderId = (int) $context['rider']['id'];
$activeDelivery = rider_active_delivery($riderId);

rider_page_start('Active Trip', 'active', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Current Delivery</h2>
            <p>Complete COD confirmation and delivery from the order details page.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('rider/deliveries.php')) ?>">Available deliveries</a>
    </div>

    <?php if ($activeDelivery === null): ?>
        <div class="delivery-grid">
            <article class="placeholder-card">
                <h3>No active trip</h3>
                <p>Accept a Ready for Pickup order to begin delivery.</p>
                <a class="btn btn-primary" href="<?= e(app_url('rider/deliveries.php')) ?>">Find deliveries</a>
            </article>
        </div>
    <?php else: ?>
        <div class="delivery-grid">
            <article class="delivery-card">
                <div class="delivery-card-head">
                    <div>
                        <p class="eyebrow"><?= e($activeDelivery['order_code']) ?></p>
                        <h3><?= e($activeDelivery['store_name']) ?></h3>
                        <p><?= e($activeDelivery['store_address'] ?? 'Store address not set') ?></p>
                    </div>
                    <?= rider_status_badge($activeDelivery['order_status']) ?>
                </div>
                <div class="delivery-meta">
                    <span>Customer: <?= e($activeDelivery['customer_name']) ?></span>
                    <span><?= e(rider_money($activeDelivery['total'])) ?></span>
                    <?= rider_status_badge($activeDelivery['payment_status']) ?>
                </div>
                <p><?= e($activeDelivery['delivery_address']) ?></p>
                <a class="btn btn-primary" href="<?= e(app_url('rider/delivery-details.php?order_id=' . (int) $activeDelivery['id'])) ?>">Open trip details</a>
            </article>
        </div>
    <?php endif; ?>
</section>
<?php rider_page_end(); ?>
