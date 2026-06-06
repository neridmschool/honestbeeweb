<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

$admin = require_role('admin');

admin_page_start('Settings', 'settings', $admin);
?>
<section class="placeholder-grid">
    <article class="placeholder-card">
        <h3>Project</h3>
        <p>Honestbee Web runs on PHP, MySQL, HTML, CSS, JavaScript, and XAMPP.</p>
    </article>
    <article class="placeholder-card">
        <h3>Default Payment</h3>
        <p>Cash on Delivery is the active payment flow. Riders confirm COD before orders become paid.</p>
    </article>
    <article class="placeholder-card">
        <h3>Settings Forms</h3>
        <p>No admin settings form is added in Phase 8 because monitoring is read-only and should not create dead controls.</p>
    </article>
</section>
<?php admin_page_end(); ?>
