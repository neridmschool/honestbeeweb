<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/merchant.php';

$context = require_merchant_context();
$merchant = $context['merchant'];
$store = $context['store'];
$merchantId = (int) $merchant['id'];
$storeId = (int) $store['id'];

$products = merchant_fetch_all(
    'SELECT id, name, description, category, price, stock, image, status, created_at, updated_at
     FROM products
     WHERE merchant_id = ? AND store_id = ?
     ORDER BY updated_at DESC',
    'ii',
    [$merchantId, $storeId]
);

merchant_page_start('Product Management', 'products', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Add Product</h2>
            <p>Use an image path or URL for now. Real file uploads will be added only when safe.</p>
        </div>
    </div>
    <form method="post" action="<?= e(app_url('merchant/product-action.php')) ?>" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <label>
            Name
            <input type="text" name="name" required>
        </label>
        <label>
            Category
            <input type="text" name="category">
        </label>
        <label>
            Price
            <input type="number" name="price" min="0" step="0.01" value="0.00" required>
        </label>
        <label>
            Stock
            <input type="number" name="stock" min="0" step="1" value="0" required>
        </label>
        <label>
            Status
            <select name="status">
                <?php foreach (merchant_product_statuses() as $status): ?>
                    <option value="<?= e($status) ?>"><?= e($status) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Image path or URL
            <input type="text" name="image" placeholder="assets/images/product.jpg">
        </label>
        <label class="full-span">
            Description
            <textarea name="description" rows="3"></textarea>
        </label>
        <div class="inline-actions full-span">
            <button type="submit" class="btn btn-primary">Add product</button>
        </div>
    </form>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Your Products</h2>
            <p>Edit stock, price, status, and details for products owned by your store only.</p>
        </div>
    </div>
    <?php if ($products === []): ?>
        <div class="product-grid">
            <article class="placeholder-card">
                <h3>No products yet</h3>
                <p>Add your first grocery or food item above. Customer browsing begins in Phase 5.</p>
            </article>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <article class="product-card">
                    <div>
                        <h3><?= e($product['name']) ?></h3>
                        <div class="product-meta">
                            <span><?= e(merchant_money($product['price'])) ?></span>
                            <span>Stock: <?= e($product['stock']) ?></span>
                            <?= merchant_status_badge($product['status']) ?>
                        </div>
                    </div>

                    <form method="post" action="<?= e(app_url('merchant/product-action.php')) ?>" class="product-actions">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                        <label>
                            Name
                            <input type="text" name="name" value="<?= e($product['name']) ?>" required>
                        </label>
                        <label>
                            Category
                            <input type="text" name="category" value="<?= e($product['category'] ?? '') ?>">
                        </label>
                        <label>
                            Price
                            <input type="number" name="price" min="0" step="0.01" value="<?= e($product['price']) ?>" required>
                        </label>
                        <label>
                            Stock
                            <input type="number" name="stock" min="0" step="1" value="<?= e($product['stock']) ?>" required>
                        </label>
                        <label>
                            Status
                            <select name="status">
                                <?php foreach (merchant_product_statuses() as $status): ?>
                                    <option value="<?= e($status) ?>" <?= (string) $product['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            Image path or URL
                            <input type="text" name="image" value="<?= e($product['image'] ?? '') ?>">
                        </label>
                        <label>
                            Description
                            <textarea name="description" rows="3"><?= e($product['description'] ?? '') ?></textarea>
                        </label>
                        <div class="inline-actions">
                            <button type="submit" class="btn btn-primary">Save changes</button>
                        </div>
                    </form>

                    <form method="post" action="<?= e(app_url('merchant/product-action.php')) ?>" class="inline-actions">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="deactivate">
                        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                        <button type="submit" class="btn btn-danger">Mark unavailable</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php merchant_page_end(); ?>
