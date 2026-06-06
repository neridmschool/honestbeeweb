<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/merchant.php';

$context = require_merchant_context();
merchant_handle_product_post($context);
redirect_to('merchant/products.php');
