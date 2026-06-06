<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/merchant.php';

$context = require_merchant_context();
$merchantId = (int) $context['merchant']['id'];
$storeId = (int) $context['store']['id'];
$orderId = (int) ($_GET['order_id'] ?? 0);
$order = merchant_get_order_for_store($orderId, $merchantId, $storeId);

if ($order === null) {
    set_flash('error', 'Order was not found for your store.');
    redirect_to('merchant/orders.php');
}

$items = merchant_order_items((int) $order['id']);
$statuses = merchant_order_statuses();
$currentStatus = (string) $order['order_status'];
$currentIndex = array_search($currentStatus, $statuses, true);
$nextStatus = merchant_next_order_status($currentStatus);
$canCancel = merchant_can_cancel_order($currentStatus);

merchant_page_start('Order Details', 'orders', $context);
?>
<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow"><?= e($order['order_code']) ?></p>
                    <h2><?= e($order['customer_name']) ?></h2>
                    <p>Placed <?= e(merchant_format_datetime($order['created_at'])) ?></p>
                </div>
                <?= merchant_status_badge($order['order_status']) ?>
            </div>
            <div class="detail-grid">
                <article>
                    <span>Customer email</span>
                    <strong><?= e($order['customer_email']) ?></strong>
                </article>
                <article>
                    <span>Customer phone</span>
                    <strong><?= e($order['customer_phone'] ?? 'N/A') ?></strong>
                </article>
                <article>
                    <span>Delivery address</span>
                    <strong><?= e($order['delivery_address']) ?></strong>
                </article>
                <article>
                    <span>Rider</span>
                    <strong><?= e($order['rider_name'] ?? 'Not assigned') ?></strong>
                </article>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Order Items</h2>
                    <p>Checkout snapshot for this order.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="merchant-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($items === []): ?>
                            <?php merchant_table_empty('No order items found.', 4); ?>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= e($item['product_name']) ?></td>
                                    <td><?= e($item['quantity']) ?></td>
                                    <td><?= e(merchant_money($item['price'])) ?></td>
                                    <td><?= e(merchant_money($item['subtotal'])) ?></td>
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
                    <h2>Status Timeline</h2>
                    <p>Merchant can update only through Ready for Pickup.</p>
                </div>
            </div>
            <div class="order-timeline">
                <?php foreach ($statuses as $index => $status): ?>
                    <?php
                    $isCancelled = $currentStatus === 'Cancelled';
                    $isComplete = !$isCancelled && $currentIndex !== false && $index <= (int) $currentIndex;
                    $isCurrentCancelled = $isCancelled && $status === 'Cancelled';
                    ?>
                    <div class="timeline-step <?= e($isComplete || $isCurrentCancelled ? 'is-complete' : '') ?>">
                        <span class="timeline-dot"><?= e($isComplete || $isCurrentCancelled ? 'ok' : '') ?></span>
                        <div>
                            <strong><?= e($status) ?></strong>
                            <p><?= e($status === $currentStatus ? 'Current status' : 'Waiting') ?></p>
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
                    <h2>Merchant Action</h2>
                    <p>Follow the required order status sequence.</p>
                </div>
            </div>
            <div class="action-panel">
                <?php if ($nextStatus !== null): ?>
                    <form method="post" action="<?= e(app_url('merchant/order-action.php')) ?>" onsubmit="return confirm('Update this order to <?= e($nextStatus) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                        <input type="hidden" name="target_status" value="<?= e($nextStatus) ?>">
                        <button type="submit" class="btn btn-primary">Mark <?= e($nextStatus) ?></button>
                    </form>
                <?php else: ?>
                    <div class="notice notice-warning">No merchant update is available for this status.</div>
                <?php endif; ?>

                <?php if ($canCancel): ?>
                    <form method="post" action="<?= e(app_url('merchant/order-action.php')) ?>" onsubmit="return confirm('Cancel this order?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                        <input type="hidden" name="target_status" value="Cancelled">
                        <button type="submit" class="btn btn-danger">Cancel order</button>
                    </form>
                <?php endif; ?>

                <a class="btn btn-secondary" href="<?= e(app_url('merchant/orders.php?status=' . urlencode($currentStatus))) ?>">Back to queue</a>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Payment</h2>
                    <p><?= e($order['payment_method']) ?></p>
                </div>
                <?= merchant_status_badge($order['payment_status']) ?>
            </div>
            <div class="summary-list">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= e(merchant_money($order['subtotal'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Delivery fee</span>
                    <strong><?= e(merchant_money($order['delivery_fee'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Total</span>
                    <strong><?= e(merchant_money($order['total'])) ?></strong>
                </div>
            </div>
        </section>
    </aside>
</section>
<?php merchant_page_end(); ?>
