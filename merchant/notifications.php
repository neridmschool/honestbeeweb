<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/merchant.php';

$context = require_merchant_context();
$userId = (int) $context['user']['id'];

$notifications = merchant_fetch_all(
    'SELECT title, message, type, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 40',
    'i',
    [$userId]
);

merchant_page_start('Merchant Notifications', 'notifications', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Notifications</h2>
            <p>Order and account messages for your merchant account.</p>
        </div>
    </div>

    <?php if ($notifications === []): ?>
        <div class="plain-list">
            <article class="placeholder-card">
                <h3>No notifications yet</h3>
                <p>New order and admin approval messages will appear here when available.</p>
            </article>
        </div>
    <?php else: ?>
        <div class="order-list">
            <?php foreach ($notifications as $notification): ?>
                <article class="order-card">
                    <div>
                        <h3><?= e($notification['title']) ?></h3>
                        <p><?= e($notification['message']) ?></p>
                    </div>
                    <div class="order-meta">
                        <span><?= e($notification['type'] ?? 'general') ?></span>
                        <?= merchant_status_badge((int) $notification['is_read'] === 1 ? 'read' : 'unread') ?>
                        <span><?= e(merchant_format_datetime($notification['created_at'])) ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php merchant_page_end(); ?>
