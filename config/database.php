<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function database_env(string $key, string $default): string
{
    $value = getenv($key);

    return $value === false ? $default : $value;
}

define('DB_HOST', database_env('HONESTBEE_DB_HOST', 'localhost'));
define('DB_USERNAME', database_env('HONESTBEE_DB_USERNAME', 'root'));
define('DB_PASSWORD', database_env('HONESTBEE_DB_PASSWORD', ''));
define('DB_NAME', database_env('HONESTBEE_DB_NAME', 'honestbeeweb'));
define('DB_CHARSET', 'utf8mb4');

function get_database_connection(): mysqli
{
    static $connection = null;

    if ($connection instanceof mysqli) {
        return $connection;
    }

    try {
        $connection = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $connection->set_charset(DB_CHARSET);
    } catch (mysqli_sql_exception $exception) {
        http_response_code(500);
        exit('Database connection failed. Please check XAMPP MySQL and the honestbeeweb database. Error: ' . $exception->getMessage());
    }

    return $connection;
}

function db(): mysqli
{
    return get_database_connection();
}
