<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/rider.php';

$context = require_rider_context();
$userId = (int) $context['user']['id'];

$notifications = rider_fetch_all(
    'SELECT title, message, type, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 30',
    'i',
    [$userId]
);

rider_page_start('Notifications', 'notifications', $context);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div>
            <h2>Notifications</h2>
            <p>Delivery and account messages for your rider account.</p>
        </div>
    </div>

    <?php if ($notifications === []): ?>
        <div class="plain-list">
            <article class="placeholder-card">
                <h3>No notifications yet</h3>
                <p>Delivery updates and admin messages will appear here when available.</p>
            </article>
        </div>
    <?php else: ?>
        <div class="plain-list">
            <?php foreach ($notifications as $notification): ?>
                <article class="delivery-card">
                    <div>
                        <h3><?= e($notification['title']) ?></h3>
                        <p><?= e($notification['message']) ?></p>
                    </div>
                    <div class="delivery-meta">
                        <span><?= e($notification['type'] ?? 'general') ?></span>
                        <?= rider_status_badge((int) $notification['is_read'] === 1 ? 'read' : 'unread') ?>
                        <span><?= e(rider_format_datetime($notification['created_at'])) ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php rider_page_end(); ?>
