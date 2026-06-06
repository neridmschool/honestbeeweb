<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function merchant_nav_items(): array
{
    return [
        'dashboard' => ['label' => 'Dashboard', 'href' => 'merchant/dashboard.php'],
        'store' => ['label' => 'Store Profile', 'href' => 'merchant/store.php'],
        'products' => ['label' => 'Products', 'href' => 'merchant/products.php'],
        'orders' => ['label' => 'Orders', 'href' => 'merchant/orders.php'],
        'analytics' => ['label' => 'Analytics', 'href' => 'merchant/analytics.php'],
        'notifications' => ['label' => 'Notifications', 'href' => 'merchant/notifications.php'],
        'settings' => ['label' => 'Settings', 'href' => 'merchant/settings.php'],
    ];
}

function merchant_bind_params(mysqli_stmt $statement, string $types, array $params): void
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

function merchant_fetch_all(string $sql, string $types = '', array $params = []): array
{
    $connection = db();
    $statement = $connection->prepare($sql);
    merchant_bind_params($statement, $types, $params);
    $statement->execute();
    $result = $statement->get_result();

    return $result->fetch_all(MYSQLI_ASSOC);
}

function merchant_fetch_one(string $sql, string $types = '', array $params = []): ?array
{
    $rows = merchant_fetch_all($sql, $types, $params);

    return $rows[0] ?? null;
}

function merchant_count(string $sql, string $types = '', array $params = []): int
{
    $row = merchant_fetch_one($sql, $types, $params);

    return (int) ($row['total'] ?? 0);
}

function merchant_money(float|string|int|null $value): string
{
    return 'PHP ' . number_format((float) ($value ?? 0), 2);
}

function merchant_format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return 'N/A';
    }

    $timestamp = strtotime($value);

    return $timestamp === false ? $value : date('M j, Y g:i A', $timestamp);
}

function merchant_status_badge(?string $status): string
{
    $value = $status === null || $status === '' ? 'unknown' : $status;
    $class = strtolower(str_replace(' ', '-', $value));

    return '<span class="status-badge status-' . e($class) . '">' . e($value) . '</span>';
}

function merchant_table_empty(string $message, int $columns): void
{
    echo '<tr><td class="empty-cell" colspan="' . e($columns) . '">' . e($message) . '</td></tr>';
}

function merchant_product_statuses(): array
{
    return ['Available', 'Unavailable', 'Out of Stock'];
}

function merchant_store_statuses(): array
{
    return ['open', 'closed'];
}

function merchant_order_statuses(): array
{
    return ['Pending', 'Accepted', 'Preparing', 'Ready for Pickup', 'Out for Delivery', 'Delivered', 'Cancelled'];
}

function merchant_next_order_status(string $currentStatus): ?string
{
    return match ($currentStatus) {
        'Pending' => 'Accepted',
        'Accepted' => 'Preparing',
        'Preparing' => 'Ready for Pickup',
        default => null,
    };
}

function merchant_can_cancel_order(string $currentStatus): bool
{
    return in_array($currentStatus, ['Pending', 'Accepted'], true);
}

function merchant_validate_product_status(string $status): string
{
    return in_array($status, merchant_product_statuses(), true) ? $status : 'Available';
}

function merchant_validate_store_status(string $status): string
{
    return in_array($status, merchant_store_statuses(), true) ? $status : 'open';
}

function merchant_get_record_for_user(int $userId): ?array
{
    return merchant_fetch_one(
        'SELECT m.*, u.full_name, u.email, u.status AS user_status
         FROM merchants m
         INNER JOIN users u ON u.id = m.user_id
         WHERE m.user_id = ?
         LIMIT 1',
        'i',
        [$userId]
    );
}

function merchant_get_store(int $merchantId): ?array
{
    return merchant_fetch_one(
        'SELECT id, merchant_id, store_name, category, address, opening_time, closing_time, status, image, created_at, updated_at
         FROM stores
         WHERE merchant_id = ?
         ORDER BY id ASC
         LIMIT 1',
        'i',
        [$merchantId]
    );
}

function merchant_ensure_store(array $merchant): array
{
    $merchantId = (int) $merchant['id'];
    $store = merchant_get_store($merchantId);

    if ($store !== null) {
        return $store;
    }

    $connection = db();
    $storeName = (string) $merchant['store_name'];
    $category = $merchant['store_category'];
    $address = $merchant['store_address'];
    $openingTime = $merchant['opening_time'];
    $closingTime = $merchant['closing_time'];
    $status = 'open';

    $statement = $connection->prepare(
        'INSERT INTO stores (merchant_id, store_name, category, address, opening_time, closing_time, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->bind_param('issssss', $merchantId, $storeName, $category, $address, $openingTime, $closingTime, $status);
    $statement->execute();

    return merchant_get_store($merchantId) ?? [
        'id' => (int) $connection->insert_id,
        'merchant_id' => $merchantId,
        'store_name' => $storeName,
        'category' => $category,
        'address' => $address,
        'opening_time' => $openingTime,
        'closing_time' => $closingTime,
        'status' => $status,
        'image' => null,
        'created_at' => null,
        'updated_at' => null,
    ];
}

function require_merchant_context(): array
{
    $user = require_role('merchant');
    $merchant = merchant_get_record_for_user((int) $user['id']);

    if ($merchant === null) {
        set_flash('error', 'Merchant profile was not found. Please contact admin.');
        redirect_to('login.php');
    }

    $approvalStatus = (string) $merchant['approval_status'];

    if ($approvalStatus === 'pending') {
        redirect_to('pending.php?role=merchant');
    }

    if ($approvalStatus === 'rejected') {
        redirect_to('rejected.php?role=merchant');
    }

    if ($approvalStatus !== 'approved') {
        set_flash('error', 'Your merchant account is not approved for dashboard access.');
        redirect_to('login.php');
    }

    $store = merchant_ensure_store($merchant);

    return [
        'user' => $user,
        'merchant' => $merchant,
        'store' => $store,
    ];
}

function merchant_page_start(string $title, string $active, array $context): void
{
    $user = $context['user'];
    $store = $context['store'];
    $flashMessages = get_flash_messages();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | Honestbee Merchant</title>
        <link rel="stylesheet" href="<?= e(app_url('assets/css/merchant.css')) ?>">
    </head>
    <body class="merchant-body">
        <div class="merchant-shell">
            <aside class="merchant-sidebar">
                <a class="merchant-brand" href="<?= e(app_url('merchant/dashboard.php')) ?>">
                    <span class="brand-mark">hb</span>
                    <span>
                        <strong><?= e($store['store_name']) ?></strong>
                        <small>Merchant</small>
                    </span>
                </a>

                <nav class="merchant-nav" aria-label="Merchant navigation">
                    <?php foreach (merchant_nav_items() as $key => $item): ?>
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

            <main class="merchant-main">
                <header class="merchant-topbar">
                    <div>
                        <p class="eyebrow">Honestbee Web</p>
                        <h1><?= e($title) ?></h1>
                    </div>
                    <div class="merchant-user">
                        <span><?= e($user['full_name']) ?></span>
                        <small><?= e($user['email']) ?></small>
                    </div>
                </header>

                <?php foreach ($flashMessages as $message): ?>
                    <div class="<?= e(flash_class((string) $message['type'])) ?>"><?= e($message['message']) ?></div>
                <?php endforeach; ?>
    <?php
}

function merchant_page_end(): void
{
    ?>
            </main>
        </div>
    </body>
    </html>
    <?php
}

function merchant_get_product(int $productId, int $merchantId): ?array
{
    return merchant_fetch_one(
        'SELECT id, store_id, merchant_id, name, description, category, price, stock, image, status, created_at, updated_at
         FROM products
         WHERE id = ? AND merchant_id = ?
         LIMIT 1',
        'ii',
        [$productId, $merchantId]
    );
}

function merchant_normalized_product_input(array &$errors): array
{
    $name = post_string('name');
    $description = optional_string('description');
    $category = optional_string('category');
    $image = optional_string('image');
    $status = merchant_validate_product_status(post_string('status'));
    $rawPrice = post_string('price');
    $rawStock = post_string('stock');
    $price = is_numeric($rawPrice) ? (float) $rawPrice : -1;
    $stock = ctype_digit($rawStock) ? (int) $rawStock : -1;

    if ($name === '') {
        $errors[] = 'Product name is required.';
    }

    if ($price < 0) {
        $errors[] = 'Price must be zero or higher.';
    }

    if ($stock < 0) {
        $errors[] = 'Stock must be a whole number zero or higher.';
    }

    if ($stock === 0 && $status === 'Available') {
        $status = 'Out of Stock';
    }

    return [
        'name' => $name,
        'description' => $description,
        'category' => $category,
        'image' => $image,
        'status' => $status,
        'price' => $price,
        'stock' => $stock,
    ];
}

function merchant_handle_store_post(array $context): void
{
    if (!is_post_request()) {
        return;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to('merchant/store.php');
    }

    $merchant = $context['merchant'];
    $store = $context['store'];
    $merchantId = (int) $merchant['id'];
    $storeId = (int) $store['id'];
    $storeName = post_string('store_name');
    $category = optional_string('category');
    $address = optional_string('address');
    $openingTime = optional_string('opening_time');
    $closingTime = optional_string('closing_time');
    $status = merchant_validate_store_status(post_string('status'));
    $image = optional_string('image');

    if ($storeName === '') {
        set_flash('error', 'Store name is required.');
        redirect_to('merchant/store.php');
    }

    $connection = db();
    $connection->begin_transaction();

    try {
        $storeUpdate = $connection->prepare(
            'UPDATE stores
             SET store_name = ?, category = ?, address = ?, opening_time = ?, closing_time = ?, status = ?, image = ?
             WHERE id = ? AND merchant_id = ?'
        );
        $storeUpdate->bind_param('sssssssii', $storeName, $category, $address, $openingTime, $closingTime, $status, $image, $storeId, $merchantId);
        $storeUpdate->execute();

        if ($storeUpdate->affected_rows < 0) {
            throw new RuntimeException('Store profile could not be updated.');
        }

        $merchantUpdate = $connection->prepare(
            'UPDATE merchants
             SET store_name = ?, store_category = ?, store_address = ?, opening_time = ?, closing_time = ?
             WHERE id = ? AND user_id = ?'
        );
        $userId = (int) $context['user']['id'];
        $merchantUpdate->bind_param('sssssii', $storeName, $category, $address, $openingTime, $closingTime, $merchantId, $userId);
        $merchantUpdate->execute();

        $connection->commit();
        set_flash('success', 'Store profile updated.');
    } catch (Throwable $exception) {
        $connection->rollback();
        set_flash('error', $exception->getMessage());
    }

    redirect_to('merchant/store.php');
}

function merchant_handle_product_post(array $context): void
{
    if (!is_post_request()) {
        return;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to('merchant/products.php');
    }

    $merchantId = (int) $context['merchant']['id'];
    $storeId = (int) $context['store']['id'];
    $action = post_string('action');
    $productId = (int) post_string('product_id');
    $connection = db();

    if ($action === 'deactivate') {
        $product = merchant_get_product($productId, $merchantId);

        if ($product === null || (int) $product['store_id'] !== $storeId) {
            set_flash('error', 'Product was not found for your store.');
            redirect_to('merchant/products.php');
        }

        $status = 'Unavailable';
        $statement = $connection->prepare(
            'UPDATE products SET status = ? WHERE id = ? AND merchant_id = ? AND store_id = ?'
        );
        $statement->bind_param('siii', $status, $productId, $merchantId, $storeId);
        $statement->execute();
        set_flash('success', 'Product marked unavailable.');
        redirect_to('merchant/products.php');
    }

    if (!in_array($action, ['add', 'update'], true)) {
        set_flash('error', 'Invalid product action.');
        redirect_to('merchant/products.php');
    }

    $errors = [];
    $input = merchant_normalized_product_input($errors);

    if ($errors !== []) {
        set_flash('error', implode(' ', $errors));
        redirect_to('merchant/products.php');
    }

    if ($action === 'add') {
        $statement = $connection->prepare(
            'INSERT INTO products
                (store_id, merchant_id, name, description, category, price, stock, image, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->bind_param(
            'iisssdiss',
            $storeId,
            $merchantId,
            $input['name'],
            $input['description'],
            $input['category'],
            $input['price'],
            $input['stock'],
            $input['image'],
            $input['status']
        );
        $statement->execute();
        set_flash('success', 'Product added.');
        redirect_to('merchant/products.php');
    }

    $product = merchant_get_product($productId, $merchantId);

    if ($product === null || (int) $product['store_id'] !== $storeId) {
        set_flash('error', 'Product was not found for your store.');
        redirect_to('merchant/products.php');
    }

    $statement = $connection->prepare(
        'UPDATE products
         SET name = ?, description = ?, category = ?, price = ?, stock = ?, image = ?, status = ?
         WHERE id = ? AND merchant_id = ? AND store_id = ?'
    );
    $statement->bind_param(
        'sssdissiii',
        $input['name'],
        $input['description'],
        $input['category'],
        $input['price'],
        $input['stock'],
        $input['image'],
        $input['status'],
        $productId,
        $merchantId,
        $storeId
    );
    $statement->execute();
    set_flash('success', 'Product updated.');
    redirect_to('merchant/products.php');
}

function merchant_get_order_for_store(int $orderId, int $merchantId, int $storeId, bool $forUpdate = false): ?array
{
    $lockClause = $forUpdate ? ' FOR UPDATE' : '';

    return merchant_fetch_one(
        'SELECT
            o.*,
            c.user_id AS customer_user_id,
            cu.full_name AS customer_name,
            cu.email AS customer_email,
            cu.phone AS customer_phone,
            s.store_name,
            r.vehicle_type,
            ru.full_name AS rider_name
         FROM orders o
         INNER JOIN customers c ON c.id = o.customer_id
         INNER JOIN users cu ON cu.id = c.user_id
         INNER JOIN stores s ON s.id = o.store_id
         LEFT JOIN riders r ON r.id = o.rider_id
         LEFT JOIN users ru ON ru.id = r.user_id
         WHERE o.id = ? AND o.merchant_id = ? AND o.store_id = ?
         LIMIT 1' . $lockClause,
        'iii',
        [$orderId, $merchantId, $storeId]
    );
}

function merchant_order_items(int $orderId): array
{
    return merchant_fetch_all(
        'SELECT product_name, quantity, price, subtotal
         FROM order_items
         WHERE order_id = ?
         ORDER BY id ASC',
        'i',
        [$orderId]
    );
}

function merchant_order_counts(int $merchantId, int $storeId): array
{
    $counts = array_fill_keys(merchant_order_statuses(), 0);
    $rows = merchant_fetch_all(
        'SELECT order_status, COUNT(*) AS total
         FROM orders
         WHERE merchant_id = ? AND store_id = ?
         GROUP BY order_status',
        'ii',
        [$merchantId, $storeId]
    );

    foreach ($rows as $row) {
        $status = (string) $row['order_status'];

        if (array_key_exists($status, $counts)) {
            $counts[$status] = (int) $row['total'];
        }
    }

    return $counts;
}

function merchant_create_order_notification(mysqli $connection, int $customerUserId, string $orderCode, string $status): void
{
    $title = 'Order ' . $orderCode . ' updated';
    $message = 'Your order status is now ' . $status . '.';
    $type = 'order_status';

    create_notification($connection, $customerUserId, $title, $message, $type);
}

function merchant_handle_order_status_post(array $context): void
{
    if (!is_post_request()) {
        return;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to('merchant/orders.php');
    }

    $orderId = (int) post_string('order_id');
    $targetStatus = post_string('target_status');
    $merchantId = (int) $context['merchant']['id'];
    $storeId = (int) $context['store']['id'];
    $connection = db();

    if ($orderId <= 0 || !in_array($targetStatus, merchant_order_statuses(), true)) {
        set_flash('error', 'Invalid order update request.');
        redirect_to('merchant/orders.php');
    }

    $connection->begin_transaction();

    try {
        $order = merchant_get_order_for_store($orderId, $merchantId, $storeId, true);

        if ($order === null) {
            throw new RuntimeException('Order was not found for your store.');
        }

        $currentStatus = (string) $order['order_status'];

        if (in_array($currentStatus, ['Cancelled', 'Delivered'], true)) {
            throw new RuntimeException('Cancelled or delivered orders cannot be updated by merchant.');
        }

        if ($targetStatus === 'Cancelled') {
            if (!merchant_can_cancel_order($currentStatus)) {
                throw new RuntimeException('Only pending or accepted orders can be cancelled by merchant.');
            }
        } elseif (merchant_next_order_status($currentStatus) !== $targetStatus) {
            throw new RuntimeException('Invalid status jump. Follow the required order sequence.');
        }

        $statement = $connection->prepare(
            'UPDATE orders
             SET order_status = ?
             WHERE id = ? AND merchant_id = ? AND store_id = ? AND order_status = ?'
        );
        $statement->bind_param('siiis', $targetStatus, $orderId, $merchantId, $storeId, $currentStatus);
        $statement->execute();

        if ($statement->affected_rows !== 1) {
            throw new RuntimeException('Order status changed before your update. Please reload and try again.');
        }

        merchant_create_order_notification(
            $connection,
            (int) $order['customer_user_id'],
            (string) $order['order_code'],
            $targetStatus
        );

        $connection->commit();
        set_flash('success', 'Order ' . $order['order_code'] . ' updated to ' . $targetStatus . '.');
        redirect_to('merchant/order-details.php?order_id=' . $orderId);
    } catch (Throwable $exception) {
        $connection->rollback();
        set_flash('error', $exception->getMessage());
        redirect_to($orderId > 0 ? 'merchant/order-details.php?order_id=' . $orderId : 'merchant/orders.php');
    }
}
