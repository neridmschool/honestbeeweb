<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');
$adminId = (int) $admin['id'];

if (is_post_request()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect_to('admin/notifications.php');
    }

    if (post_string('action') === 'mark_all_read') {
        $connection = db();
        $statement = $connection->prepare(
            'UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0'
        );
        $statement->bind_param('i', $adminId);
        $statement->execute();
        set_flash('success', 'Admin notifications marked read.');
    }

    redirect_to('admin/notifications.php');
}

$summary = [
    'Unread' => admin_count('SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0', 'i', [$adminId]),
    'All notifications' => admin_count('SELECT COUNT(*) AS total FROM notifications WHERE user_id = ?', 'i', [$adminId]),
    'Pending merchants' => admin_count("SELECT COUNT(*) AS total FROM merchants WHERE approval_status = 'pending'"),
    'Pending riders' => admin_count("SELECT COUNT(*) AS total FROM riders WHERE approval_status = 'pending'"),
];

$notifications = admin_fetch_all(
    'SELECT title, message, type, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 60',
    'i',
    [$adminId]
);

$pendingApplications = admin_fetch_all(
    "SELECT a.role, a.status, a.created_at, u.full_name, u.email
     FROM approvals a
     INNER JOIN users u ON u.id = a.user_id
     WHERE a.status = 'pending'
     ORDER BY a.created_at DESC
     LIMIT 12"
);

admin_page_start('Notifications', 'notifications', $admin);
?>
<section class="stat-grid">
    <?php foreach ($summary as $label => $value): ?>
        <article class="stat-card">
            <span><?= e($label) ?></span>
            <strong><?= e($value) ?></strong>
        </article>
    <?php endforeach; ?>
</section>

<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Admin Notifications</h2>
                    <p>System messages for this admin account.</p>
                </div>
                <form method="post" action="<?= e(app_url('admin/notifications.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit" class="btn btn-secondary">Mark all read</button>
                </form>
            </div>

            <?php if ($notifications === []): ?>
                <div class="plain-list">
                    <article class="placeholder-card">
                        <h3>No notifications yet</h3>
                        <p>Pending applications and system messages will appear here when available.</p>
                    </article>
                </div>
            <?php else: ?>
                <div class="notification-list">
                    <?php foreach ($notifications as $notification): ?>
                        <article class="notification-card <?= (int) $notification['is_read'] === 0 ? 'is-unread' : '' ?>">
                            <div>
                                <h3><?= e($notification['title']) ?></h3>
                                <p><?= e($notification['message']) ?></p>
                            </div>
                            <div class="notification-meta">
                                <span><?= e($notification['type'] ?? 'general') ?></span>
                                <?= admin_status_badge((int) $notification['is_read'] === 1 ? 'read' : 'unread') ?>
                                <span><?= e(admin_format_datetime($notification['created_at'])) ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Pending Applications</h2>
                    <p>Live approval queue for admin review.</p>
                </div>
                <a class="btn btn-secondary" href="<?= e(app_url('admin/approvals.php')) ?>">Open queue</a>
            </div>
            <div class="metric-list">
                <?php if ($pendingApplications === []): ?>
                    <p class="empty-state">No pending applications.</p>
                <?php endif; ?>
                <?php foreach ($pendingApplications as $application): ?>
                    <article class="activity-item">
                        <strong><?= e($application['full_name']) ?></strong>
                        <p><?= e($application['email']) ?></p>
                        <span><?= admin_role_badge((string) $application['role']) ?> <?= admin_status_badge($application['status']) ?> <?= e(admin_format_datetime($application['created_at'])) ?></span>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </aside>
</section>
<?php admin_page_end(); ?>
