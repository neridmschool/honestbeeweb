<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');

$allowedRoles = ['customer', 'merchant', 'rider', 'admin'];
$allowedStatuses = ['approved', 'pending', 'rejected', 'suspended'];
$role = in_array((string) ($_GET['role'] ?? ''), $allowedRoles, true) ? (string) $_GET['role'] : '';
$status = in_array((string) ($_GET['status'] ?? ''), $allowedStatuses, true) ? (string) $_GET['status'] : '';
$search = trim((string) ($_GET['search'] ?? ''));

$conditions = [];
$types = '';
$params = [];

if ($role !== '') {
    $conditions[] = 'role = ?';
    $types .= 's';
    $params[] = $role;
}

if ($status !== '') {
    $conditions[] = 'status = ?';
    $types .= 's';
    $params[] = $status;
}

if ($search !== '') {
    $conditions[] = '(full_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $types .= 'sss';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
$users = admin_fetch_all(
    "SELECT id, full_name, email, phone, role, status, created_at
     FROM users
     {$where}
     ORDER BY created_at DESC
     LIMIT 100",
    $types,
    $params
);

admin_page_start('User Management', 'users', $admin);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>All Users</h2>
            <p>Filter by role or status. Hard deletes are intentionally not available.</p>
        </div>
    </div>
    <form method="get" action="<?= e(app_url('admin/users.php')) ?>" class="filter-bar">
        <label>
            Role
            <select name="role">
                <option value="">All roles</option>
                <?php foreach ($allowedRoles as $option): ?>
                    <option value="<?= e($option) ?>" <?= $role === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Status
            <select name="status">
                <option value="">All statuses</option>
                <?php foreach ($allowedStatuses as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Search
            <input type="search" name="search" value="<?= e($search) ?>" placeholder="Name, email, or phone">
        </label>
        <label>
            &nbsp;
            <button type="submit" class="btn btn-primary">Apply filters</button>
        </label>
    </form>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users === []): ?>
                    <?php admin_table_empty('No users match the current filters.', 8); ?>
                <?php endif; ?>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= e($user['id']) ?></td>
                        <td><strong><?= e($user['full_name']) ?></strong></td>
                        <td><?= e($user['email']) ?></td>
                        <td><?= e($user['phone'] ?? 'N/A') ?></td>
                        <td><?= admin_role_badge((string) $user['role']) ?></td>
                        <td><?= admin_status_badge($user['status']) ?></td>
                        <td><?= e(admin_format_datetime($user['created_at'])) ?></td>
                        <td><?php admin_render_user_status_action($user, $admin); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_page_end(); ?>
