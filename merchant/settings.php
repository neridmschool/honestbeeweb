<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/merchant.php';

$context = require_merchant_context();
$merchant = $context['merchant'];
$store = $context['store'];

merchant_page_start('Merchant Settings', 'settings', $context);
?>
<section class="placeholder-grid">
    <article class="placeholder-card">
        <h3>Account Status</h3>
        <p>Your merchant application is <?= e($merchant['approval_status']) ?> and your user account is <?= e($merchant['user_status']) ?>.</p>
    </article>
    <article class="placeholder-card">
        <h3>Store Status</h3>
        <p><?= e($store['store_name']) ?> is currently <?= e($store['status']) ?>. Change this from Store Profile.</p>
    </article>
    <article class="placeholder-card">
        <h3>Uploads</h3>
        <p>Product and store images use URL/path fields for now. Safe file uploads are reserved for a later phase.</p>
    </article>
</section>
<?php merchant_page_end(); ?>
