<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');

$counts = [
    'Total users' => admin_count('SELECT COUNT(*) AS total FROM users'),
    'Customers' => admin_count("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'"),
    'Merchants' => admin_count("SELECT COUNT(*) AS total FROM users WHERE role = 'merchant'"),
    'Riders' => admin_count("SELECT COUNT(*) AS total FROM users WHERE role = 'rider'"),
    'Pending merchants' => admin_count("SELECT COUNT(*) AS total FROM merchants WHERE approval_status = 'pending'"),
    'Pending riders' => admin_count("SELECT COUNT(*) AS total FROM riders WHERE approval_status = 'pending'"),
    'Stores' => admin_count('SELECT COUNT(*) AS total FROM stores'),
    'Products' => admin_count('SELECT COUNT(*) AS total FROM products'),
    'Orders' => admin_count('SELECT COUNT(*) AS total FROM orders'),
    'Active deliveries' => admin_count("SELECT COUNT(*) AS total FROM orders WHERE order_status = 'Out for Delivery'"),
];

$sales = admin_fetch_one(
    "SELECT
        COALESCE(SUM(CASE WHEN payment_status = 'Paid' THEN total ELSE 0 END), 0) AS paid_total,
        COALESCE(SUM(CASE WHEN payment_status = 'Unpaid' THEN total ELSE 0 END), 0) AS unpaid_total,
        COUNT(CASE WHEN order_status = 'Delivered' THEN 1 END) AS delivered_orders
     FROM orders"
);

$pendingMerchants = admin_fetch_all(
    "SELECT m.id, m.store_name, m.store_category, m.store_address, m.approval_status, m.created_at,
            u.full_name, u.email, u.phone, u.status AS user_status
     FROM merchants m
     INNER JOIN users u ON u.id = m.user_id
     WHERE m.approval_status = 'pending'
     ORDER BY m.created_at DESC
     LIMIT 5"
);

$pendingRiders = admin_fetch_all(
    "SELECT r.id, r.vehicle_type, r.license_number, r.approval_status, r.created_at,
            u.full_name, u.email, u.phone, u.status AS user_status
     FROM riders r
     INNER JOIN users u ON u.id = r.user_id
     WHERE r.approval_status = 'pending'
     ORDER BY r.created_at DESC
     LIMIT 5"
);

$recentOrders = admin_fetch_all(
    "SELECT o.id, o.order_code, o.order_status, o.payment_status, o.total, o.created_at,
            cu.full_name AS customer_name, s.store_name
     FROM orders o
     INNER JOIN customers c ON c.id = o.customer_id
     INNER JOIN users cu ON cu.id = c.user_id
     INNER JOIN stores s ON s.id = o.store_id
     ORDER BY o.created_at DESC
     LIMIT 8"
);

$recentActivity = admin_fetch_all(
    "SELECT al.action, al.description, al.created_at, u.full_name
     FROM activity_logs al
     LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC
     LIMIT 8"
);

$unreadNotifications = admin_count(
    'SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0',
    'i',
    [(int) $admin['id']]
);

admin_page_start('Admin Dashboard', 'dashboard', $admin);
?>
<section class="stat-grid">
    <?php foreach ($counts as $label => $value): ?>
        <article class="stat-card">
            <span><?= e($label) ?></span>
            <strong><?= e($value) ?></strong>
        </article>
    <?php endforeach; ?>
</section>

<section class="summary-grid">
    <article class="summary-card">
        <span>Paid sales</span>
        <strong><?= e(admin_money($sales['paid_total'] ?? 0)) ?></strong>
        <p>Collected and marked paid.</p>
    </article>
    <article class="summary-card">
        <span>Unpaid COD</span>
        <strong><?= e(admin_money($sales['unpaid_total'] ?? 0)) ?></strong>
        <p>Awaiting rider confirmation.</p>
    </article>
    <article class="summary-card">
        <span>Delivered orders</span>
        <strong><?= e($sales['delivered_orders'] ?? 0) ?></strong>
        <p>Completed customer orders.</p>
    </article>
    <article class="summary-card">
        <span>Admin notifications</span>
        <strong><?= e($unreadNotifications) ?></strong>
        <p>Unread messages for this admin.</p>
    </article>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Recent Orders</h2>
            <p>Latest customer orders across all stores.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('admin/orders.php')) ?>">Open monitor</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Store</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Total</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentOrders === []): ?>
                    <?php admin_table_empty('No customer orders yet.', 7); ?>
                <?php endif; ?>
                <?php foreach ($recentOrders as $order): ?>
                    <tr>
                        <td><a href="<?= e(app_url('admin/order-details.php?order_id=' . (int) $order['id'])) ?>"><strong><?= e($order['order_code']) ?></strong></a></td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td><?= e($order['store_name']) ?></td>
                        <td><?= admin_status_badge($order['order_status']) ?></td>
                        <td><?= admin_status_badge($order['payment_status']) ?></td>
                        <td><?= e(admin_money($order['total'])) ?></td>
                        <td><?= e(admin_format_datetime($order['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Pending Merchants</h2>
            <p>Latest merchant applications waiting for a decision.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('admin/merchants.php?status=pending')) ?>">View all</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Store</th>
                    <th>Owner</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pendingMerchants === []): ?>
                    <?php admin_table_empty('No pending merchant applications.', 5); ?>
                <?php endif; ?>
                <?php foreach ($pendingMerchants as $merchant): ?>
                    <tr>
                        <td>
                            <strong><?= e($merchant['store_name']) ?></strong><br>
                            <small><?= e($merchant['store_category'] ?? 'Uncategorized') ?></small>
                        </td>
                        <td>
                            <?= e($merchant['full_name']) ?><br>
                            <small><?= e($merchant['email']) ?></small>
                        </td>
                        <td><?= admin_status_badge($merchant['approval_status']) ?></td>
                        <td><?= e(admin_format_datetime($merchant['created_at'])) ?></td>
                        <td><?php admin_render_approval_actions('merchant', (int) $merchant['id'], (string) $merchant['approval_status'], 'admin/dashboard.php'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Recent Activity</h2>
            <p>Admin decisions and system events recorded in activity logs.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('admin/reports.php')) ?>">View reports</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Action</th>
                    <th>Description</th>
                    <th>By</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentActivity === []): ?>
                    <?php admin_table_empty('No activity logs yet.', 4); ?>
                <?php endif; ?>
                <?php foreach ($recentActivity as $activity): ?>
                    <tr>
                        <td><strong><?= e($activity['action']) ?></strong></td>
                        <td><?= e($activity['description'] ?? 'N/A') ?></td>
                        <td><?= e($activity['full_name'] ?? 'System') ?></td>
                        <td><?= e(admin_format_datetime($activity['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Pending Riders</h2>
            <p>Latest rider applications waiting for a decision.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('admin/riders.php?status=pending')) ?>">View all</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Applicant</th>
                    <th>Vehicle</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pendingRiders === []): ?>
                    <?php admin_table_empty('No pending rider applications.', 5); ?>
                <?php endif; ?>
                <?php foreach ($pendingRiders as $rider): ?>
                    <tr>
                        <td>
                            <strong><?= e($rider['full_name']) ?></strong><br>
                            <small><?= e($rider['email']) ?></small>
                        </td>
                        <td>
                            <?= e($rider['vehicle_type'] ?? 'N/A') ?><br>
                            <small><?= e($rider['license_number'] ?? 'No license number') ?></small>
                        </td>
                        <td><?= admin_status_badge($rider['approval_status']) ?></td>
                        <td><?= e(admin_format_datetime($rider['created_at'])) ?></td>
                        <td><?php admin_render_approval_actions('rider', (int) $rider['id'], (string) $rider['approval_status'], 'admin/dashboard.php'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_page_end(); ?>
