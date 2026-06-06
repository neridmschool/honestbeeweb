<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');

$sales = admin_fetch_one(
    "SELECT
        COUNT(*) AS total_orders,
        COUNT(CASE WHEN order_status = 'Delivered' THEN 1 END) AS delivered_orders,
        COUNT(CASE WHEN payment_status = 'Paid' THEN 1 END) AS paid_orders,
        COALESCE(SUM(total), 0) AS gross_total,
        COALESCE(SUM(CASE WHEN payment_status = 'Paid' THEN total ELSE 0 END), 0) AS paid_total,
        COALESCE(SUM(CASE WHEN payment_status = 'Unpaid' THEN total ELSE 0 END), 0) AS unpaid_total
     FROM orders"
);

$orderStatusRows = admin_fetch_all(
    "SELECT order_status, COUNT(*) AS total
     FROM orders
     GROUP BY order_status
     ORDER BY FIELD(order_status, 'Pending', 'Accepted', 'Preparing', 'Ready for Pickup', 'Out for Delivery', 'Delivered', 'Cancelled')"
);

$userRoleRows = admin_fetch_all(
    'SELECT role, COUNT(*) AS total
     FROM users
     GROUP BY role
     ORDER BY FIELD(role, "customer", "merchant", "rider", "admin")'
);

$approvalRows = admin_fetch_all(
    "SELECT role, status, COUNT(*) AS total
     FROM approvals
     GROUP BY role, status
     ORDER BY role ASC, FIELD(status, 'pending', 'approved', 'rejected')"
);

$topStores = admin_fetch_all(
    "SELECT
        s.store_name,
        u.full_name AS merchant_name,
        COUNT(o.id) AS order_count,
        COALESCE(SUM(CASE WHEN o.payment_status = 'Paid' THEN o.total ELSE 0 END), 0) AS paid_sales
     FROM stores s
     INNER JOIN merchants m ON m.id = s.merchant_id
     INNER JOIN users u ON u.id = m.user_id
     LEFT JOIN orders o ON o.store_id = s.id
     GROUP BY s.id, s.store_name, u.full_name
     ORDER BY paid_sales DESC, order_count DESC
     LIMIT 8"
);

$topProducts = admin_fetch_all(
    "SELECT
        oi.product_name,
        s.store_name,
        COALESCE(SUM(oi.quantity), 0) AS sold_quantity,
        COALESCE(SUM(oi.subtotal), 0) AS sold_total
     FROM order_items oi
     INNER JOIN products p ON p.id = oi.product_id
     INNER JOIN stores s ON s.id = p.store_id
     GROUP BY oi.product_id, oi.product_name, s.store_name
     ORDER BY sold_quantity DESC, sold_total DESC
     LIMIT 8"
);

$recentActivity = admin_fetch_all(
    "SELECT al.action, al.description, al.created_at, u.full_name
     FROM activity_logs al
     LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC
     LIMIT 12"
);

admin_page_start('Reports', 'reports', $admin);
?>
<section class="summary-grid">
    <article class="summary-card">
        <span>Gross order value</span>
        <strong><?= e(admin_money($sales['gross_total'] ?? 0)) ?></strong>
        <p>All orders, including unpaid COD.</p>
    </article>
    <article class="summary-card">
        <span>Paid sales</span>
        <strong><?= e(admin_money($sales['paid_total'] ?? 0)) ?></strong>
        <p>Confirmed paid orders.</p>
    </article>
    <article class="summary-card">
        <span>Unpaid COD</span>
        <strong><?= e(admin_money($sales['unpaid_total'] ?? 0)) ?></strong>
        <p>Orders awaiting COD confirmation.</p>
    </article>
    <article class="summary-card">
        <span>Delivered orders</span>
        <strong><?= e($sales['delivered_orders'] ?? 0) ?></strong>
        <p>Completed deliveries.</p>
    </article>
</section>

<section class="report-grid">
    <article class="panel-card">
        <div class="panel-heading">
            <div>
                <h2>Orders by Status</h2>
                <p>Full lifecycle distribution.</p>
            </div>
        </div>
        <div class="metric-list">
            <?php if ($orderStatusRows === []): ?>
                <p class="empty-state">No orders yet.</p>
            <?php endif; ?>
            <?php foreach ($orderStatusRows as $row): ?>
                <div class="metric-row">
                    <?= admin_status_badge($row['order_status']) ?>
                    <strong><?= e($row['total']) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </article>

    <article class="panel-card">
        <div class="panel-heading">
            <div>
                <h2>Users by Role</h2>
                <p>Registered account mix.</p>
            </div>
        </div>
        <div class="metric-list">
            <?php if ($userRoleRows === []): ?>
                <p class="empty-state">No users yet.</p>
            <?php endif; ?>
            <?php foreach ($userRoleRows as $row): ?>
                <div class="metric-row">
                    <?= admin_role_badge((string) $row['role']) ?>
                    <strong><?= e($row['total']) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </article>

    <article class="panel-card">
        <div class="panel-heading">
            <div>
                <h2>Approval Counts</h2>
                <p>Merchant and rider application outcomes.</p>
            </div>
        </div>
        <div class="metric-list">
            <?php if ($approvalRows === []): ?>
                <p class="empty-state">No approval records yet.</p>
            <?php endif; ?>
            <?php foreach ($approvalRows as $row): ?>
                <div class="metric-row">
                    <span><?= admin_role_badge((string) $row['role']) ?> <?= admin_status_badge($row['status']) ?></span>
                    <strong><?= e($row['total']) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </article>
</section>

<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Top Stores</h2>
                    <p>Ranked by paid sales, then order count.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Store</th>
                            <th>Merchant</th>
                            <th>Orders</th>
                            <th>Paid Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($topStores === []): ?>
                            <?php admin_table_empty('No store sales yet.', 4); ?>
                        <?php endif; ?>
                        <?php foreach ($topStores as $store): ?>
                            <tr>
                                <td><strong><?= e($store['store_name']) ?></strong></td>
                                <td><?= e($store['merchant_name']) ?></td>
                                <td><?= e($store['order_count']) ?></td>
                                <td><?= e(admin_money($store['paid_sales'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Top Products</h2>
                    <p>Ranked by sold quantity and item revenue.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Store</th>
                            <th>Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($topProducts === []): ?>
                            <?php admin_table_empty('No product sales yet.', 4); ?>
                        <?php endif; ?>
                        <?php foreach ($topProducts as $product): ?>
                            <tr>
                                <td><strong><?= e($product['product_name']) ?></strong></td>
                                <td><?= e($product['store_name']) ?></td>
                                <td><?= e($product['sold_quantity']) ?></td>
                                <td><?= e(admin_money($product['sold_total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <aside>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Recent Activity</h2>
                    <p>Latest admin-monitored events.</p>
                </div>
            </div>
            <div class="metric-list">
                <?php if ($recentActivity === []): ?>
                    <p class="empty-state">No activity logs yet.</p>
                <?php endif; ?>
                <?php foreach ($recentActivity as $activity): ?>
                    <article class="activity-item">
                        <strong><?= e($activity['action']) ?></strong>
                        <p><?= e($activity['description'] ?? 'N/A') ?></p>
                        <span><?= e($activity['full_name'] ?? 'System') ?> - <?= e(admin_format_datetime($activity['created_at'])) ?></span>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </aside>
</section>
<?php admin_page_end(); ?>
