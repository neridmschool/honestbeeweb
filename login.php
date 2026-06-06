<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $user = current_user();

    if ($user !== null) {
        redirect_by_role($user);
    }
}

$errors = [];
$email = '';

if (isset($_GET['logged_out'])) {
    set_flash('success', 'You have been logged out.');
}

if (is_post_request()) {
    $email = post_string('email');
    $password = post_string('password');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Please try again.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Enter your password.';
    }

    if ($errors === []) {
        try {
            $user = find_user_by_email($email);

            if ($user === null || !password_verify($password, (string) $user['password'])) {
                $errors[] = 'Invalid email or password.';
            } elseif ((string) $user['status'] === 'suspended') {
                $errors[] = 'Your account is suspended. Please contact support.';
            } else {
                login_user($user);
                redirect_by_role($user);
            }
        } catch (mysqli_sql_exception $exception) {
            $errors[] = 'Login is unavailable right now. Please check the database connection.';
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
    <title>Login | Honestbee Web</title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/auth.css')) ?>">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-panel auth-panel-copy">
            <p class="eyebrow">Honestbee Web</p>
            <h1>Fresh food, groceries, and local stores in one calm flow.</h1>
            <p>Sign in to continue to your role-based workspace.</p>
        </section>

        <section class="auth-panel auth-card">
            <div class="form-heading">
                <p class="eyebrow">Welcome back</p>
                <h2>Log in</h2>
            </div>

            <?php foreach ($flashMessages as $message): ?>
                <div class="<?= e(flash_class((string) $message['type'])) ?>"><?= e($message['message']) ?></div>
            <?php endforeach; ?>

            <?php foreach ($errors as $error): ?>
                <div class="notice notice-error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="post" action="<?= e(app_url('login.php')) ?>" class="stacked-form">
                <?= csrf_field() ?>

                <label>
                    Email
                    <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
                </label>

                <label>
                    Password
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>

                <button type="submit" class="primary-action">Log in</button>
            </form>

            <p class="form-footer">
                New here? <a href="<?= e(app_url('register.php')) ?>">Create an account or application</a>
            </p>
        </section>
    </main>
</body>
</html>
