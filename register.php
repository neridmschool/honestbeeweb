<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

function normalize_registration_role(string $role): string
{
    return in_array($role, ['customer', 'merchant', 'rider'], true) ? $role : 'customer';
}

function require_value(string $value, string $label, array &$errors): void
{
    if ($value === '') {
        $errors[] = $label . ' is required.';
    }
}

function create_user_record(
    mysqli $connection,
    string $fullName,
    string $email,
    ?string $phone,
    string $passwordHash,
    string $role,
    string $status
): int {
    $statement = $connection->prepare(
        'INSERT INTO users (full_name, email, phone, password, role, status)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $statement->bind_param('ssssss', $fullName, $email, $phone, $passwordHash, $role, $status);
    $statement->execute();

    return (int) $connection->insert_id;
}

function create_approval_record(mysqli $connection, int $userId, string $role): void
{
    $status = 'pending';
    $statement = $connection->prepare(
        'INSERT INTO approvals (user_id, role, status) VALUES (?, ?, ?)'
    );
    $statement->bind_param('iss', $userId, $role, $status);
    $statement->execute();
}

function create_customer_account(mysqli $connection, int $userId, ?string $address): void
{
    $statement = $connection->prepare(
        'INSERT INTO customers (user_id, default_address) VALUES (?, ?)'
    );
    $statement->bind_param('is', $userId, $address);
    $statement->execute();

    $customerId = (int) $connection->insert_id;
    $cartStatement = $connection->prepare('INSERT INTO carts (customer_id) VALUES (?)');
    $cartStatement->bind_param('i', $customerId);
    $cartStatement->execute();
}

function create_merchant_application(mysqli $connection, int $userId): void
{
    $storeName = post_string('store_name');
    $storeCategory = post_string('store_category');
    $storeAddress = post_string('store_address');
    $openingTime = optional_string('opening_time');
    $closingTime = optional_string('closing_time');
    $permitFile = optional_string('permit_file');
    $approvalStatus = 'pending';

    $statement = $connection->prepare(
        'INSERT INTO merchants
            (user_id, store_name, store_category, store_address, opening_time, closing_time, permit_file, approval_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->bind_param(
        'isssssss',
        $userId,
        $storeName,
        $storeCategory,
        $storeAddress,
        $openingTime,
        $closingTime,
        $permitFile,
        $approvalStatus
    );
    $statement->execute();
    create_approval_record($connection, $userId, 'merchant');
    notify_admin_users(
        $connection,
        'Merchant application pending',
        $storeName . ' submitted a merchant application for review.',
        'admin_pending_application'
    );
}

function create_rider_application(mysqli $connection, int $userId): void
{
    $vehicleType = post_string('vehicle_type');
    $licenseNumber = post_string('license_number');
    $licenseFile = optional_string('license_file');
    $availabilityStatus = 'available';
    $approvalStatus = 'pending';

    $statement = $connection->prepare(
        'INSERT INTO riders
            (user_id, vehicle_type, license_number, license_file, availability_status, approval_status)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $statement->bind_param(
        'isssss',
        $userId,
        $vehicleType,
        $licenseNumber,
        $licenseFile,
        $availabilityStatus,
        $approvalStatus
    );
    $statement->execute();
    create_approval_record($connection, $userId, 'rider');
    notify_admin_users(
        $connection,
        'Rider application pending',
        'A rider application for ' . $vehicleType . ' delivery is waiting for review.',
        'admin_pending_application'
    );
}

if (is_logged_in()) {
    $user = current_user();

    if ($user !== null) {
        redirect_by_role($user);
    }
}

$selectedRole = normalize_registration_role((string) ($_GET['role'] ?? 'customer'));
$errors = [];

if (is_post_request()) {
    $selectedRole = normalize_registration_role(post_string('role'));
    $fullName = post_string('full_name');
    $email = post_string('email');
    $phone = optional_string('phone');
    $password = post_string('password');
    $confirmPassword = post_string('confirm_password');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Please try again.';
    }

    require_value($fullName, 'Full name', $errors);
    require_value($email, 'Email', $errors);
    require_value((string) $phone, 'Phone', $errors);
    require_value($password, 'Password', $errors);
    require_value($confirmPassword, 'Confirm password', $errors);

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if ($password !== '' && strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }

    if ($selectedRole === 'merchant') {
        require_value(post_string('store_name'), 'Store name', $errors);
        require_value(post_string('store_category'), 'Store category', $errors);
        require_value(post_string('store_address'), 'Store address', $errors);
    }

    if ($selectedRole === 'rider') {
        require_value(post_string('vehicle_type'), 'Vehicle type', $errors);
        require_value(post_string('license_number'), 'License number', $errors);
    }

    if ($errors === []) {
        try {
            if (email_exists($email)) {
                $errors[] = 'That email is already registered.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                if ($passwordHash === false) {
                    $errors[] = 'Could not secure the password. Please try again.';
                } else {
                    $connection = db();
                    $connection->begin_transaction();

                    $status = $selectedRole === 'customer' ? 'approved' : 'pending';
                    $userId = create_user_record($connection, $fullName, $email, $phone, $passwordHash, $selectedRole, $status);

                    if ($selectedRole === 'customer') {
                        create_customer_account($connection, $userId, optional_string('default_address'));
                        $connection->commit();
                        set_flash('success', 'Customer registration complete. You can now log in.');
                        redirect_to('login.php');
                    }

                    if ($selectedRole === 'merchant') {
                        create_merchant_application($connection, $userId);
                        $connection->commit();
                        set_flash('success', 'Merchant application submitted. Please wait for admin approval.');
                        redirect_to('pending.php?role=merchant');
                    }

                    create_rider_application($connection, $userId);
                    $connection->commit();
                    set_flash('success', 'Rider application submitted. Please wait for admin approval.');
                    redirect_to('pending.php?role=rider');
                }
            }
        } catch (mysqli_sql_exception $exception) {
            if (isset($connection) && $connection instanceof mysqli) {
                $connection->rollback();
            }

            $errors[] = 'Registration is unavailable right now. Please check the database connection and schema.';
        }
    }
}

$flashMessages = get_flash_messages();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | Honestbee Web</title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/auth.css')) ?>">
    <script src="<?= e(app_url('assets/js/register.js')) ?>" defer></script>
</head>
<body class="auth-page">
    <main class="auth-shell auth-shell-wide">
        <section class="auth-panel auth-panel-copy">
            <p class="eyebrow">Join Honestbee Web</p>
            <h1>One account flow for customers, merchants, and riders.</h1>
            <p>Customers can start immediately. Merchants and riders are reviewed by admin before dashboard access.</p>
        </section>

        <section class="auth-panel auth-card">
            <div class="form-heading">
                <p class="eyebrow">Create access</p>
                <h2>Register</h2>
            </div>

            <?php foreach ($flashMessages as $message): ?>
                <div class="<?= e(flash_class((string) $message['type'])) ?>"><?= e($message['message']) ?></div>
            <?php endforeach; ?>

            <?php foreach ($errors as $error): ?>
                <div class="notice notice-error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="post" action="<?= e(app_url('register.php')) ?>" class="stacked-form" data-register-form>
                <?= csrf_field() ?>

                <fieldset class="role-picker">
                    <legend>Account type</legend>

                    <label>
                        <input type="radio" name="role" value="customer" <?= selected_role($selectedRole, 'customer') ?>>
                        <span>Customer</span>
                    </label>

                    <label>
                        <input type="radio" name="role" value="merchant" <?= selected_role($selectedRole, 'merchant') ?>>
                        <span>Merchant</span>
                    </label>

                    <label>
                        <input type="radio" name="role" value="rider" <?= selected_role($selectedRole, 'rider') ?>>
                        <span>Rider</span>
                    </label>
                </fieldset>

                <div class="form-grid">
                    <label>
                        Full name
                        <input type="text" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" autocomplete="name" required>
                    </label>

                    <label>
                        Email
                        <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email" required>
                    </label>

                    <label>
                        Phone
                        <input type="tel" name="phone" value="<?= e($_POST['phone'] ?? '') ?>" autocomplete="tel" required>
                    </label>

                    <label>
                        Password
                        <input type="password" name="password" autocomplete="new-password" minlength="6" required>
                    </label>

                    <label>
                        Confirm password
                        <input type="password" name="confirm_password" autocomplete="new-password" minlength="6" required>
                    </label>
                </div>

                <section class="<?= e(active_role_class($selectedRole, 'customer')) ?>" data-role-section="customer">
                    <h3>Customer details</h3>
                    <label>
                        Default address
                        <textarea name="default_address" rows="3"><?= e($_POST['default_address'] ?? '') ?></textarea>
                    </label>
                </section>

                <section class="<?= e(active_role_class($selectedRole, 'merchant')) ?>" data-role-section="merchant">
                    <h3>Merchant application</h3>
                    <div class="form-grid">
                        <label>
                            Store name
                            <input type="text" name="store_name" value="<?= e($_POST['store_name'] ?? '') ?>">
                        </label>

                        <label>
                            Store category
                            <input type="text" name="store_category" value="<?= e($_POST['store_category'] ?? '') ?>">
                        </label>

                        <label class="full-span">
                            Store address
                            <textarea name="store_address" rows="3"><?= e($_POST['store_address'] ?? '') ?></textarea>
                        </label>

                        <label>
                            Opening time
                            <input type="time" name="opening_time" value="<?= e($_POST['opening_time'] ?? '') ?>">
                        </label>

                        <label>
                            Closing time
                            <input type="time" name="closing_time" value="<?= e($_POST['closing_time'] ?? '') ?>">
                        </label>

                        <label class="full-span">
                            Permit file path or note
                            <input type="text" name="permit_file" value="<?= e($_POST['permit_file'] ?? '') ?>" placeholder="Upload handling will be added later">
                        </label>
                    </div>
                </section>

                <section class="<?= e(active_role_class($selectedRole, 'rider')) ?>" data-role-section="rider">
                    <h3>Rider application</h3>
                    <div class="form-grid">
                        <label>
                            Vehicle type
                            <input type="text" name="vehicle_type" value="<?= e($_POST['vehicle_type'] ?? '') ?>">
                        </label>

                        <label>
                            License number
                            <input type="text" name="license_number" value="<?= e($_POST['license_number'] ?? '') ?>">
                        </label>

                        <label class="full-span">
                            License file path or note
                            <input type="text" name="license_file" value="<?= e($_POST['license_file'] ?? '') ?>" placeholder="Upload handling will be added later">
                        </label>
                    </div>
                </section>

                <button type="submit" class="primary-action">Submit registration</button>
            </form>

            <p class="form-footer">
                Already registered? <a href="<?= e(app_url('login.php')) ?>">Log in</a>
            </p>
        </section>
    </main>
</body>
</html>
