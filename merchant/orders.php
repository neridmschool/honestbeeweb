<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/merchant.php';

$context = require_merchant_context();
$merchantId = (int) $context['merchant']['id'];
$storeId = (int) $context['store']['id'];
$status = trim((string) ($_GET['status'] ?? ''));
$validStatuses = merchant_order_statuses();

if ($status !== '' && !in_array($status, $validStatuses, true)) {
    $status = '';
}

$counts = merchant_order_counts($merchantId, $storeId);
$totalOrders = array_sum($counts);
$types = 'ii';
$params = [$merchantId, $storeId];
$whereStatus = '';

if ($status !== '') {
    $whereStatus = ' AND o.order_status = ?';
    $types .= 's';
    $params[] = $status;
}

$orders = merchant_fetch_all(
    'SELECT
        o.id,
        o.order_code,
        o.delivery_address,
        o.payment_method,
        o.payment_status,
        o.order_status,
        o.subtotal,
        o.delivery_fee,
        o.total,
        o.created_at,
        c.user_id AS customer_user_id,
        u.full_name AS customer_name,
        u.email AS customer_email
     FROM orders o
     INNER JOIN customers c ON c.id = o.customer_id
     INNER JOIN users u ON u.id = c.user_id
     WHERE o.merchant_id = ? AND o.store_id = ?' . $whereStatus . '
     ORDER BY
        CASE o.order_status
            WHEN "Pending" THEN 1
            WHEN "Accepted" THEN 2
            WHEN "Preparing" THEN 3
            WHEN "Ready for Pickup" THEN 4
            WHEN "Out for Delivery" THEN 5
            WHEN "Delivered" THEN 6
            ELSE 7
        END,
        o.created_at DESC
     LIMIT 150',
    $types,
    $params
);

merchant_page_start('Merchant Orders', 'orders', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Order Queue</h2>
            <p>Manage your own store orders through the required merchant sequence.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('merchant/dashboard.php')) ?>">Dashboard</a>
    </div>

    <nav class="status-tabs" aria-label="Order status filters">
        <a class="<?= e($status === '' ? 'is-active' : '') ?>" href="<?= e(app_url('merchant/orders.php')) ?>">
            All <span><?= e($totalOrders) ?></span>
        </a>
        <?php foreach ($validStatuses as $tabStatus): ?>
            <a class="<?= e($status === $tabStatus ? 'is-active' : '') ?>" href="<?= e(app_url('merchant/orders.php?status=' . urlencode($tabStatus))) ?>">
                <?= e($tabStatus) ?> <span><?= e($counts[$tabStatus] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($orders === []): ?>
        <div class="order-grid">
            <article class="placeholder-card">
                <h3>No orders found</h3>
                <p>Orders from customer checkout will appear here when they belong to your store.</p>
            </article>
        </div>
    <?php else: ?>
        <div class="order-grid">
            <?php foreach ($orders as $order): ?>
                <?php
                $nextStatus = merchant_next_order_status((string) $order['order_status']);
                $canCancel = merchant_can_cancel_order((string) $order['order_status']);
                ?>
                <article class="order-card">
                    <div class="order-card-head">
                        <div>
                            <p class="eyebrow"><?= e($order['order_code']) ?></p>
                            <h3><?= e($order['customer_name']) ?></h3>
                            <p><?= e($order['delivery_address']) ?></p>
                        </div>
                        <?= merchant_status_badge($order['order_status']) ?>
                    </div>

                    <div class="order-meta">
                        <span><?= e(merchant_money($order['total'])) ?></span>
                        <span><?= e($order['payment_method']) ?></span>
                        <?= merchant_status_badge($order['payment_status']) ?>
                    </div>

                    <div class="order-meta">
                        <span><?= e(merchant_format_datetime($order['created_at'])) ?></span>
                        <span><?= e($order['customer_email']) ?></span>
                    </div>

                    <div class="inline-actions">
                        <a class="btn btn-secondary" href="<?= e(app_url('merchant/order-details.php?order_id=' . (int) $order['id'])) ?>">Open details</a>

                        <?php if ($nextStatus !== null): ?>
                            <form method="post" action="<?= e(app_url('merchant/order-action.php')) ?>" onsubmit="return confirm('Update this order to <?= e($nextStatus) ?>?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                                <input type="hidden" name="target_status" value="<?= e($nextStatus) ?>">
                                <button type="submit" class="btn btn-primary">Mark <?= e($nextStatus) ?></button>
                            </form>
                        <?php endif; ?>

                        <?php if ($canCancel): ?>
                            <form method="post" action="<?= e(app_url('merchant/order-action.php')) ?>" onsubmit="return confirm('Cancel this order?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                                <input type="hidden" name="target_status" value="Cancelled">
                                <button type="submit" class="btn btn-danger">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php merchant_page_end(); ?>
