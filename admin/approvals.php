<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');

$pendingMerchants = admin_fetch_all(
    "SELECT m.id, m.store_name, m.store_category, m.store_address, m.approval_status, m.created_at,
            u.full_name, u.email, u.phone
     FROM merchants m
     INNER JOIN users u ON u.id = m.user_id
     WHERE m.approval_status = 'pending'
     ORDER BY m.created_at ASC"
);

$pendingRiders = admin_fetch_all(
    "SELECT r.id, r.vehicle_type, r.license_number, r.approval_status, r.created_at,
            u.full_name, u.email, u.phone
     FROM riders r
     INNER JOIN users u ON u.id = r.user_id
     WHERE r.approval_status = 'pending'
     ORDER BY r.created_at ASC"
);

$recentApprovals = admin_fetch_all(
    "SELECT a.id, a.role, a.status, a.reason, a.updated_at, u.full_name, u.email, admin.full_name AS admin_name
     FROM approvals a
     INNER JOIN users u ON u.id = a.user_id
     LEFT JOIN users admin ON admin.id = a.admin_id
     ORDER BY a.updated_at DESC
     LIMIT 12"
);

admin_page_start('Approvals', 'approvals', $admin);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Pending Merchant Approvals</h2>
            <p>Approving a merchant updates user status and activates a store record.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Store</th>
                    <th>Owner</th>
                    <th>Address</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pendingMerchants === []): ?>
                    <?php admin_table_empty('No pending merchants.', 5); ?>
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
                        <td><?= e($merchant['store_address'] ?? 'N/A') ?></td>
                        <td><?= e(admin_format_datetime($merchant['created_at'])) ?></td>
                        <td><?php admin_render_approval_actions('merchant', (int) $merchant['id'], (string) $merchant['approval_status'], 'admin/approvals.php'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Pending Rider Approvals</h2>
            <p>Approving a rider updates user status and sets availability to available.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Applicant</th>
                    <th>Vehicle</th>
                    <th>License</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pendingRiders === []): ?>
                    <?php admin_table_empty('No pending riders.', 5); ?>
                <?php endif; ?>
                <?php foreach ($pendingRiders as $rider): ?>
                    <tr>
                        <td>
                            <strong><?= e($rider['full_name']) ?></strong><br>
                            <small><?= e($rider['email']) ?></small>
                        </td>
                        <td><?= e($rider['vehicle_type'] ?? 'N/A') ?></td>
                        <td><?= e($rider['license_number'] ?? 'N/A') ?></td>
                        <td><?= e(admin_format_datetime($rider['created_at'])) ?></td>
                        <td><?php admin_render_approval_actions('rider', (int) $rider['id'], (string) $rider['approval_status'], 'admin/approvals.php'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Recent Approval Records</h2>
            <p>Latest approval decisions and pending application records.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Admin</th>
                    <th>Reason</th>
                    <th>Updated</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentApprovals === []): ?>
                    <?php admin_table_empty('No approval records yet.', 6); ?>
                <?php endif; ?>
                <?php foreach ($recentApprovals as $approval): ?>
                    <tr>
                        <td>
                            <strong><?= e($approval['full_name']) ?></strong><br>
                            <small><?= e($approval['email']) ?></small>
                        </td>
                        <td><?= admin_role_badge((string) $approval['role']) ?></td>
                        <td><?= admin_status_badge($approval['status']) ?></td>
                        <td><?= e($approval['admin_name'] ?? 'N/A') ?></td>
                        <td><?= e($approval['reason'] ?? 'N/A') ?></td>
                        <td><?= e(admin_format_datetime($approval['updated_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_page_end(); ?>
