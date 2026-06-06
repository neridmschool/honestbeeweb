<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');
$orderId = (int) ($_GET['order_id'] ?? 0);
$order = admin_order_for_id($orderId);

if ($order === null) {
    set_flash('error', 'Order was not found.');
    redirect_to('admin/orders.php');
}

$items = admin_order_items((int) $order['id']);
$statuses = admin_order_statuses();
$currentStatus = (string) $order['order_status'];
$currentIndex = array_search($currentStatus, $statuses, true);

admin_page_start('Order Details', 'orders', $admin);
?>
<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow"><?= e($order['order_code']) ?></p>
                    <h2><?= e($order['customer_name']) ?></h2>
                    <p>Placed <?= e(admin_format_datetime($order['created_at'])) ?></p>
                </div>
                <?= admin_status_badge($order['order_status']) ?>
            </div>
            <div class="detail-grid">
                <article>
                    <span>Customer</span>
                    <strong><?= e($order['customer_name']) ?></strong>
                    <p><?= e($order['customer_email']) ?></p>
                    <p><?= e($order['customer_phone'] ?? 'No phone') ?></p>
                </article>
                <article>
                    <span>Merchant</span>
                    <strong><?= e($order['merchant_name']) ?></strong>
                    <p><?= e($order['merchant_email']) ?></p>
                </article>
                <article>
                    <span>Store</span>
                    <strong><?= e($order['store_name']) ?></strong>
                    <p><?= e($order['store_address'] ?? 'N/A') ?></p>
                </article>
                <article>
                    <span>Rider</span>
                    <strong><?= e($order['rider_name'] ?? 'Unassigned') ?></strong>
                    <p><?= e($order['vehicle_type'] ?? 'N/A') ?></p>
                    <p><?= e($order['rider_phone'] ?? '') ?></p>
                </article>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Order Items</h2>
                    <p>Checkout snapshot for admin review.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="admin-table">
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
                            <?php admin_table_empty('No order items found.', 4); ?>
                        <?php endif; ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= e($item['product_name']) ?></td>
                                <td><?= e($item['quantity']) ?></td>
                                <td><?= e(admin_money($item['price'])) ?></td>
                                <td><?= e(admin_money($item['subtotal'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Status Timeline</h2>
                    <p>Read-only admin view of the full order flow.</p>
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
                    <h2>Payment</h2>
                    <p><?= e($order['payment_method']) ?></p>
                </div>
                <?= admin_status_badge($order['payment_status']) ?>
            </div>
            <div class="summary-list">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= e(admin_money($order['subtotal'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Delivery fee</span>
                    <strong><?= e(admin_money($order['delivery_fee'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Total</span>
                    <strong><?= e(admin_money($order['total'])) ?></strong>
                </div>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Delivery</h2>
                    <p>Address and completion data.</p>
                </div>
            </div>
            <div class="plain-list">
                <p><?= e($order['delivery_address']) ?></p>
                <p>Delivered: <?= e(admin_format_datetime($order['delivered_at'] ?? null)) ?></p>
                <p>Updated: <?= e(admin_format_datetime($order['updated_at'] ?? null)) ?></p>
                <a class="btn btn-secondary" href="<?= e(app_url('admin/orders.php?status=' . urlencode($currentStatus))) ?>">Back to orders</a>
            </div>
        </section>
    </aside>
</section>
<?php admin_page_end(); ?>
