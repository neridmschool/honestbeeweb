<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function customer_delivery_fee(): float
{
    return 40.00;
}

function customer_nav_items(): array
{
    return [
        'dashboard' => ['label' => 'Dashboard', 'href' => 'customer/dashboard.php'],
        'stores' => ['label' => 'Stores', 'href' => 'customer/stores.php'],
        'products' => ['label' => 'Products', 'href' => 'customer/products.php'],
        'cart' => ['label' => 'Cart', 'href' => 'customer/cart.php'],
        'orders' => ['label' => 'Orders', 'href' => 'customer/orders.php'],
        'profile' => ['label' => 'Profile', 'href' => 'customer/profile.php'],
        'notifications' => ['label' => 'Notifications', 'href' => 'customer/notifications.php'],
    ];
}

function customer_bind_params(mysqli_stmt $statement, string $types, array $params): void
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

function customer_fetch_all(string $sql, string $types = '', array $params = []): array
{
    $connection = db();
    $statement = $connection->prepare($sql);
    customer_bind_params($statement, $types, $params);
    $statement->execute();
    $result = $statement->get_result();

    return $result->fetch_all(MYSQLI_ASSOC);
}

function customer_fetch_one(string $sql, string $types = '', array $params = []): ?array
{
    $rows = customer_fetch_all($sql, $types, $params);

    return $rows[0] ?? null;
}

function customer_count(string $sql, string $types = '', array $params = []): int
{
    $row = customer_fetch_one($sql, $types, $params);

    return (int) ($row['total'] ?? 0);
}

function customer_money(float|string|int|null $value): string
{
    return 'PHP ' . number_format((float) ($value ?? 0), 2);
}

function customer_format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return 'N/A';
    }

    $timestamp = strtotime($value);

    return $timestamp === false ? $value : date('M j, Y g:i A', $timestamp);
}

function customer_status_badge(?string $status): string
{
    $value = $status === null || $status === '' ? 'unknown' : $status;
    $class = strtolower(str_replace(' ', '-', $value));

    return '<span class="status-badge status-' . e($class) . '">' . e($value) . '</span>';
}

function customer_table_empty(string $message, int $columns): void
{
    echo '<tr><td class="empty-cell" colspan="' . e($columns) . '">' . e($message) . '</td></tr>';
}

function customer_order_timeline(): array
{
    return ['Pending', 'Accepted', 'Preparing', 'Ready for Pickup', 'Out for Delivery', 'Delivered'];
}

function customer_get_record_for_user(int $userId): ?array
{
    return customer_fetch_one(
        'SELECT c.*, u.full_name, u.email, u.phone, u.status AS user_status
         FROM customers c
         INNER JOIN users u ON u.id = c.user_id
         WHERE c.user_id = ?
         LIMIT 1',
        'i',
        [$userId]
    );
}

function require_customer_context(): array
{
    $user = require_role('customer');
    $customer = customer_get_record_for_user((int) $user['id']);

    if ($customer === null) {
        set_flash('error', 'Customer profile was not found. Please register again or contact support.');
        redirect_to('login.php');
    }

    customer_get_cart_id((int) $customer['id']);

    return [
        'user' => $user,
        'customer' => $customer,
    ];
}

function customer_get_cart_id(int $customerId): int
{
    $cart = customer_fetch_one(
        'SELECT id FROM carts WHERE customer_id = ? LIMIT 1',
        'i',
        [$customerId]
    );

    if ($cart !== null) {
        return (int) $cart['id'];
    }

    $connection = db();
    $statement = $connection->prepare('INSERT INTO carts (customer_id) VALUES (?)');
    $statement->bind_param('i', $customerId);
    $statement->execute();

    return (int) $connection->insert_id;
}

function customer_cart_count(int $customerId): int
{
    return customer_count(
        'SELECT COALESCE(SUM(ci.quantity), 0) AS total
         FROM carts c
         LEFT JOIN cart_items ci ON ci.cart_id = c.id
         WHERE c.customer_id = ?',
        'i',
        [$customerId]
    );
}

function customer_cart_items(int $customerId): array
{
    customer_get_cart_id($customerId);

    return customer_fetch_all(
        'SELECT
            c.id AS cart_id,
            ci.id AS cart_item_id,
            ci.product_id,
            ci.quantity,
            ci.price AS cart_price,
            ci.subtotal AS cart_subtotal,
            p.name AS product_name,
            p.description,
            p.category,
            p.price AS product_price,
            p.stock,
            p.image,
            p.status AS product_status,
            s.id AS store_id,
            s.store_name,
            s.status AS store_status,
            m.id AS merchant_id,
            m.approval_status AS merchant_status,
            mu.status AS merchant_user_status
         FROM carts c
         INNER JOIN cart_items ci ON ci.cart_id = c.id
         INNER JOIN products p ON p.id = ci.product_id
         INNER JOIN stores s ON s.id = p.store_id
         INNER JOIN merchants m ON m.id = p.merchant_id
         INNER JOIN users mu ON mu.id = m.user_id
         WHERE c.customer_id = ?
         ORDER BY ci.updated_at DESC, ci.id DESC',
        'i',
        [$customerId]
    );
}

function customer_cart_summary(array $items): array
{
    $subtotal = 0.0;
    $quantity = 0;
    $storeIds = [];

    foreach ($items as $item) {
        $lineQuantity = (int) $item['quantity'];
        $linePrice = (float) ($item['product_price'] ?? $item['cart_price']);
        $subtotal += $linePrice * $lineQuantity;
        $quantity += $lineQuantity;
        $storeIds[(int) $item['store_id']] = true;
    }

    $deliveryFee = $items === [] ? 0.0 : customer_delivery_fee();

    return [
        'subtotal' => $subtotal,
        'delivery_fee' => $deliveryFee,
        'total' => $subtotal + $deliveryFee,
        'quantity' => $quantity,
        'store_count' => count($storeIds),
    ];
}

function customer_product_is_available(array $item): bool
{
    return (string) $item['product_status'] === 'Available'
        && (int) $item['stock'] > 0
        && (string) $item['store_status'] === 'open'
        && (string) $item['merchant_status'] === 'approved'
        && (string) $item['merchant_user_status'] === 'approved';
}

function customer_get_available_product(int $productId): ?array
{
    return customer_fetch_one(
        'SELECT
            p.id,
            p.store_id,
            p.merchant_id,
            p.name,
            p.description,
            p.category,
            p.price,
            p.stock,
            p.image,
            p.status AS product_status,
            s.store_name,
            s.status AS store_status,
            mu.id AS merchant_user_id,
            m.approval_status AS merchant_status,
            mu.status AS merchant_user_status
         FROM products p
         INNER JOIN stores s ON s.id = p.store_id
         INNER JOIN merchants m ON m.id = p.merchant_id
         INNER JOIN users mu ON mu.id = m.user_id
         WHERE p.id = ?
            AND p.status = ?
            AND p.stock > 0
            AND s.status = ?
            AND m.approval_status = ?
            AND mu.status = ?
         LIMIT 1',
        'issss',
        [$productId, 'Available', 'open', 'approved', 'approved']
    );
}

function customer_safe_return_path(string $fallback): string
{
    $path = post_string('return_to');

    if ($path === '') {
        return $fallback;
    }

    if (str_contains($path, '://') || str_starts_with($path, '/') || str_contains($path, '..')) {
        return $fallback;
    }

    return str_starts_with($path, 'customer/') ? $path : $fallback;
}

function customer_get_cart_item(int $cartItemId, int $customerId): ?array
{
    return customer_fetch_one(
        'SELECT
            c.id AS cart_id,
            ci.id AS cart_item_id,
            ci.product_id,
            ci.quantity,
            p.price AS product_price,
            p.stock,
            p.status AS product_status,
            s.status AS store_status,
            m.approval_status AS merchant_status,
            mu.status AS merchant_user_status
         FROM carts c
         INNER JOIN cart_items ci ON ci.cart_id = c.id
         INNER JOIN products p ON p.id = ci.product_id
         INNER JOIN stores s ON s.id = p.store_id
         INNER JOIN merchants m ON m.id = p.merchant_id
         INNER JOIN users mu ON mu.id = m.user_id
         WHERE c.customer_id = ? AND ci.id = ?
         LIMIT 1',
        'ii',
        [$customerId, $cartItemId]
    );
}

function customer_handle_cart_action(array $context): void
{
    if (!is_post_request()) {
        return;
    }

    $fallback = 'customer/cart.php';

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to($fallback);
    }

    $customerId = (int) $context['customer']['id'];
    $cartId = customer_get_cart_id($customerId);
    $action = post_string('action');
    $returnTo = customer_safe_return_path($fallback);

    if ($action === 'add') {
        $productId = (int) post_string('product_id');
        $quantity = max(1, (int) post_string('quantity'));
        $product = customer_get_available_product($productId);

        if ($product === null) {
            set_flash('error', 'That product is unavailable or out of stock.');
            redirect_to($returnTo);
        }

        $quantity = min($quantity, (int) $product['stock']);
        $existing = customer_fetch_one(
            'SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? LIMIT 1',
            'ii',
            [$cartId, $productId]
        );
        $price = (float) $product['price'];

        if ($existing !== null) {
            $cartItemId = (int) $existing['id'];
            $quantity = min((int) $existing['quantity'] + $quantity, (int) $product['stock']);
            $subtotal = $price * $quantity;
            $statement = db()->prepare(
                'UPDATE cart_items SET quantity = ?, price = ?, subtotal = ? WHERE id = ? AND cart_id = ?'
            );
            $statement->bind_param('iddii', $quantity, $price, $subtotal, $cartItemId, $cartId);
            $statement->execute();
        } else {
            $subtotal = $price * $quantity;
            $statement = db()->prepare(
                'INSERT INTO cart_items (cart_id, product_id, quantity, price, subtotal)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->bind_param('iiidd', $cartId, $productId, $quantity, $price, $subtotal);
            $statement->execute();
        }

        set_flash('success', 'Product added to cart.');
        redirect_to($returnTo);
    }

    if ($action === 'update') {
        $cartItemId = (int) post_string('cart_item_id');
        $quantity = (int) post_string('quantity');
        $item = customer_get_cart_item($cartItemId, $customerId);

        if ($item === null) {
            set_flash('error', 'Cart item was not found.');
            redirect_to($fallback);
        }

        if ($quantity <= 0) {
            $cartIdForItem = (int) $item['cart_id'];
            $statement = db()->prepare('DELETE FROM cart_items WHERE id = ? AND cart_id = ?');
            $statement->bind_param('ii', $cartItemId, $cartIdForItem);
            $statement->execute();
            set_flash('success', 'Item removed from cart.');
            redirect_to($fallback);
        }

        if (!customer_product_is_available($item)) {
            set_flash('error', 'That item is no longer available. Remove it or choose another product.');
            redirect_to($fallback);
        }

        if ($quantity > (int) $item['stock']) {
            $quantity = (int) $item['stock'];
            set_flash('warning', 'Quantity was adjusted to current stock.');
        } else {
            set_flash('success', 'Cart quantity updated.');
        }

        $price = (float) $item['product_price'];
        $subtotal = $price * $quantity;
        $cartIdForItem = (int) $item['cart_id'];
        $statement = db()->prepare(
            'UPDATE cart_items SET quantity = ?, price = ?, subtotal = ? WHERE id = ? AND cart_id = ?'
        );
        $statement->bind_param('iddii', $quantity, $price, $subtotal, $cartItemId, $cartIdForItem);
        $statement->execute();
        redirect_to($fallback);
    }

    if ($action === 'remove') {
        $cartItemId = (int) post_string('cart_item_id');
        $cartItem = customer_get_cart_item($cartItemId, $customerId);

        if ($cartItem !== null) {
            $cartIdForItem = (int) $cartItem['cart_id'];
            $statement = db()->prepare('DELETE FROM cart_items WHERE id = ? AND cart_id = ?');
            $statement->bind_param('ii', $cartItemId, $cartIdForItem);
            $statement->execute();
        }

        set_flash('success', 'Item removed from cart.');
        redirect_to($fallback);
    }

    set_flash('error', 'Invalid cart action.');
    redirect_to($fallback);
}

function customer_checkout_items_for_update(int $customerId): array
{
    return customer_fetch_all(
        'SELECT
            c.id AS cart_id,
            ci.id AS cart_item_id,
            ci.product_id,
            ci.quantity,
            p.name AS product_name,
            p.price AS product_price,
            p.stock,
            p.status AS product_status,
            p.store_id,
            p.merchant_id,
            s.store_name,
            s.status AS store_status,
            mu.id AS merchant_user_id,
            m.approval_status AS merchant_status,
            mu.status AS merchant_user_status
         FROM carts c
         INNER JOIN cart_items ci ON ci.cart_id = c.id
         INNER JOIN products p ON p.id = ci.product_id
         INNER JOIN stores s ON s.id = p.store_id
         INNER JOIN merchants m ON m.id = p.merchant_id
         INNER JOIN users mu ON mu.id = m.user_id
         WHERE c.customer_id = ?
         ORDER BY ci.id ASC
         FOR UPDATE',
        'i',
        [$customerId]
    );
}

function customer_validate_checkout_items(array $items): array
{
    $errors = [];
    $storeIds = [];
    $subtotal = 0.0;

    if ($items === []) {
        $errors[] = 'Your cart is empty.';
    }

    foreach ($items as $item) {
        $storeIds[(int) $item['store_id']] = true;

        if (!customer_product_is_available($item)) {
            $errors[] = $item['product_name'] . ' is no longer available.';
            continue;
        }

        if ((int) $item['quantity'] > (int) $item['stock']) {
            $errors[] = $item['product_name'] . ' only has ' . (int) $item['stock'] . ' in stock.';
            continue;
        }

        $subtotal += (float) $item['product_price'] * (int) $item['quantity'];
    }

    if (count($storeIds) > 1) {
        $errors[] = 'Please checkout items from one store at a time.';
    }

    $deliveryFee = $items === [] ? 0.0 : customer_delivery_fee();

    return [
        'errors' => $errors,
        'subtotal' => $subtotal,
        'delivery_fee' => $deliveryFee,
        'total' => $subtotal + $deliveryFee,
    ];
}

function customer_generate_order_code(mysqli $connection): string
{
    for ($attempt = 0; $attempt < 8; $attempt++) {
        $code = 'HB-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $statement = $connection->prepare('SELECT id FROM orders WHERE order_code = ? LIMIT 1');
        $statement->bind_param('s', $code);
        $statement->execute();

        if ($statement->get_result()->fetch_assoc() === null) {
            return $code;
        }
    }

    throw new RuntimeException('Could not generate a unique order code.');
}

function customer_handle_checkout_post(array $context): void
{
    if (!is_post_request()) {
        return;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to('customer/checkout.php');
    }

    $deliveryAddress = post_string('delivery_address');
    $paymentMethod = post_string('payment_method') === 'Cash on Delivery'
        ? 'Cash on Delivery'
        : 'Cash on Delivery';

    if ($deliveryAddress === '') {
        set_flash('error', 'Delivery address is required.');
        redirect_to('customer/checkout.php');
    }

    $connection = db();
    $customerId = (int) $context['customer']['id'];
    $connection->begin_transaction();

    try {
        $items = customer_checkout_items_for_update($customerId);
        $totals = customer_validate_checkout_items($items);

        if ($totals['errors'] !== []) {
            throw new RuntimeException(implode(' ', $totals['errors']));
        }

        $firstItem = $items[0];
        $orderCode = customer_generate_order_code($connection);
        $paymentStatus = 'Unpaid';
        $orderStatus = 'Pending';
        $subtotal = (float) $totals['subtotal'];
        $deliveryFee = (float) $totals['delivery_fee'];
        $total = (float) $totals['total'];
        $merchantId = (int) $firstItem['merchant_id'];
        $storeId = (int) $firstItem['store_id'];

        $statement = $connection->prepare(
            'INSERT INTO orders
                (customer_id, merchant_id, store_id, order_code, delivery_address, payment_method,
                 payment_status, order_status, subtotal, delivery_fee, total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->bind_param(
            'iiisssssddd',
            $customerId,
            $merchantId,
            $storeId,
            $orderCode,
            $deliveryAddress,
            $paymentMethod,
            $paymentStatus,
            $orderStatus,
            $subtotal,
            $deliveryFee,
            $total
        );
        $statement->execute();
        $orderId = (int) $connection->insert_id;

        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];
            $price = (float) $item['product_price'];
            $lineSubtotal = $price * $quantity;
            $productId = (int) $item['product_id'];
            $productName = (string) $item['product_name'];

            $itemStatement = $connection->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, quantity, price, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $itemStatement->bind_param('iisidd', $orderId, $productId, $productName, $quantity, $price, $lineSubtotal);
            $itemStatement->execute();

            $stockStatement = $connection->prepare(
                'UPDATE products
                 SET stock = stock - ?,
                     status = CASE WHEN stock - ? <= 0 THEN ? ELSE status END
                 WHERE id = ? AND status = ? AND stock >= ?'
            );
            $outOfStock = 'Out of Stock';
            $available = 'Available';
            $stockStatement->bind_param('iisisi', $quantity, $quantity, $outOfStock, $productId, $available, $quantity);
            $stockStatement->execute();

            if ($stockStatement->affected_rows !== 1) {
                throw new RuntimeException($productName . ' stock changed before checkout. Please review your cart.');
            }
        }

        $cartId = (int) $firstItem['cart_id'];
        $clearCart = $connection->prepare('DELETE FROM cart_items WHERE cart_id = ?');
        $clearCart->bind_param('i', $cartId);
        $clearCart->execute();

        create_notification(
            $connection,
            (int) $firstItem['merchant_user_id'],
            'New order received',
            'Order ' . $orderCode . ' is waiting in your merchant orders.',
            'new_order'
        );

        $connection->commit();
        set_flash('success', 'Order placed successfully. Order code: ' . $orderCode);
        redirect_to('customer/tracking.php?order_id=' . $orderId);
    } catch (Throwable $exception) {
        $connection->rollback();
        set_flash('error', $exception->getMessage());
        redirect_to('customer/checkout.php');
    }
}

function customer_handle_profile_post(array $context): void
{
    if (!is_post_request()) {
        return;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to('customer/profile.php');
    }

    $customerId = (int) $context['customer']['id'];
    $address = optional_string('default_address');
    $statement = db()->prepare('UPDATE customers SET default_address = ? WHERE id = ?');
    $statement->bind_param('si', $address, $customerId);
    $statement->execute();

    set_flash('success', 'Default delivery address updated.');
    redirect_to('customer/profile.php');
}

function customer_order_for_customer(int $orderId, int $customerId): ?array
{
    return customer_fetch_one(
        'SELECT
            o.*,
            s.store_name,
            s.address AS store_address,
            r.vehicle_type,
            ru.full_name AS rider_name
         FROM orders o
         INNER JOIN stores s ON s.id = o.store_id
         LEFT JOIN riders r ON r.id = o.rider_id
         LEFT JOIN users ru ON ru.id = r.user_id
         WHERE o.id = ? AND o.customer_id = ?
         LIMIT 1',
        'ii',
        [$orderId, $customerId]
    );
}

function customer_order_items(int $orderId): array
{
    return customer_fetch_all(
        'SELECT product_name, quantity, price, subtotal
         FROM order_items
         WHERE order_id = ?
         ORDER BY id ASC',
        'i',
        [$orderId]
    );
}

function customer_page_start(string $title, string $active, array $context): void
{
    $user = $context['user'];
    $customer = $context['customer'];
    $cartCount = customer_cart_count((int) $customer['id']);
    $flashMessages = get_flash_messages();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | Honestbee Customer</title>
        <link rel="stylesheet" href="<?= e(app_url('assets/css/customer.css')) ?>">
    </head>
    <body class="customer-body">
        <div class="customer-shell">
            <aside class="customer-sidebar">
                <a class="customer-brand" href="<?= e(app_url('customer/dashboard.php')) ?>">
                    <span class="brand-mark">hb</span>
                    <span>
                        <strong>Honestbee</strong>
                        <small>Customer</small>
                    </span>
                </a>

                <nav class="customer-nav" aria-label="Customer navigation">
                    <?php foreach (customer_nav_items() as $key => $item): ?>
                        <a class="<?= e($key === $active ? 'is-active' : '') ?>" href="<?= e(app_url($item['href'])) ?>">
                            <?= e($item['label']) ?>
                            <?php if ($key === 'cart' && $cartCount > 0): ?>
                                <span class="nav-pill"><?= e($cartCount) ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <form method="post" action="<?= e(app_url('logout.php')) ?>" class="logout-form">
                    <?= csrf_field() ?>
                    <button type="submit">Log out</button>
                </form>
            </aside>

            <main class="customer-main">
                <header class="customer-topbar">
                    <div>
                        <p class="eyebrow">Honestbee Web</p>
                        <h1><?= e($title) ?></h1>
                    </div>
                    <div class="customer-user">
                        <span><?= e($user['full_name']) ?></span>
                        <small><?= e($user['email']) ?></small>
                    </div>
                </header>

                <?php foreach ($flashMessages as $message): ?>
                    <div class="<?= e(flash_class((string) $message['type'])) ?>"><?= e($message['message']) ?></div>
                <?php endforeach; ?>
    <?php
}

function customer_page_end(): void
{
    ?>
            </main>
        </div>
    </body>
    </html>
    <?php
}
