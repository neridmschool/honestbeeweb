<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/rider.php';

$context = require_rider_context();
$rider = $context['rider'];
$riderId = (int) $rider['id'];
$activeDelivery = rider_active_delivery($riderId);
$orders = rider_available_deliveries();
$canAccept = (string) $rider['availability_status'] === 'available' && $activeDelivery === null;

rider_page_start('Available Deliveries', 'deliveries', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Ready for Pickup</h2>
            <p>Any approved available rider can accept these unassigned orders.</p>
        </div>
        <?= rider_status_badge($rider['availability_status']) ?>
    </div>

    <?php if (!$canAccept): ?>
        <div class="notice notice-warning">
            You can view deliveries, but you need to be available and have no active trip before accepting one.
        </div>
    <?php endif; ?>

    <?php if ($orders === []): ?>
        <div class="delivery-grid">
            <article class="placeholder-card">
                <h3>No deliveries ready</h3>
                <p>Come back when a merchant marks an order Ready for Pickup.</p>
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
                            <p><?= e($order['store_address'] ?? 'Store address not set') ?></p>
                        </div>
                        <?= rider_status_badge($order['order_status']) ?>
                    </div>
                    <div class="delivery-meta">
                        <span>Customer: <?= e($order['customer_name']) ?></span>
                        <span><?= e(rider_money($order['total'])) ?></span>
                        <?= rider_status_badge($order['payment_status']) ?>
                    </div>
                    <p><?= e($order['delivery_address']) ?></p>
                    <div class="inline-actions">
                        <a class="btn btn-secondary" href="<?= e(app_url('rider/delivery-details.php?order_id=' . (int) $order['id'])) ?>">View details</a>
                        <?php if ($canAccept): ?>
                            <form method="post" action="<?= e(app_url('rider/delivery-action.php')) ?>" onsubmit="return confirm('Accept this delivery?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="accept">
                                <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                                <button type="submit" class="btn btn-primary">Accept delivery</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php rider_page_end(); ?>
