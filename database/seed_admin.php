<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$email = 'admin@honestbee.test';
$plainPassword = 'admin123';
$fullName = 'Honestbee Admin';
$role = 'admin';
$status = 'approved';

$connection = get_database_connection();

$existingAdmin = $connection->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$existingAdmin->bind_param('s', $email);
$existingAdmin->execute();
$existingAdmin->store_result();

if ($existingAdmin->num_rows > 0) {
    echo "Admin seed skipped. The admin account already exists.\n";
    exit;
}

$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

$createAdmin = $connection->prepare(
    'INSERT INTO users (full_name, email, phone, password, role, status) VALUES (?, ?, NULL, ?, ?, ?)'
);
$createAdmin->bind_param('sssss', $fullName, $email, $hashedPassword, $role, $status);
$createAdmin->execute();

echo "Admin seed complete.\n";
echo "Email: {$email}\n";
echo "Password: {$plainPassword}\n";
