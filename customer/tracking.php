<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
$customerId = (int) $context['customer']['id'];
$orderId = (int) ($_GET['order_id'] ?? 0);
$order = customer_order_for_customer($orderId, $customerId);

if ($order === null) {
    set_flash('error', 'Order was not found for your account.');
    redirect_to('customer/orders.php');
}

$items = customer_order_items((int) $order['id']);
$timeline = customer_order_timeline();
$currentIndex = array_search((string) $order['order_status'], $timeline, true);
$isCancelled = (string) $order['order_status'] === 'Cancelled';

customer_page_start('Order Tracking', 'orders', $context);
?>
<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow"><?= e($order['order_code']) ?></p>
                    <h2><?= e($order['store_name']) ?></h2>
                    <p>Placed <?= e(customer_format_datetime($order['created_at'])) ?></p>
                </div>
                <?= customer_status_badge($order['order_status']) ?>
            </div>
            <div class="timeline">
                <?php if ($isCancelled): ?>
                    <div class="notice notice-error">This order was cancelled.</div>
                <?php endif; ?>

                <?php foreach ($timeline as $index => $status): ?>
                    <?php $isComplete = $currentIndex !== false && $index <= (int) $currentIndex && !$isCancelled; ?>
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

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Items</h2>
                    <p>Snapshot captured at checkout.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table>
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
                            <?php customer_table_empty('No order items found.', 4); ?>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= e($item['product_name']) ?></td>
                                    <td><?= e($item['quantity']) ?></td>
                                    <td><?= e(customer_money($item['price'])) ?></td>
                                    <td><?= e(customer_money($item['subtotal'])) ?></td>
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
                    <h2>Payment</h2>
                    <p><?= e($order['payment_method']) ?></p>
                </div>
                <?= customer_status_badge($order['payment_status']) ?>
            </div>
            <div class="summary-list">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= e(customer_money($order['subtotal'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Delivery fee</span>
                    <strong><?= e(customer_money($order['delivery_fee'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Total</span>
                    <strong><?= e(customer_money($order['total'])) ?></strong>
                </div>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Delivery</h2>
                    <p>Address and rider details.</p>
                </div>
            </div>
            <div class="plain-list">
                <p><?= e($order['delivery_address']) ?></p>
                <div class="card-meta">
                    <span>Rider: <?= e($order['rider_name'] ?? 'Not assigned yet') ?></span>
                    <span><?= e($order['vehicle_type'] ?? '') ?></span>
                </div>
                <a class="btn btn-secondary" href="<?= e(app_url('customer/orders.php')) ?>">Back to orders</a>
            </div>
        </section>
    </aside>
</section>
<?php customer_page_end(); ?>
