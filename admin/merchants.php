<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');
$allowedStatuses = ['approved', 'pending', 'rejected', 'suspended'];
$status = in_array((string) ($_GET['status'] ?? ''), $allowedStatuses, true) ? (string) $_GET['status'] : '';
$where = $status === '' ? '' : 'WHERE m.approval_status = ?';
$merchants = admin_fetch_all(
    "SELECT m.*, u.full_name, u.email, u.phone, u.status AS user_status,
            (SELECT COUNT(*) FROM stores s WHERE s.merchant_id = m.id) AS store_count
     FROM merchants m
     INNER JOIN users u ON u.id = m.user_id
     {$where}
     ORDER BY m.created_at DESC",
    $status === '' ? '' : 's',
    $status === '' ? [] : [$status]
);

admin_page_start('Merchants', 'merchants', $admin);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Merchant Applications</h2>
            <p>Approve merchants to unlock their dashboard and create or activate their store.</p>
        </div>
    </div>
    <form method="get" action="<?= e(app_url('admin/merchants.php')) ?>" class="filter-bar">
        <label>
            Approval status
            <select name="status">
                <option value="">All statuses</option>
                <?php foreach ($allowedStatuses as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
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
                    <th>Store</th>
                    <th>Owner</th>
                    <th>Address</th>
                    <th>Status</th>
                    <th>Stores</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($merchants === []): ?>
                    <?php admin_table_empty('No merchant applications found.', 7); ?>
                <?php endif; ?>
                <?php foreach ($merchants as $merchant): ?>
                    <tr>
                        <td>
                            <strong><?= e($merchant['store_name']) ?></strong><br>
                            <small><?= e($merchant['store_category'] ?? 'Uncategorized') ?></small>
                        </td>
                        <td>
                            <?= e($merchant['full_name']) ?><br>
                            <small><?= e($merchant['email']) ?></small>
                        </td>
                        <td><?= e($merchant['store_address'] ?? 'N/A') ?></td>
                        <td>
                            <?= admin_status_badge($merchant['approval_status']) ?><br>
                            <small>User: <?= admin_status_badge($merchant['user_status']) ?></small>
                        </td>
                        <td><?= e($merchant['store_count']) ?></td>
                        <td><?= e(admin_format_datetime($merchant['created_at'])) ?></td>
                        <td><?php admin_render_approval_actions('merchant', (int) $merchant['id'], (string) $merchant['approval_status'], 'admin/merchants.php'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_page_end(); ?>
