<?php
declare(strict_types=1);

// Load database configuration.
$envFile = dirname(__DIR__) . '/.env';
$env = [];

if (is_file($envFile)) {
    $env = parse_ini_file($envFile, false, INI_SCANNER_RAW);

    if ($env === false) {
        throw new RuntimeException('Invalid environment configuration.');
    }

    foreach ($env as $key => $value) {
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST');
    $name = getenv('DB_NAME');
    $user = getenv('DB_USER');
    $pass = getenv('DB_PASS');
    $port = getenv('DB_PORT');

    // Validate database configuration.
    if (
        $host === false || $host === '' ||
        $name === false || $name === '' ||
        $user === false || $user === '' ||
        $pass === false ||
        $port === false ||
        filter_var($port, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 1,
                'max_range' => 65535
            ]
        ]) === false
    ) {
        throw new RuntimeException('Database configuration is missing or invalid.');
    }

    // Establish a secure PDO connection.
    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
    } catch (PDOException $e) {
        throw new RuntimeException('Database connection failed.');
    }

    return $pdo;
}
