<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function rider_nav_items(): array
{
    return [
        'dashboard' => ['label' => 'Dashboard', 'href' => 'rider/dashboard.php'],
        'deliveries' => ['label' => 'Deliveries', 'href' => 'rider/deliveries.php'],
        'active' => ['label' => 'Active Trip', 'href' => 'rider/active-trip.php'],
        'history' => ['label' => 'History', 'href' => 'rider/history.php'],
        'profile' => ['label' => 'Profile', 'href' => 'rider/profile.php'],
        'notifications' => ['label' => 'Notifications', 'href' => 'rider/notifications.php'],
    ];
}

function rider_bind_params(mysqli_stmt $statement, string $types, array $params): void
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

function rider_fetch_all(string $sql, string $types = '', array $params = []): array
{
    $connection = db();
    $statement = $connection->prepare($sql);
    rider_bind_params($statement, $types, $params);
    $statement->execute();
    $result = $statement->get_result();

    return $result->fetch_all(MYSQLI_ASSOC);
}

function rider_fetch_one(string $sql, string $types = '', array $params = []): ?array
{
    $rows = rider_fetch_all($sql, $types, $params);

    return $rows[0] ?? null;
}

function rider_count(string $sql, string $types = '', array $params = []): int
{
    $row = rider_fetch_one($sql, $types, $params);

    return (int) ($row['total'] ?? 0);
}

function rider_money(float|string|int|null $value): string
{
    return 'PHP ' . number_format((float) ($value ?? 0), 2);
}

function rider_format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return 'N/A';
    }

    $timestamp = strtotime($value);

    return $timestamp === false ? $value : date('M j, Y g:i A', $timestamp);
}

function rider_status_badge(?string $status): string
{
    $value = $status === null || $status === '' ? 'unknown' : $status;
    $class = strtolower(str_replace(' ', '-', $value));

    return '<span class="status-badge status-' . e($class) . '">' . e($value) . '</span>';
}

function rider_table_empty(string $message, int $columns): void
{
    echo '<tr><td class="empty-cell" colspan="' . e($columns) . '">' . e($message) . '</td></tr>';
}

function rider_timeline_statuses(): array
{
    return ['Ready for Pickup', 'Out for Delivery', 'Delivered'];
}

function rider_availability_statuses(): array
{
    return ['available', 'unavailable'];
}

function rider_get_record_for_user(int $userId): ?array
{
    return rider_fetch_one(
        'SELECT r.*, u.full_name, u.email, u.phone, u.status AS user_status
         FROM riders r
         INNER JOIN users u ON u.id = r.user_id
         WHERE r.user_id = ?
         LIMIT 1',
        'i',
        [$userId]
    );
}

function require_rider_context(): array
{
    $user = require_role('rider');
    $rider = rider_get_record_for_user((int) $user['id']);

    if ($rider === null) {
        set_flash('error', 'Rider profile was not found. Please contact admin.');
        redirect_to('login.php');
    }

    $approvalStatus = (string) $rider['approval_status'];

    if ($approvalStatus === 'pending') {
        redirect_to('pending.php?role=rider');
    }

    if ($approvalStatus === 'rejected') {
        redirect_to('rejected.php?role=rider');
    }

    if ($approvalStatus !== 'approved') {
        set_flash('error', 'Your rider account is not approved for delivery access.');
        redirect_to('login.php');
    }

    return [
        'user' => $user,
        'rider' => $rider,
    ];
}

function rider_page_start(string $title, string $active, array $context): void
{
    $user = $context['user'];
    $rider = $context['rider'];
    $flashMessages = get_flash_messages();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | Honestbee Rider</title>
        <link rel="stylesheet" href="<?= e(app_url('assets/css/rider.css')) ?>">
    </head>
    <body class="rider-body">
        <div class="rider-shell">
            <aside class="rider-sidebar">
                <a class="rider-brand" href="<?= e(app_url('rider/dashboard.php')) ?>">
                    <span class="brand-mark">hb</span>
                    <span>
                        <strong><?= e($user['full_name']) ?></strong>
                        <small>Rider</small>
                    </span>
                </a>

                <nav class="rider-nav" aria-label="Rider navigation">
                    <?php foreach (rider_nav_items() as $key => $item): ?>
                        <a class="<?= e($key === $active ? 'is-active' : '') ?>" href="<?= e(app_url($item['href'])) ?>">
                            <?= e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="sidebar-status">
                    <span>Availability</span>
                    <?= rider_status_badge($rider['availability_status']) ?>
                </div>

                <form method="post" action="<?= e(app_url('logout.php')) ?>" class="logout-form">
                    <?= csrf_field() ?>
                    <button type="submit">Log out</button>
                </form>
            </aside>

            <main class="rider-main">
                <header class="rider-topbar">
                    <div>
                        <p class="eyebrow">Honestbee Web</p>
                        <h1><?= e($title) ?></h1>
                    </div>
                    <div class="rider-user">
                        <span><?= e($user['full_name']) ?></span>
                        <small><?= e($user['email']) ?></small>
                    </div>
                </header>

                <?php foreach ($flashMessages as $message): ?>
                    <div class="<?= e(flash_class((string) $message['type'])) ?>"><?= e($message['message']) ?></div>
                <?php endforeach; ?>
    <?php
}

function rider_page_end(): void
{
    ?>
            </main>
        </div>
    </body>
    </html>
    <?php
}

function rider_order_select_sql(string $whereClause, bool $forUpdate = false): string
{
    $lockClause = $forUpdate ? ' FOR UPDATE' : '';

    return 'SELECT
            o.*,
            s.store_name,
            s.address AS store_address,
            m.store_name AS merchant_store_name,
            c.user_id AS customer_user_id,
            cu.full_name AS customer_name,
            cu.email AS customer_email,
            cu.phone AS customer_phone,
            ru.full_name AS rider_name
         FROM orders o
         INNER JOIN stores s ON s.id = o.store_id
         INNER JOIN merchants m ON m.id = o.merchant_id
         INNER JOIN customers c ON c.id = o.customer_id
         INNER JOIN users cu ON cu.id = c.user_id
         LEFT JOIN riders r ON r.id = o.rider_id
         LEFT JOIN users ru ON ru.id = r.user_id
         WHERE ' . $whereClause . $lockClause;
}

function rider_available_deliveries(int $limit = 100): array
{
    $ready = 'Ready for Pickup';

    return rider_fetch_all(
        rider_order_select_sql('o.order_status = ? AND o.rider_id IS NULL ORDER BY o.created_at ASC LIMIT ' . $limit),
        's',
        [$ready]
    );
}

function rider_active_delivery(int $riderId): ?array
{
    return rider_fetch_one(
        rider_order_select_sql('o.rider_id = ? AND o.order_status = ? ORDER BY o.updated_at DESC LIMIT 1'),
        'is',
        [$riderId, 'Out for Delivery']
    );
}

function rider_assigned_order(int $orderId, int $riderId): ?array
{
    return rider_fetch_one(
        rider_order_select_sql('o.id = ? AND o.rider_id = ? LIMIT 1'),
        'ii',
        [$orderId, $riderId]
    );
}

function rider_visible_order(int $orderId, int $riderId): ?array
{
    return rider_fetch_one(
        rider_order_select_sql('o.id = ? AND (o.rider_id = ? OR (o.rider_id IS NULL AND o.order_status = ?)) LIMIT 1'),
        'iis',
        [$orderId, $riderId, 'Ready for Pickup']
    );
}

function rider_order_items(int $orderId): array
{
    return rider_fetch_all(
        'SELECT product_name, quantity, price, subtotal
         FROM order_items
         WHERE order_id = ?
         ORDER BY id ASC',
        'i',
        [$orderId]
    );
}

function rider_create_notification(mysqli $connection, int $userId, string $title, string $message, string $type): void
{
    create_notification($connection, $userId, $title, $message, $type);
}

function rider_set_availability(mysqli $connection, int $riderId, string $availability): void
{
    $statement = $connection->prepare(
        'UPDATE riders SET availability_status = ? WHERE id = ? AND approval_status = ?'
    );
    $approved = 'approved';
    $statement->bind_param('sis', $availability, $riderId, $approved);
    $statement->execute();
}

function rider_lock_record(mysqli $connection, int $riderId): array
{
    $statement = $connection->prepare(
        'SELECT * FROM riders WHERE id = ? AND approval_status = ? LIMIT 1 FOR UPDATE'
    );
    $approved = 'approved';
    $statement->bind_param('is', $riderId, $approved);
    $statement->execute();
    $record = $statement->get_result()->fetch_assoc();

    if (!is_array($record)) {
        throw new RuntimeException('Approved rider profile was not found.');
    }

    return $record;
}

function rider_handle_profile_post(array $context): void
{
    if (!is_post_request()) {
        return;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to('rider/profile.php');
    }

    $availability = post_string('availability_status');

    if (!in_array($availability, rider_availability_statuses(), true)) {
        set_flash('error', 'Invalid availability status.');
        redirect_to('rider/profile.php');
    }

    $riderId = (int) $context['rider']['id'];

    if (rider_active_delivery($riderId) !== null) {
        set_flash('error', 'Finish your active delivery before changing availability.');
        redirect_to('rider/profile.php');
    }

    rider_set_availability(db(), $riderId, $availability);

    set_flash('success', 'Availability updated.');
    redirect_to('rider/profile.php');
}

function rider_handle_delivery_post(array $context): void
{
    if (!is_post_request()) {
        return;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to('rider/deliveries.php');
    }

    $action = post_string('action');
    $orderId = (int) post_string('order_id');
    $rider = $context['rider'];
    $riderId = (int) $rider['id'];

    if ($orderId <= 0 || !in_array($action, ['accept', 'deliver'], true)) {
        set_flash('error', 'Invalid delivery request.');
        redirect_to('rider/deliveries.php');
    }

    $connection = db();
    $connection->begin_transaction();

    try {
        if ($action === 'accept') {
            rider_accept_delivery($connection, $orderId, $context);
            $connection->commit();
            set_flash('success', 'Delivery accepted. The order is now out for delivery.');
            redirect_to('rider/active-trip.php');
        }

        rider_mark_delivered($connection, $orderId, $context);
        $connection->commit();
        set_flash('success', 'COD payment confirmed and delivery marked complete.');
        redirect_to('rider/history.php');
    } catch (Throwable $exception) {
        $connection->rollback();
        set_flash('error', $exception->getMessage());
        redirect_to($action === 'accept' ? 'rider/deliveries.php' : 'rider/delivery-details.php?order_id=' . $orderId);
    }
}

function rider_accept_delivery(mysqli $connection, int $orderId, array $context): void
{
    $riderId = (int) $context['rider']['id'];
    $rider = rider_lock_record($connection, $riderId);

    if ((string) $rider['availability_status'] !== 'available') {
        throw new RuntimeException('Only available riders can accept a delivery.');
    }

    $active = rider_active_delivery($riderId);

    if ($active !== null) {
        throw new RuntimeException('Finish your active delivery before accepting another one.');
    }

    $ready = 'Ready for Pickup';
    $order = rider_fetch_one(
        rider_order_select_sql('o.id = ? LIMIT 1', true),
        'i',
        [$orderId]
    );

    if ($order === null || (string) $order['order_status'] !== $ready || $order['rider_id'] !== null) {
        throw new RuntimeException('This delivery is no longer available.');
    }

    $outForDelivery = 'Out for Delivery';
    $statement = $connection->prepare(
        'UPDATE orders
         SET rider_id = ?, order_status = ?
         WHERE id = ? AND rider_id IS NULL AND order_status = ?'
    );
    $statement->bind_param('isis', $riderId, $outForDelivery, $orderId, $ready);
    $statement->execute();

    if ($statement->affected_rows !== 1) {
        throw new RuntimeException('Another rider accepted this order first.');
    }

    rider_set_availability($connection, $riderId, 'busy');
    rider_create_notification(
        $connection,
        (int) $order['customer_user_id'],
        'Order out for delivery',
        'Your order ' . $order['order_code'] . ' is now out for delivery.',
        'delivery_update'
    );
}

function rider_mark_delivered(mysqli $connection, int $orderId, array $context): void
{
    $riderId = (int) $context['rider']['id'];
    $order = rider_fetch_one(
        rider_order_select_sql('o.id = ? AND o.rider_id = ? LIMIT 1', true),
        'ii',
        [$orderId, $riderId]
    );

    if ($order === null) {
        throw new RuntimeException('Delivery was not found for your account.');
    }

    if ((string) $order['order_status'] !== 'Out for Delivery') {
        throw new RuntimeException('Only out-for-delivery orders can be marked delivered.');
    }

    if ((string) $order['payment_method'] === 'Cash on Delivery') {
        $confirmed = post_string('confirm_cod');

        if ($confirmed !== '1') {
            throw new RuntimeException('Confirm COD payment before marking this order delivered.');
        }
    }

    $paid = 'Paid';
    $delivered = 'Delivered';
    $statement = $connection->prepare(
        'UPDATE orders
         SET payment_status = ?, order_status = ?, delivered_at = NOW()
         WHERE id = ? AND rider_id = ? AND order_status = ?'
    );
    $statement->bind_param('ssiis', $paid, $delivered, $orderId, $riderId, $order['order_status']);
    $statement->execute();

    if ($statement->affected_rows !== 1) {
        throw new RuntimeException('Order changed before delivery completion. Please reload.');
    }

    rider_upsert_payment($connection, $order, $riderId, $paid);
    rider_set_availability($connection, $riderId, 'available');
    rider_create_notification(
        $connection,
        (int) $order['customer_user_id'],
        'Order delivered',
        'Your order ' . $order['order_code'] . ' was delivered and payment is marked paid.',
        'delivery_update'
    );
}

function rider_upsert_payment(mysqli $connection, array $order, int $riderId, string $paid): void
{
    $orderId = (int) $order['id'];
    $payment = rider_fetch_one(
        'SELECT id FROM payments WHERE order_id = ? ORDER BY id ASC LIMIT 1 FOR UPDATE',
        'i',
        [$orderId]
    );

    $customerId = (int) $order['customer_id'];
    $method = (string) $order['payment_method'];
    $amount = (float) $order['total'];

    if ($payment !== null) {
        $paymentId = (int) $payment['id'];
        $statement = $connection->prepare(
            'UPDATE payments
             SET customer_id = ?, rider_id = ?, payment_method = ?, amount = ?, status = ?, confirmed_at = NOW()
             WHERE id = ?'
        );
        $statement->bind_param('iisdsi', $customerId, $riderId, $method, $amount, $paid, $paymentId);
        $statement->execute();
        return;
    }

    $statement = $connection->prepare(
        'INSERT INTO payments (order_id, customer_id, rider_id, payment_method, amount, status, confirmed_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())'
    );
    $statement->bind_param('iiisds', $orderId, $customerId, $riderId, $method, $amount, $paid);
    $statement->execute();
}
