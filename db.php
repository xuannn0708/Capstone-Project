<?php
/**
 * Shared PDO and MySQLi connections for the Wasmer-hosted app.
 * Wasmer injects DB_* values when the managed database is attached.
 */
function database_config(): array
{
    $values = [];
    foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USERNAME', 'DB_PASSWORD'] as $key) {
        $value = getenv($key);
        if ($value === false || $value === '') {
            throw new RuntimeException('Missing required database environment variable: ' . $key);
        }
        $values[$key] = $value;
    }

    $port = filter_var($values['DB_PORT'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);
    if ($port === false) {
        throw new RuntimeException('DB_PORT must be a valid TCP port.');
    }

    return [
        'host' => $values['DB_HOST'],
        'port' => $port,
        'name' => $values['DB_NAME'],
        'username' => $values['DB_USERNAME'],
        'password' => $values['DB_PASSWORD'],
    ];
}

function db_pdo(): PDO
{
    $db = database_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $db['host'], $db['port'], $db['name']
    );
    return new PDO($dsn, $db['username'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function db_mysqli(): mysqli
{
    $db = database_config();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $connection = new mysqli(
        $db['host'], $db['username'], $db['password'], $db['name'], $db['port']
    );
    $connection->set_charset('utf8mb4');
    return $connection;
}