<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');
admin_handle_user_status_post($admin);
redirect_to('admin/users.php');
