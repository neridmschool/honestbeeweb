<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/rider.php';

$context = require_rider_context();
rider_handle_profile_post($context);

$rider = $context['rider'];
$user = $context['user'];
$activeDelivery = rider_active_delivery((int) $rider['id']);

rider_page_start('Rider Profile', 'profile', $context);
?>
<section class="content-grid">
    <div>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Availability</h2>
                    <p>Available riders can accept Ready for Pickup orders.</p>
                </div>
                <?= rider_status_badge($rider['availability_status']) ?>
            </div>
            <?php if ($activeDelivery !== null): ?>
                <div class="notice notice-warning">You have an active delivery, so keep availability busy until delivery is complete.</div>
            <?php endif; ?>
            <form method="post" action="<?= e(app_url('rider/profile.php')) ?>" class="form-grid">
                <?= csrf_field() ?>
                <label>
                    Availability status
                    <select name="availability_status" <?= $activeDelivery !== null ? 'disabled' : '' ?>>
                        <?php foreach (rider_availability_statuses() as $status): ?>
                            <option value="<?= e($status) ?>" <?= (string) $rider['availability_status'] === $status ? 'selected' : '' ?>>
                                <?= e($status) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="inline-actions full-span">
                    <?php if ($activeDelivery === null): ?>
                        <button type="submit" class="btn btn-primary">Save availability</button>
                    <?php else: ?>
                        <a class="btn btn-secondary" href="<?= e(app_url('rider/active-trip.php')) ?>">Open active trip</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    </div>

    <aside>
        <section class="panel-card">
            <div class="panel-heading">
                <div>
                    <h2>Account</h2>
                    <p>Rider profile details.</p>
                </div>
                <?= rider_status_badge($rider['approval_status']) ?>
            </div>
            <div class="plain-list">
                <div>
                    <strong><?= e($user['full_name']) ?></strong>
                    <p><?= e($user['email']) ?></p>
                </div>
                <p>Phone: <?= e($rider['phone'] ?? 'Not set') ?></p>
                <p>Vehicle: <?= e($rider['vehicle_type'] ?? 'N/A') ?></p>
                <p>License: <?= e($rider['license_number'] ?? 'N/A') ?></p>
            </div>
        </section>
    </aside>
</section>
<?php rider_page_end(); ?>
