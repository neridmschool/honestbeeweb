<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');
admin_handle_approval_post($admin);
redirect_to('admin/approvals.php');
