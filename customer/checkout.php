<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
customer_handle_checkout_post($context);

$customer = $context['customer'];
$customerId = (int) $customer['id'];
$items = customer_cart_items($customerId);
$validation = customer_validate_checkout_items($items);
$canCheckout = $items !== [] && $validation['errors'] === [];
$deliveryAddress = (string) ($_POST['delivery_address'] ?? ($customer['default_address'] ?? ''));

customer_page_start('Checkout', 'cart', $context);
?>
<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Delivery and Payment</h2>
                    <p>Cash on Delivery is the default payment method for this phase.</p>
                </div>
                <a class="btn btn-secondary" href="<?= e(app_url('customer/cart.php')) ?>">Back to cart</a>
            </div>

            <?php foreach ($validation['errors'] as $error): ?>
                <div class="notice notice-warning"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="post" action="<?= e(app_url('customer/checkout.php')) ?>" class="form-grid">
                <?= csrf_field() ?>
                <label class="full-span">
                    Delivery address
                    <textarea name="delivery_address" rows="5" required><?= e($deliveryAddress) ?></textarea>
                </label>
                <label>
                    Payment method
                    <select name="payment_method">
                        <option value="Cash on Delivery" selected>Cash on Delivery</option>
                    </select>
                </label>
                <div class="inline-actions full-span">
                    <?php if ($canCheckout): ?>
                        <button type="submit" class="btn btn-primary">Place order</button>
                    <?php else: ?>
                        <a class="btn btn-secondary" href="<?= e(app_url('customer/cart.php')) ?>">Review cart</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    </div>

    <aside>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Order Summary</h2>
                    <p><?= e(count($items)) ?> cart line(s)</p>
                </div>
            </div>
            <div class="plain-list">
                <?php if ($items === []): ?>
                    <p>Your cart is empty.</p>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <article class="order-card">
                            <h3><?= e($item['product_name']) ?></h3>
                            <p><?= e($item['store_name']) ?></p>
                            <div class="order-meta">
                                <span>Qty <?= e($item['quantity']) ?></span>
                                <span><?= e(customer_money($item['product_price'])) ?></span>
                                <strong><?= e(customer_money((float) $item['product_price'] * (int) $item['quantity'])) ?></strong>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="summary-list">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= e(customer_money($validation['subtotal'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Delivery fee</span>
                    <strong><?= e(customer_money($validation['delivery_fee'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Total</span>
                    <strong><?= e(customer_money($validation['total'])) ?></strong>
                </div>
            </div>
        </section>
    </aside>
</section>
<?php customer_page_end(); ?>
