<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$role = in_array((string) ($_GET['role'] ?? ''), ['merchant', 'rider'], true)
    ? (string) $_GET['role']
    : 'application';

$flashMessages = get_flash_messages();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pending Approval | Honestbee Web</title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/auth.css')) ?>">
</head>
<body class="auth-page">
    <main class="status-shell">
        <section class="status-card">
            <p class="eyebrow">Application pending</p>
            <h1>Your <?= e($role) ?> account is waiting for admin approval.</h1>

            <?php foreach ($flashMessages as $message): ?>
                <div class="<?= e(flash_class((string) $message['type'])) ?>"><?= e($message['message']) ?></div>
            <?php endforeach; ?>

            <p>Once approved, you can log in and access your assigned dashboard. Pending merchants and riders cannot access dashboards yet.</p>
            <div class="action-row">
                <a class="secondary-action" href="<?= e(app_url('login.php')) ?>">Back to login</a>
                <a class="text-action" href="<?= e(app_url('register.php')) ?>">Submit another registration</a>
            </div>
        </section>
    </main>
</body>
</html>
