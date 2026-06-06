<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
$storeId = (int) ($_GET['id'] ?? 0);

$store = customer_fetch_one(
    'SELECT
        s.id,
        s.store_name,
        s.category,
        s.address,
        s.opening_time,
        s.closing_time,
        s.status,
        s.image
     FROM stores s
     INNER JOIN merchants m ON m.id = s.merchant_id
     INNER JOIN users mu ON mu.id = m.user_id
     WHERE s.id = ? AND s.status = ? AND m.approval_status = ? AND mu.status = ?
     LIMIT 1',
    'isss',
    [$storeId, 'open', 'approved', 'approved']
);

if ($store === null) {
    set_flash('error', 'Store was not found or is currently closed.');
    redirect_to('customer/stores.php');
}

$products = customer_fetch_all(
    'SELECT id, name, description, category, price, stock, image, status
     FROM products
     WHERE store_id = ?
     ORDER BY
        CASE status
            WHEN ? THEN 1
            WHEN ? THEN 2
            ELSE 3
        END,
        name ASC',
    'iss',
    [$storeId, 'Available', 'Out of Stock']
);

$returnTo = 'customer/store.php?id=' . $storeId;

customer_page_start($store['store_name'], 'stores', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <p class="eyebrow"><?= e($store['category'] ?? 'Store') ?></p>
            <h2><?= e($store['store_name']) ?></h2>
            <p><?= e($store['address'] ?? 'Address not set') ?></p>
        </div>
        <?= customer_status_badge($store['status']) ?>
    </div>
    <div class="plain-list">
        <div class="card-meta">
            <span>Opens: <?= e($store['opening_time'] ?? 'Any time') ?></span>
            <span>Closes: <?= e($store['closing_time'] ?? 'Open schedule') ?></span>
        </div>
    </div>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Products</h2>
            <p>Only available items with stock can be added to cart.</p>
        </div>
        <a class="btn btn-secondary" href="<?= e(app_url('customer/stores.php')) ?>">Back to stores</a>
    </div>
    <?php if ($products === []): ?>
        <div class="product-grid">
            <article class="placeholder-card">
                <h3>No products yet</h3>
                <p>This merchant has not added products for customer browsing.</p>
            </article>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <?php $canAdd = (string) $product['status'] === 'Available' && (int) $product['stock'] > 0; ?>
                <article class="product-card">
                    <div class="product-media">
                        <?php if (!empty($product['image'])): ?>
                            <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
                        <?php else: ?>
                            <span><?= e($product['category'] ?? 'Product') ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3><?= e($product['name']) ?></h3>
                        <p><?= e($product['description'] ?? 'No description yet.') ?></p>
                    </div>
                    <div class="product-meta">
                        <strong><?= e(customer_money($product['price'])) ?></strong>
                        <span>Stock: <?= e($product['stock']) ?></span>
                        <?= customer_status_badge($product['status']) ?>
                    </div>
                    <?php if ($canAdd): ?>
                        <form method="post" action="<?= e(app_url('customer/cart-action.php')) ?>" class="inline-actions">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                            <label>
                                Quantity
                                <input type="number" name="quantity" min="1" max="<?= e($product['stock']) ?>" value="1">
                            </label>
                            <button type="submit" class="btn btn-primary">Add to cart</button>
                        </form>
                    <?php else: ?>
                        <div class="notice notice-warning">This product cannot be added right now.</div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php customer_page_end(); ?>
