<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/customer.php';

$context = require_customer_context();
$customerId = (int) $context['customer']['id'];
$items = customer_cart_items($customerId);
$summary = customer_cart_summary($items);

customer_page_start('Cart', 'cart', $context);
?>
<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Your Cart</h2>
                    <p>Cart items are stored in the database and tied to your customer account.</p>
                </div>
                <a class="btn btn-secondary" href="<?= e(app_url('customer/stores.php')) ?>">Continue shopping</a>
            </div>

            <?php if ($items === []): ?>
                <div class="cart-list">
                    <article class="placeholder-card">
                        <h3>Your cart is empty</h3>
                        <p>Browse open stores and add available products.</p>
                        <a class="btn btn-primary" href="<?= e(app_url('customer/stores.php')) ?>">Browse stores</a>
                    </article>
                </div>
            <?php else: ?>
                <div class="cart-list">
                    <?php foreach ($items as $item): ?>
                        <?php
                        $linePrice = (float) $item['product_price'];
                        $lineTotal = $linePrice * (int) $item['quantity'];
                        $isAvailable = customer_product_is_available($item);
                        ?>
                        <article class="cart-card">
                            <div>
                                <h3><?= e($item['product_name']) ?></h3>
                                <p><?= e($item['store_name']) ?></p>
                                <div class="cart-meta">
                                    <strong><?= e(customer_money($linePrice)) ?></strong>
                                    <span>Stock: <?= e($item['stock']) ?></span>
                                    <span>Line: <?= e(customer_money($lineTotal)) ?></span>
                                    <?= customer_status_badge($isAvailable ? 'Available' : 'Unavailable') ?>
                                </div>
                            </div>
                            <div class="quantity-actions">
                                <form method="post" action="<?= e(app_url('customer/cart-action.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_item_id" value="<?= e($item['cart_item_id']) ?>">
                                    <input type="hidden" name="quantity" value="<?= e(max(0, (int) $item['quantity'] - 1)) ?>">
                                    <button type="submit" class="btn btn-secondary">-</button>
                                </form>

                                <form method="post" action="<?= e(app_url('customer/cart-action.php')) ?>" class="inline-actions">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_item_id" value="<?= e($item['cart_item_id']) ?>">
                                    <label>
                                        Quantity
                                        <input type="number" name="quantity" min="1" max="<?= e(max(1, (int) $item['stock'])) ?>" value="<?= e($item['quantity']) ?>">
                                    </label>
                                    <button type="submit" class="btn btn-primary">Update</button>
                                </form>

                                <form method="post" action="<?= e(app_url('customer/cart-action.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_item_id" value="<?= e($item['cart_item_id']) ?>">
                                    <input type="hidden" name="quantity" value="<?= e((int) $item['quantity'] + 1) ?>">
                                    <button type="submit" class="btn btn-secondary">+</button>
                                </form>

                                <form method="post" action="<?= e(app_url('customer/cart-action.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_item_id" value="<?= e($item['cart_item_id']) ?>">
                                    <button type="submit" class="btn btn-danger">Remove</button>
                                </form>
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
                    <h2>Summary</h2>
                    <p>Checkout is limited to one store at a time.</p>
                </div>
            </div>
            <div class="summary-list">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= e(customer_money($summary['subtotal'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Delivery fee</span>
                    <strong><?= e(customer_money($summary['delivery_fee'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Total</span>
                    <strong><?= e(customer_money($summary['total'])) ?></strong>
                </div>
            </div>
            <div class="plain-list">
                <?php if ($items === []): ?>
                    <p>Add products before checkout.</p>
                <?php elseif ((int) $summary['store_count'] > 1): ?>
                    <div class="notice notice-warning">Please checkout items from one store at a time.</div>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= e(app_url('customer/checkout.php')) ?>">Proceed to checkout</a>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</section>
<?php customer_page_end(); ?>
