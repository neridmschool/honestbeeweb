<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/rider.php';

$context = require_rider_context();
$rider = $context['rider'];
$riderId = (int) $rider['id'];

$availableCount = rider_count(
    'SELECT COUNT(*) AS total FROM orders WHERE order_status = ? AND rider_id IS NULL',
    's',
    ['Ready for Pickup']
);
$activeDelivery = rider_active_delivery($riderId);
$completedCount = rider_count(
    'SELECT COUNT(*) AS total FROM orders WHERE rider_id = ? AND order_status = ?',
    'is',
    [$riderId, 'Delivered']
);
$codRow = rider_fetch_one(
    'SELECT COALESCE(SUM(total), 0) AS total_cod
     FROM orders
     WHERE rider_id = ? AND order_status = ? AND payment_method = ? AND payment_status = ?',
    'isss',
    [$riderId, 'Out for Delivery', 'Cash on Delivery', 'Unpaid']
);
$codAmount = (float) ($codRow['total_cod'] ?? 0);
$recentAvailable = rider_available_deliveries(4);

rider_page_start('Rider Dashboard', 'dashboard', $context);
?>
<section class="stat-grid">
    <article class="stat-card">
        <span>Available deliveries</span>
        <strong><?= e($availableCount) ?></strong>
    </article>
    <article class="stat-card">
        <span>Active delivery</span>
        <strong><?= e($activeDelivery === null ? 0 : 1) ?></strong>
    </article>
    <article class="stat-card">
        <span>Completed</span>
        <strong><?= e($completedCount) ?></strong>
    </article>
    <article class="stat-card">
        <span>COD to collect</span>
        <strong><?= e(rider_money($codAmount)) ?></strong>
    </article>
</section>

<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Ready for Pickup</h2>
                    <p>Unassigned merchant orders ready for rider acceptance.</p>
                </div>
                <a class="btn btn-secondary" href="<?= e(app_url('rider/deliveries.php')) ?>">View all</a>
            </div>
            <?php if ($recentAvailable === []): ?>
                <div class="delivery-grid">
                    <article class="placeholder-card">
                        <h3>No ready deliveries</h3>
                        <p>Orders appear here when merchants mark them Ready for Pickup.</p>
                    </article>
                </div>
            <?php else: ?>
                <div class="delivery-grid">
                    <?php foreach ($recentAvailable as $order): ?>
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
                                <span><?= e($order['customer_name']) ?></span>
                                <span><?= e(rider_money($order['total'])) ?></span>
                                <?= rider_status_badge($order['payment_status']) ?>
                            </div>
                            <div class="inline-actions">
                                <a class="btn btn-secondary" href="<?= e(app_url('rider/delivery-details.php?order_id=' . (int) $order['id'])) ?>">Details</a>
                                <?php if ((string) $rider['availability_status'] === 'available' && $activeDelivery === null): ?>
                                    <form method="post" action="<?= e(app_url('rider/delivery-action.php')) ?>" onsubmit="return confirm('Accept this delivery?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="accept">
                                        <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                                        <button type="submit" class="btn btn-primary">Accept</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Active Trip</h2>
                    <p>Your current out-for-delivery order.</p>
                </div>
            </div>
            <?php if ($activeDelivery === null): ?>
                <div class="plain-list">
                    <p>No active trip right now.</p>
                    <a class="btn btn-primary" href="<?= e(app_url('rider/deliveries.php')) ?>">Find deliveries</a>
                </div>
            <?php else: ?>
                <div class="plain-list">
                    <h3><?= e($activeDelivery['order_code']) ?></h3>
                    <p><?= e($activeDelivery['delivery_address']) ?></p>
                    <div class="delivery-meta">
                        <?= rider_status_badge($activeDelivery['order_status']) ?>
                        <?= rider_status_badge($activeDelivery['payment_status']) ?>
                    </div>
                    <strong><?= e(rider_money($activeDelivery['total'])) ?></strong>
                    <a class="btn btn-primary" href="<?= e(app_url('rider/delivery-details.php?order_id=' . (int) $activeDelivery['id'])) ?>">Open active trip</a>
                </div>
            <?php endif; ?>
        </section>
    </aside>
</section>
<?php rider_page_end(); ?>
