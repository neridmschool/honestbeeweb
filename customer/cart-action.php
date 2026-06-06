<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
customer_handle_cart_action($context);

redirect_to('customer/cart.php');
