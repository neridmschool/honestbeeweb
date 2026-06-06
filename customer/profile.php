<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
customer_handle_profile_post($context);

$customer = $context['customer'];
$user = $context['user'];

customer_page_start('Profile', 'profile', $context);
?>
<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Delivery Profile</h2>
                    <p>Checkout uses this address as the default delivery address.</p>
                </div>
            </div>
            <form method="post" action="<?= e(app_url('customer/profile.php')) ?>" class="form-grid">
                <?= csrf_field() ?>
                <label class="full-span">
                    Default delivery address
                    <textarea name="default_address" rows="5"><?= e($customer['default_address'] ?? '') ?></textarea>
                </label>
                <div class="inline-actions full-span">
                    <button type="submit" class="btn btn-primary">Save address</button>
                    <a class="btn btn-secondary" href="<?= e(app_url('customer/checkout.php')) ?>">Go to checkout</a>
                </div>
            </form>
        </section>
    </div>

    <aside>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Account</h2>
                    <p>Contact details from registration.</p>
                </div>
                <?= customer_status_badge($user['status']) ?>
            </div>
            <div class="plain-list">
                <div>
                    <strong><?= e($user['full_name']) ?></strong>
                    <p><?= e($user['email']) ?></p>
                </div>
                <p>Phone: <?= e($customer['phone'] ?? 'Not set') ?></p>
                <p>Customer since <?= e(customer_format_datetime($customer['created_at'])) ?></p>
            </div>
        </section>
    </aside>
</section>
<?php customer_page_end(); ?>
