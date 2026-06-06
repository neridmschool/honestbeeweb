<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/rider.php';

$context = require_rider_context();
$rider = $context['rider'];
$riderId = (int) $rider['id'];
$orderId = (int) ($_GET['order_id'] ?? 0);
$order = rider_visible_order($orderId, $riderId);

if ($order === null) {
    set_flash('error', 'Delivery was not found or is not available to your account.');
    redirect_to('rider/deliveries.php');
}

$items = rider_order_items((int) $order['id']);
$timeline = rider_timeline_statuses();
$currentIndex = array_search((string) $order['order_status'], $timeline, true);
$activeDelivery = rider_active_delivery($riderId);
$canAccept = (string) $order['order_status'] === 'Ready for Pickup'
    && $order['rider_id'] === null
    && (string) $rider['availability_status'] === 'available'
    && $activeDelivery === null;
$canDeliver = (string) $order['order_status'] === 'Out for Delivery' && (int) $order['rider_id'] === $riderId;
$isCod = (string) $order['payment_method'] === 'Cash on Delivery';

rider_page_start('Delivery Details', $canDeliver ? 'active' : 'deliveries', $context);
?>
<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow"><?= e($order['order_code']) ?></p>
                    <h2><?= e($order['store_name']) ?></h2>
                    <p>Placed <?= e(rider_format_datetime($order['created_at'])) ?></p>
                </div>
                <?= rider_status_badge($order['order_status']) ?>
            </div>
            <div class="detail-grid">
                <article>
                    <span>Pickup store</span>
                    <strong><?= e($order['store_name']) ?></strong>
                    <p><?= e($order['store_address'] ?? 'Store address not set') ?></p>
                </article>
                <article>
                    <span>Customer</span>
                    <strong><?= e($order['customer_name']) ?></strong>
                    <p><?= e($order['customer_phone'] ?? 'No phone') ?></p>
                </article>
                <article>
                    <span>Dropoff address</span>
                    <strong><?= e($order['delivery_address']) ?></strong>
                </article>
                <article>
                    <span>Payment</span>
                    <strong><?= e($order['payment_method']) ?></strong>
                    <p><?= rider_status_badge($order['payment_status']) ?></p>
                </article>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Items</h2>
                    <p>Order contents for pickup verification.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="rider-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($items === []): ?>
                            <?php rider_table_empty('No order items found.', 4); ?>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= e($item['product_name']) ?></td>
                                    <td><?= e($item['quantity']) ?></td>
                                    <td><?= e(rider_money($item['price'])) ?></td>
                                    <td><?= e(rider_money($item['subtotal'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Delivery Timeline</h2>
                    <p>Rider flow is Ready for Pickup to Out for Delivery to Delivered.</p>
                </div>
            </div>
            <div class="timeline">
                <?php foreach ($timeline as $index => $status): ?>
                    <?php $isComplete = $currentIndex !== false && $index <= (int) $currentIndex; ?>
                    <div class="timeline-step <?= e($isComplete ? 'is-complete' : '') ?>">
                        <span class="timeline-dot"><?= e($isComplete ? 'ok' : '') ?></span>
                        <div>
                            <strong><?= e($status) ?></strong>
                            <p><?= e($status === (string) $order['order_status'] ? 'Current status' : 'Waiting') ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <aside>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Delivery Action</h2>
                    <p>Only assigned riders can complete delivery.</p>
                </div>
            </div>
            <div class="action-panel">
                <?php if ($canAccept): ?>
                    <form method="post" action="<?= e(app_url('rider/delivery-action.php')) ?>" onsubmit="return confirm('Accept this delivery?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="accept">
                        <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                        <button type="submit" class="btn btn-primary">Accept delivery</button>
                    </form>
                <?php elseif ((string) $order['order_status'] === 'Ready for Pickup' && $order['rider_id'] === null): ?>
                    <div class="notice notice-warning">Set availability to available and finish active trips before accepting.</div>
                <?php endif; ?>

                <?php if ($canDeliver): ?>
                    <form method="post" action="<?= e(app_url('rider/delivery-action.php')) ?>" onsubmit="return confirm('Confirm payment and mark delivered?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="deliver">
                        <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                        <?php if ($isCod): ?>
                            <label>
                                <input type="checkbox" name="confirm_cod" value="1" required>
                                Confirm COD payment collected
                            </label>
                        <?php else: ?>
                            <input type="hidden" name="confirm_cod" value="1">
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">Mark delivered</button>
                    </form>
                <?php elseif ((string) $order['order_status'] === 'Delivered'): ?>
                    <div class="notice notice-success">Delivery is already complete.</div>
                <?php endif; ?>

                <a class="btn btn-secondary" href="<?= e(app_url($canDeliver ? 'rider/active-trip.php' : 'rider/deliveries.php')) ?>">Back</a>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Payment Summary</h2>
                    <p><?= e($order['payment_method']) ?></p>
                </div>
                <?= rider_status_badge($order['payment_status']) ?>
            </div>
            <div class="summary-list">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= e(rider_money($order['subtotal'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Delivery fee</span>
                    <strong><?= e(rider_money($order['delivery_fee'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Total</span>
                    <strong><?= e(rider_money($order['total'])) ?></strong>
                </div>
            </div>
        </section>
    </aside>
</section>
<?php rider_page_end(); ?>
