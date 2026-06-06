<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');
$allowedStatuses = admin_order_statuses();
$status = in_array((string) ($_GET['status'] ?? ''), $allowedStatuses, true) ? (string) $_GET['status'] : '';
$allowedPayments = ['Unpaid', 'Paid', 'Refunded'];
$payment = in_array((string) ($_GET['payment'] ?? ''), $allowedPayments, true) ? (string) $_GET['payment'] : '';

$where = [];
$types = '';
$params = [];

if ($status !== '') {
    $where[] = 'o.order_status = ?';
    $types .= 's';
    $params[] = $status;
}

if ($payment !== '') {
    $where[] = 'o.payment_status = ?';
    $types .= 's';
    $params[] = $payment;
}

$whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
$orders = admin_fetch_all(
    "SELECT o.*, cu.full_name AS customer_name, mu.full_name AS merchant_name, s.store_name, ru.full_name AS rider_name
     FROM orders o
     INNER JOIN customers c ON c.id = o.customer_id
     INNER JOIN users cu ON cu.id = c.user_id
     INNER JOIN merchants m ON m.id = o.merchant_id
     INNER JOIN users mu ON mu.id = m.user_id
     INNER JOIN stores s ON s.id = o.store_id
     LEFT JOIN riders r ON r.id = o.rider_id
     LEFT JOIN users ru ON ru.id = r.user_id
     {$whereSql}
     ORDER BY o.created_at DESC
     LIMIT 150",
    $types,
    $params
);

$statusCounts = [];
foreach ($allowedStatuses as $orderStatus) {
    $statusCounts[$orderStatus] = 0;
}

$statusRows = admin_fetch_all('SELECT order_status, COUNT(*) AS total FROM orders GROUP BY order_status');
foreach ($statusRows as $row) {
    $key = (string) $row['order_status'];
    if (array_key_exists($key, $statusCounts)) {
        $statusCounts[$key] = (int) $row['total'];
    }
}

admin_page_start('Orders', 'orders', $admin);
?>
<section class="status-strip">
    <?php foreach ($statusCounts as $label => $total): ?>
        <a class="<?= e($status === $label ? 'is-active' : '') ?>" href="<?= e(app_url('admin/orders.php?status=' . urlencode($label))) ?>">
            <span><?= e($label) ?></span>
            <strong><?= e($total) ?></strong>
        </a>
    <?php endforeach; ?>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Order Monitor</h2>
            <p>All customer orders across stores, merchants, and riders.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('admin/orders.php')) ?>">Clear filters</a>
    </div>
    <form method="get" action="<?= e(app_url('admin/orders.php')) ?>" class="filter-bar">
        <label>
            Order status
            <select name="status">
                <option value="">All statuses</option>
                <?php foreach ($allowedStatuses as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Payment status
            <select name="payment">
                <option value="">All payments</option>
                <?php foreach ($allowedPayments as $option): ?>
                    <option value="<?= e($option) ?>" <?= $payment === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            &nbsp;
            <button type="submit" class="btn btn-primary">Apply filter</button>
        </label>
    </form>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Store</th>
                    <th>Rider</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Total</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders === []): ?>
                    <?php admin_table_empty('No orders found for this filter.', 9); ?>
                <?php endif; ?>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><strong><?= e($order['order_code']) ?></strong></td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td>
                            <?= e($order['store_name']) ?><br>
                            <small><?= e($order['merchant_name']) ?></small>
                        </td>
                        <td><?= e($order['rider_name'] ?? 'Unassigned') ?></td>
                        <td><?= admin_status_badge($order['order_status']) ?></td>
                        <td><?= admin_status_badge($order['payment_status']) ?></td>
                        <td><?= e(admin_money($order['total'])) ?></td>
                        <td><?= e(admin_format_datetime($order['created_at'])) ?></td>
                        <td><a class="btn btn-secondary" href="<?= e(app_url('admin/order-details.php?order_id=' . (int) $order['id'])) ?>">Details</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_page_end(); ?>
