<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function admin_nav_items(): array
{
    return [
        'dashboard' => ['label' => 'Dashboard', 'href' => 'admin/dashboard.php'],
        'approvals' => ['label' => 'Approvals', 'href' => 'admin/approvals.php'],
        'users' => ['label' => 'Users', 'href' => 'admin/users.php'],
        'merchants' => ['label' => 'Merchants', 'href' => 'admin/merchants.php'],
        'riders' => ['label' => 'Riders', 'href' => 'admin/riders.php'],
        'stores' => ['label' => 'Stores', 'href' => 'admin/stores.php'],
        'products' => ['label' => 'Products', 'href' => 'admin/products.php'],
        'orders' => ['label' => 'Orders', 'href' => 'admin/orders.php'],
        'reports' => ['label' => 'Reports', 'href' => 'admin/reports.php'],
        'notifications' => ['label' => 'Notifications', 'href' => 'admin/notifications.php'],
        'settings' => ['label' => 'Settings', 'href' => 'admin/settings.php'],
    ];
}

function admin_page_start(string $title, string $active, array $user): void
{
    $flashMessages = get_flash_messages();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | Honestbee Admin</title>
        <link rel="stylesheet" href="<?= e(app_url('assets/css/admin.css')) ?>">
    </head>
    <body class="admin-body">
        <div class="admin-shell">
            <aside class="admin-sidebar">
                <a class="admin-brand" href="<?= e(app_url('admin/dashboard.php')) ?>">
                    <span class="brand-mark">hb</span>
                    <span>
                        <strong>Honestbee</strong>
                        <small>Admin</small>
                    </span>
                </a>

                <nav class="admin-nav" aria-label="Admin navigation">
                    <?php foreach (admin_nav_items() as $key => $item): ?>
                        <a class="<?= e($key === $active ? 'is-active' : '') ?>" href="<?= e(app_url($item['href'])) ?>">
                            <?= e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <form method="post" action="<?= e(app_url('logout.php')) ?>" class="logout-form">
                    <?= csrf_field() ?>
                    <button type="submit">Log out</button>
                </form>
            </aside>

            <main class="admin-main">
                <header class="admin-topbar">
                    <div>
                        <p class="eyebrow">Honestbee Web</p>
                        <h1><?= e($title) ?></h1>
                    </div>
                    <div class="admin-user">
                        <span><?= e($user['full_name']) ?></span>
                        <small><?= e($user['email']) ?></small>
                    </div>
                </header>

                <?php foreach ($flashMessages as $message): ?>
                    <div class="<?= e(flash_class((string) $message['type'])) ?>"><?= e($message['message']) ?></div>
                <?php endforeach; ?>
    <?php
}

function admin_page_end(): void
{
    ?>
            </main>
        </div>
    </body>
    </html>
    <?php
}

function admin_bind_params(mysqli_stmt $statement, string $types, array $params): void
{
    if ($types === '') {
        return;
    }

    $references = [$types];

    foreach ($params as $key => $value) {
        $references[] = &$params[$key];
    }

    call_user_func_array([$statement, 'bind_param'], $references);
}

function admin_fetch_all(string $sql, string $types = '', array $params = []): array
{
    $connection = db();
    $statement = $connection->prepare($sql);
    admin_bind_params($statement, $types, $params);
    $statement->execute();
    $result = $statement->get_result();

    return $result->fetch_all(MYSQLI_ASSOC);
}

function admin_fetch_one(string $sql, string $types = '', array $params = []): ?array
{
    $rows = admin_fetch_all($sql, $types, $params);

    return $rows[0] ?? null;
}

function admin_count(string $sql, string $types = '', array $params = []): int
{
    $row = admin_fetch_one($sql, $types, $params);

    return (int) ($row['total'] ?? 0);
}

function admin_status_badge(?string $status): string
{
    $value = $status === null || $status === '' ? 'unknown' : $status;
    $class = strtolower(str_replace(' ', '-', $value));

    return '<span class="status-badge status-' . e($class) . '">' . e($value) . '</span>';
}

function admin_role_badge(string $role): string
{
    return '<span class="role-badge">' . e($role) . '</span>';
}

function admin_format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return 'N/A';
    }

    $timestamp = strtotime($value);

    return $timestamp === false ? $value : date('M j, Y g:i A', $timestamp);
}

function admin_money(float|string|int|null $value): string
{
    return 'PHP ' . number_format((float) ($value ?? 0), 2);
}

function admin_table_empty(string $message, int $columns): void
{
    echo '<tr><td class="empty-cell" colspan="' . e($columns) . '">' . e($message) . '</td></tr>';
}

function admin_order_statuses(): array
{
    return ['Pending', 'Accepted', 'Preparing', 'Ready for Pickup', 'Out for Delivery', 'Delivered', 'Cancelled'];
}

function admin_order_for_id(int $orderId): ?array
{
    return admin_fetch_one(
        'SELECT
            o.*,
            cu.full_name AS customer_name,
            cu.email AS customer_email,
            cu.phone AS customer_phone,
            mu.full_name AS merchant_name,
            mu.email AS merchant_email,
            s.store_name,
            s.address AS store_address,
            r.vehicle_type,
            ru.full_name AS rider_name,
            ru.email AS rider_email,
            ru.phone AS rider_phone
         FROM orders o
         INNER JOIN customers c ON c.id = o.customer_id
         INNER JOIN users cu ON cu.id = c.user_id
         INNER JOIN merchants m ON m.id = o.merchant_id
         INNER JOIN users mu ON mu.id = m.user_id
         INNER JOIN stores s ON s.id = o.store_id
         LEFT JOIN riders r ON r.id = o.rider_id
         LEFT JOIN users ru ON ru.id = r.user_id
         WHERE o.id = ?
         LIMIT 1',
        'i',
        [$orderId]
    );
}

function admin_order_items(int $orderId): array
{
    return admin_fetch_all(
        'SELECT product_name, quantity, price, subtotal
         FROM order_items
         WHERE order_id = ?
         ORDER BY id ASC',
        'i',
        [$orderId]
    );
}

function admin_log_activity(mysqli $connection, int $adminId, string $action, string $description): void
{
    $statement = $connection->prepare(
        'INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)'
    );
    $statement->bind_param('iss', $adminId, $action, $description);
    $statement->execute();
}

function admin_sync_approval_record(
    mysqli $connection,
    int $userId,
    string $role,
    string $status,
    int $adminId,
    ?string $reason
): void {
    $select = $connection->prepare(
        'SELECT id FROM approvals WHERE user_id = ? AND role = ? ORDER BY id DESC LIMIT 1 FOR UPDATE'
    );
    $select->bind_param('is', $userId, $role);
    $select->execute();
    $approval = $select->get_result()->fetch_assoc();

    if (is_array($approval)) {
        $approvalId = (int) $approval['id'];
        $update = $connection->prepare(
            'UPDATE approvals SET status = ?, admin_id = ?, reason = ? WHERE id = ?'
        );
        $update->bind_param('sisi', $status, $adminId, $reason, $approvalId);
        $update->execute();
        return;
    }

    $insert = $connection->prepare(
        'INSERT INTO approvals (user_id, role, status, admin_id, reason) VALUES (?, ?, ?, ?, ?)'
    );
    $insert->bind_param('issis', $userId, $role, $status, $adminId, $reason);
    $insert->execute();
}

function admin_ensure_store_for_merchant(mysqli $connection, array $merchant): void
{
    $merchantId = (int) $merchant['id'];
    $storeName = (string) $merchant['store_name'];
    $category = $merchant['store_category'];
    $address = $merchant['store_address'];
    $openingTime = $merchant['opening_time'];
    $closingTime = $merchant['closing_time'];

    $select = $connection->prepare(
        'SELECT id FROM stores WHERE merchant_id = ? ORDER BY id ASC LIMIT 1 FOR UPDATE'
    );
    $select->bind_param('i', $merchantId);
    $select->execute();
    $store = $select->get_result()->fetch_assoc();

    if (is_array($store)) {
        $storeId = (int) $store['id'];
        $update = $connection->prepare(
            'UPDATE stores
             SET store_name = ?, category = ?, address = ?, opening_time = ?, closing_time = ?, status = ?
             WHERE id = ?'
        );
        $status = 'open';
        $update->bind_param('ssssssi', $storeName, $category, $address, $openingTime, $closingTime, $status, $storeId);
        $update->execute();
        return;
    }

    $insert = $connection->prepare(
        'INSERT INTO stores (merchant_id, store_name, category, address, opening_time, closing_time, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $status = 'open';
    $insert->bind_param('issssss', $merchantId, $storeName, $category, $address, $openingTime, $closingTime, $status);
    $insert->execute();
}

function admin_get_merchant_for_update(mysqli $connection, int $merchantId): ?array
{
    $statement = $connection->prepare(
        'SELECT m.*, u.full_name, u.email
         FROM merchants m
         INNER JOIN users u ON u.id = m.user_id
         WHERE m.id = ? AND u.role = ?
         LIMIT 1
         FOR UPDATE'
    );
    $role = 'merchant';
    $statement->bind_param('is', $merchantId, $role);
    $statement->execute();
    $merchant = $statement->get_result()->fetch_assoc();

    return is_array($merchant) ? $merchant : null;
}

function admin_get_rider_for_update(mysqli $connection, int $riderId): ?array
{
    $statement = $connection->prepare(
        'SELECT r.*, u.full_name, u.email
         FROM riders r
         INNER JOIN users u ON u.id = r.user_id
         WHERE r.id = ? AND u.role = ?
         LIMIT 1
         FOR UPDATE'
    );
    $role = 'rider';
    $statement->bind_param('is', $riderId, $role);
    $statement->execute();
    $rider = $statement->get_result()->fetch_assoc();

    return is_array($rider) ? $rider : null;
}

function admin_approve_merchant(int $merchantId, int $adminId): void
{
    $connection = db();
    $connection->begin_transaction();

    try {
        $merchant = admin_get_merchant_for_update($connection, $merchantId);

        if ($merchant === null) {
            throw new RuntimeException('Merchant application was not found.');
        }

        $approved = 'approved';
        $userId = (int) $merchant['user_id'];

        $userUpdate = $connection->prepare('UPDATE users SET status = ? WHERE id = ?');
        $userUpdate->bind_param('si', $approved, $userId);
        $userUpdate->execute();

        $merchantUpdate = $connection->prepare('UPDATE merchants SET approval_status = ? WHERE id = ?');
        $merchantUpdate->bind_param('si', $approved, $merchantId);
        $merchantUpdate->execute();

        admin_sync_approval_record($connection, $userId, 'merchant', $approved, $adminId, null);
        admin_ensure_store_for_merchant($connection, $merchant);
        admin_log_activity($connection, $adminId, 'Approved merchant', 'Approved merchant application for ' . $merchant['store_name']);
        create_notification(
            $connection,
            $userId,
            'Merchant application approved',
            'Your merchant application for ' . $merchant['store_name'] . ' was approved. You can now manage your store.',
            'approval_result'
        );

        $connection->commit();
        set_flash('success', 'Merchant approved and store activated.');
    } catch (Throwable $exception) {
        $connection->rollback();
        set_flash('error', $exception->getMessage());
    }
}

function admin_reject_merchant(int $merchantId, int $adminId, string $reason): void
{
    $connection = db();
    $connection->begin_transaction();

    try {
        $merchant = admin_get_merchant_for_update($connection, $merchantId);

        if ($merchant === null) {
            throw new RuntimeException('Merchant application was not found.');
        }

        $rejected = 'rejected';
        $suspended = 'suspended';
        $userId = (int) $merchant['user_id'];
        $reason = trim($reason) === '' ? 'Rejected by admin.' : trim($reason);

        $userUpdate = $connection->prepare('UPDATE users SET status = ? WHERE id = ?');
        $userUpdate->bind_param('si', $rejected, $userId);
        $userUpdate->execute();

        $merchantUpdate = $connection->prepare('UPDATE merchants SET approval_status = ? WHERE id = ?');
        $merchantUpdate->bind_param('si', $rejected, $merchantId);
        $merchantUpdate->execute();

        $storeUpdate = $connection->prepare('UPDATE stores SET status = ? WHERE merchant_id = ?');
        $storeUpdate->bind_param('si', $suspended, $merchantId);
        $storeUpdate->execute();

        admin_sync_approval_record($connection, $userId, 'merchant', $rejected, $adminId, $reason);
        admin_log_activity($connection, $adminId, 'Rejected merchant', 'Rejected merchant application for ' . $merchant['store_name']);
        create_notification(
            $connection,
            $userId,
            'Merchant application rejected',
            'Your merchant application for ' . $merchant['store_name'] . ' was rejected. Reason: ' . $reason,
            'approval_result'
        );

        $connection->commit();
        set_flash('success', 'Merchant rejected.');
    } catch (Throwable $exception) {
        $connection->rollback();
        set_flash('error', $exception->getMessage());
    }
}

function admin_approve_rider(int $riderId, int $adminId): void
{
    $connection = db();
    $connection->begin_transaction();

    try {
        $rider = admin_get_rider_for_update($connection, $riderId);

        if ($rider === null) {
            throw new RuntimeException('Rider application was not found.');
        }

        $approved = 'approved';
        $available = 'available';
        $userId = (int) $rider['user_id'];

        $userUpdate = $connection->prepare('UPDATE users SET status = ? WHERE id = ?');
        $userUpdate->bind_param('si', $approved, $userId);
        $userUpdate->execute();

        $riderUpdate = $connection->prepare('UPDATE riders SET approval_status = ?, availability_status = ? WHERE id = ?');
        $riderUpdate->bind_param('ssi', $approved, $available, $riderId);
        $riderUpdate->execute();

        admin_sync_approval_record($connection, $userId, 'rider', $approved, $adminId, null);
        admin_log_activity($connection, $adminId, 'Approved rider', 'Approved rider application for ' . $rider['full_name']);
        create_notification(
            $connection,
            $userId,
            'Rider application approved',
            'Your rider application was approved. You can now accept available deliveries.',
            'approval_result'
        );

        $connection->commit();
        set_flash('success', 'Rider approved.');
    } catch (Throwable $exception) {
        $connection->rollback();
        set_flash('error', $exception->getMessage());
    }
}

function admin_reject_rider(int $riderId, int $adminId, string $reason): void
{
    $connection = db();
    $connection->begin_transaction();

    try {
        $rider = admin_get_rider_for_update($connection, $riderId);

        if ($rider === null) {
            throw new RuntimeException('Rider application was not found.');
        }

        $rejected = 'rejected';
        $unavailable = 'unavailable';
        $userId = (int) $rider['user_id'];
        $reason = trim($reason) === '' ? 'Rejected by admin.' : trim($reason);

        $userUpdate = $connection->prepare('UPDATE users SET status = ? WHERE id = ?');
        $userUpdate->bind_param('si', $rejected, $userId);
        $userUpdate->execute();

        $riderUpdate = $connection->prepare('UPDATE riders SET approval_status = ?, availability_status = ? WHERE id = ?');
        $riderUpdate->bind_param('ssi', $rejected, $unavailable, $riderId);
        $riderUpdate->execute();

        admin_sync_approval_record($connection, $userId, 'rider', $rejected, $adminId, $reason);
        admin_log_activity($connection, $adminId, 'Rejected rider', 'Rejected rider application for ' . $rider['full_name']);
        create_notification(
            $connection,
            $userId,
            'Rider application rejected',
            'Your rider application was rejected. Reason: ' . $reason,
            'approval_result'
        );

        $connection->commit();
        set_flash('success', 'Rider rejected.');
    } catch (Throwable $exception) {
        $connection->rollback();
        set_flash('error', $exception->getMessage());
    }
}

function admin_handle_approval_post(array $admin): void
{
    if (!is_post_request()) {
        return;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to('admin/approvals.php');
    }

    $type = post_string('type');
    $action = post_string('action');
    $id = (int) post_string('id');
    $reason = post_string('reason');
    $adminId = (int) $admin['id'];

    if ($id <= 0 || !in_array($type, ['merchant', 'rider'], true) || !in_array($action, ['approve', 'reject'], true)) {
        set_flash('error', 'Invalid approval request.');
        redirect_to('admin/approvals.php');
    }

    if ($type === 'merchant' && $action === 'approve') {
        admin_approve_merchant($id, $adminId);
    } elseif ($type === 'merchant') {
        admin_reject_merchant($id, $adminId, $reason);
    } elseif ($action === 'approve') {
        admin_approve_rider($id, $adminId);
    } else {
        admin_reject_rider($id, $adminId, $reason);
    }

    $returnTo = post_string('return_to');
    $allowedReturns = ['admin/approvals.php', 'admin/merchants.php', 'admin/riders.php', 'admin/dashboard.php'];
    redirect_to(in_array($returnTo, $allowedReturns, true) ? $returnTo : 'admin/approvals.php');
}

function admin_get_user_for_update(mysqli $connection, int $userId): ?array
{
    $statement = $connection->prepare(
        'SELECT id, full_name, email, role, status FROM users WHERE id = ? LIMIT 1 FOR UPDATE'
    );
    $statement->bind_param('i', $userId);
    $statement->execute();
    $user = $statement->get_result()->fetch_assoc();

    return is_array($user) ? $user : null;
}

function admin_suspend_user(int $targetUserId, int $adminId): void
{
    $connection = db();
    $connection->begin_transaction();

    try {
        if ($targetUserId === $adminId) {
            throw new RuntimeException('You cannot suspend your own account.');
        }

        $target = admin_get_user_for_update($connection, $targetUserId);

        if ($target === null) {
            throw new RuntimeException('User was not found.');
        }

        if ((string) $target['role'] === 'admin') {
            throw new RuntimeException('Admin accounts cannot be suspended from this page.');
        }

        $suspended = 'suspended';
        $unavailable = 'unavailable';

        $userUpdate = $connection->prepare('UPDATE users SET status = ? WHERE id = ?');
        $userUpdate->bind_param('si', $suspended, $targetUserId);
        $userUpdate->execute();

        if ((string) $target['role'] === 'merchant') {
            $merchantUpdate = $connection->prepare('UPDATE merchants SET approval_status = ? WHERE user_id = ?');
            $merchantUpdate->bind_param('si', $suspended, $targetUserId);
            $merchantUpdate->execute();

            $storeUpdate = $connection->prepare(
                'UPDATE stores s
                 INNER JOIN merchants m ON m.id = s.merchant_id
                 SET s.status = ?
                 WHERE m.user_id = ?'
            );
            $storeUpdate->bind_param('si', $suspended, $targetUserId);
            $storeUpdate->execute();
        }

        if ((string) $target['role'] === 'rider') {
            $riderUpdate = $connection->prepare(
                'UPDATE riders SET approval_status = ?, availability_status = ? WHERE user_id = ?'
            );
            $riderUpdate->bind_param('ssi', $suspended, $unavailable, $targetUserId);
            $riderUpdate->execute();
        }

        admin_log_activity($connection, $adminId, 'Suspended user', 'Suspended account for ' . $target['email']);
        $connection->commit();
        set_flash('success', 'User suspended.');
    } catch (Throwable $exception) {
        $connection->rollback();
        set_flash('error', $exception->getMessage());
    }
}

function admin_reactivate_user(int $targetUserId, int $adminId): void
{
    $connection = db();
    $connection->begin_transaction();

    try {
        if ($targetUserId === $adminId) {
            throw new RuntimeException('Your account is already active.');
        }

        $target = admin_get_user_for_update($connection, $targetUserId);

        if ($target === null) {
            throw new RuntimeException('User was not found.');
        }

        if ((string) $target['role'] === 'admin') {
            throw new RuntimeException('Admin accounts cannot be reactivated from this page.');
        }

        $approved = 'approved';
        $available = 'available';
        $open = 'open';

        if ((string) $target['role'] === 'merchant') {
            $merchant = admin_fetch_one(
                'SELECT id, approval_status FROM merchants WHERE user_id = ? LIMIT 1 FOR UPDATE',
                'i',
                [$targetUserId]
            );

            if ($merchant === null || (string) $merchant['approval_status'] !== 'suspended') {
                throw new RuntimeException('Use the merchant approval page for this account.');
            }

            $merchantId = (int) $merchant['id'];
            $merchantUpdate = $connection->prepare('UPDATE merchants SET approval_status = ? WHERE id = ?');
            $merchantUpdate->bind_param('si', $approved, $merchantId);
            $merchantUpdate->execute();

            $storeUpdate = $connection->prepare('UPDATE stores SET status = ? WHERE merchant_id = ?');
            $storeUpdate->bind_param('si', $open, $merchantId);
            $storeUpdate->execute();
        }

        if ((string) $target['role'] === 'rider') {
            $rider = admin_fetch_one(
                'SELECT id, approval_status FROM riders WHERE user_id = ? LIMIT 1 FOR UPDATE',
                'i',
                [$targetUserId]
            );

            if ($rider === null || (string) $rider['approval_status'] !== 'suspended') {
                throw new RuntimeException('Use the rider approval page for this account.');
            }

            $riderId = (int) $rider['id'];
            $riderUpdate = $connection->prepare(
                'UPDATE riders SET approval_status = ?, availability_status = ? WHERE id = ?'
            );
            $riderUpdate->bind_param('ssi', $approved, $available, $riderId);
            $riderUpdate->execute();
        }

        $userUpdate = $connection->prepare('UPDATE users SET status = ? WHERE id = ?');
        $userUpdate->bind_param('si', $approved, $targetUserId);
        $userUpdate->execute();

        admin_log_activity($connection, $adminId, 'Reactivated user', 'Reactivated account for ' . $target['email']);
        $connection->commit();
        set_flash('success', 'User reactivated.');
    } catch (Throwable $exception) {
        $connection->rollback();
        set_flash('error', $exception->getMessage());
    }
}

function admin_handle_user_status_post(array $admin): void
{
    if (!is_post_request()) {
        return;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to('admin/users.php');
    }

    $targetUserId = (int) post_string('user_id');
    $action = post_string('action');

    if ($targetUserId <= 0 || !in_array($action, ['suspend', 'reactivate'], true)) {
        set_flash('error', 'Invalid user status request.');
        redirect_to('admin/users.php');
    }

    if ($action === 'suspend') {
        admin_suspend_user($targetUserId, (int) $admin['id']);
    } else {
        admin_reactivate_user($targetUserId, (int) $admin['id']);
    }

    redirect_to('admin/users.php');
}

function admin_render_user_status_action(array $row, array $admin): void
{
    $userId = (int) $row['id'];
    $role = (string) $row['role'];
    $status = (string) $row['status'];

    if ($userId === (int) $admin['id'] || $role === 'admin') {
        echo '<span class="muted-text">No action</span>';
        return;
    }

    if ($status === 'approved') {
        ?>
        <form method="post" action="<?= e(app_url('admin/user-action.php')) ?>" class="inline-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= e($userId) ?>">
            <input type="hidden" name="action" value="suspend">
            <button type="submit" class="btn btn-danger">Suspend</button>
        </form>
        <?php
        return;
    }

    if ($status === 'suspended') {
        ?>
        <form method="post" action="<?= e(app_url('admin/user-action.php')) ?>" class="inline-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= e($userId) ?>">
            <input type="hidden" name="action" value="reactivate">
            <button type="submit" class="btn btn-primary">Reactivate</button>
        </form>
        <?php
        return;
    }

    echo '<span class="muted-text">Use approval page</span>';
}

function admin_render_approval_actions(string $type, int $id, string $currentStatus, string $returnTo): void
{
    $canApprove = $currentStatus !== 'approved';
    $canReject = $currentStatus !== 'rejected';
    ?>
    <div class="action-stack">
        <?php if ($canApprove): ?>
            <form method="post" action="<?= e(app_url('admin/approval-action.php')) ?>" class="approval-form">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="<?= e($type) ?>">
                <input type="hidden" name="id" value="<?= e($id) ?>">
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                <button type="submit" class="btn btn-primary">Approve</button>
            </form>
        <?php endif; ?>

        <?php if ($canReject): ?>
            <form method="post" action="<?= e(app_url('admin/approval-action.php')) ?>" class="approval-form">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="<?= e($type) ?>">
                <input type="hidden" name="id" value="<?= e($id) ?>">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                <textarea name="reason" rows="2" placeholder="Rejection reason"></textarea>
                <button type="submit" class="btn btn-danger">Reject</button>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
