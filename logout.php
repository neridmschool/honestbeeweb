<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (!is_post_request() || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('warning', 'Please use the logout button to end your session.');
    redirect_to('login.php');
}

logout_user();
redirect_to('login.php?logged_out=1');
