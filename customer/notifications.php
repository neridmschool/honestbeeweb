<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
$userId = (int) $context['user']['id'];

$notifications = customer_fetch_all(
    'SELECT title, message, type, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 30',
    'i',
    [$userId]
);

customer_page_start('Notifications', 'notifications', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Notifications</h2>
            <p>System messages for your customer account.</p>
        </div>
    </div>

    <?php if ($notifications === []): ?>
        <div class="plain-list">
            <article class="placeholder-card">
                <h3>No notifications yet</h3>
                <p>Order and account updates will appear here when available.</p>
            </article>
        </div>
    <?php else: ?>
        <div class="plain-list">
            <?php foreach ($notifications as $notification): ?>
                <article class="order-card">
                    <div>
                        <h3><?= e($notification['title']) ?></h3>
                        <p><?= e($notification['message']) ?></p>
                    </div>
                    <div class="order-meta">
                        <span class="category-pill"><?= e($notification['type'] ?? 'general') ?></span>
                        <?= customer_status_badge((int) $notification['is_read'] === 1 ? 'Read' : 'Unread') ?>
                        <span><?= e(customer_format_datetime($notification['created_at'])) ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php customer_page_end(); ?>
