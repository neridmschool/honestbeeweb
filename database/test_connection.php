<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

header('Content-Type: text/plain; charset=utf-8');

$connection = get_database_connection();
$result = $connection->query('SELECT DATABASE() AS database_name, 1 AS connection_ok');
$row = $result->fetch_assoc();

echo "Database connection successful.\n";
echo 'Database: ' . ($row['database_name'] ?? DB_NAME) . "\n";
echo "Charset: utf8mb4\n";
