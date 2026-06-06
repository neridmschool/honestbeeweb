<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');
$allowedStatuses = ['approved', 'pending', 'rejected', 'suspended'];
$status = in_array((string) ($_GET['status'] ?? ''), $allowedStatuses, true) ? (string) $_GET['status'] : '';
$where = $status === '' ? '' : 'WHERE r.approval_status = ?';
$riders = admin_fetch_all(
    "SELECT r.*, u.full_name, u.email, u.phone, u.status AS user_status
     FROM riders r
     INNER JOIN users u ON u.id = r.user_id
     {$where}
     ORDER BY r.created_at DESC",
    $status === '' ? '' : 's',
    $status === '' ? [] : [$status]
);

admin_page_start('Riders', 'riders', $admin);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Rider Applications</h2>
            <p>Approve riders to unlock their dashboard. Rejected riders remain blocked.</p>
        </div>
    </div>
    <form method="get" action="<?= e(app_url('admin/riders.php')) ?>" class="filter-bar">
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
                    <th>Applicant</th>
                    <th>Vehicle</th>
                    <th>License</th>
                    <th>Availability</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($riders === []): ?>
                    <?php admin_table_empty('No rider applications found.', 7); ?>
                <?php endif; ?>
                <?php foreach ($riders as $rider): ?>
                    <tr>
                        <td>
                            <strong><?= e($rider['full_name']) ?></strong><br>
                            <small><?= e($rider['email']) ?></small>
                        </td>
                        <td><?= e($rider['vehicle_type'] ?? 'N/A') ?></td>
                        <td><?= e($rider['license_number'] ?? 'N/A') ?></td>
                        <td><?= admin_status_badge($rider['availability_status']) ?></td>
                        <td>
                            <?= admin_status_badge($rider['approval_status']) ?><br>
                            <small>User: <?= admin_status_badge($rider['user_status']) ?></small>
                        </td>
                        <td><?= e(admin_format_datetime($rider['created_at'])) ?></td>
                        <td><?php admin_render_approval_actions('rider', (int) $rider['id'], (string) $rider['approval_status'], 'admin/riders.php'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_page_end(); ?>
