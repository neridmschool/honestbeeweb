<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/merchant.php';

$context = require_merchant_context();
merchant_handle_store_post($context);

$store = $context['store'];
merchant_page_start('Store Profile', 'store', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Store Details</h2>
            <p>Keep this profile current so customers see accurate store information later.</p>
        </div>
        <?= merchant_status_badge($store['status']) ?>
    </div>
    <form method="post" action="<?= e(app_url('merchant/store.php')) ?>" class="form-grid">
        <?= csrf_field() ?>
        <label>
            Store name
            <input type="text" name="store_name" value="<?= e($store['store_name']) ?>" required>
        </label>
        <label>
            Category
            <input type="text" name="category" value="<?= e($store['category'] ?? '') ?>">
        </label>
        <label>
            Opening time
            <input type="time" name="opening_time" value="<?= e($store['opening_time'] ?? '') ?>">
        </label>
        <label>
            Closing time
            <input type="time" name="closing_time" value="<?= e($store['closing_time'] ?? '') ?>">
        </label>
        <label>
            Store status
            <select name="status">
                <?php foreach (merchant_store_statuses() as $status): ?>
                    <option value="<?= e($status) ?>" <?= (string) $store['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Image path or URL
            <input type="text" name="image" value="<?= e($store['image'] ?? '') ?>" placeholder="Uploads will be handled in a later phase">
        </label>
        <label class="full-span">
            Store address
            <textarea name="address" rows="4"><?= e($store['address'] ?? '') ?></textarea>
        </label>
        <div class="inline-actions full-span">
            <button type="submit" class="btn btn-primary">Save store profile</button>
            <a class="btn btn-secondary" href="<?= e(app_url('merchant/dashboard.php')) ?>">Back to dashboard</a>
        </div>
    </form>
</section>
<?php merchant_page_end(); ?>
