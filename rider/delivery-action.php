<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/rider.php';

$context = require_rider_context();
rider_handle_delivery_post($context);

redirect_to('rider/dashboard.php');
