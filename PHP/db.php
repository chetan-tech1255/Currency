<?php
mysqli_report(MYSQLI_REPORT_OFF);

$user = 'root';
$pass = '';
$dbName = 'user_system';

$configuredHost = getenv('DB_HOST') ?: '127.0.0.1';
$configuredPort = getenv('DB_PORT');

$targets = [];
if (!empty($configuredPort)) {
    $targets[] = [$configuredHost, (int) $configuredPort];
}

// XAMPP often uses 3306, but some setups move MySQL to 3307.
$targets[] = ['127.0.0.1', 3306];
$targets[] = ['localhost', 3306];
$targets[] = ['127.0.0.1', 3307];
$targets[] = ['localhost', 3307];

$targets = array_values(array_unique($targets, SORT_REGULAR));

$conn = null;
$bootstrapConn = null;

foreach ($targets as $target) {
    [$host, $port] = $target;

    $bootstrapConn = @mysqli_connect($host, $user, $pass, null, $port);
    if (!$bootstrapConn) {
        continue;
    }

    mysqli_query($bootstrapConn, "CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $conn = @mysqli_connect($host, $user, $pass, $dbName, $port);
    if ($conn) {
        break;
    }

    mysqli_close($bootstrapConn);
    $bootstrapConn = null;
}

if (!$conn) {
    die('Database connection failed. Please start MySQL in XAMPP and check port 3306/3307.');
}

mysqli_set_charset($conn, 'utf8mb4');

mysqli_query(
    $conn,
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(50) DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

mysqli_query(
    $conn,
    "CREATE TABLE IF NOT EXISTS remember_logins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_email VARCHAR(100) NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_remember_user_email (user_email),
        INDEX idx_remember_expires_at (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

mysqli_query(
    $conn,
    "CREATE TABLE IF NOT EXISTS password_reset_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_email VARCHAR(100) NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_reset_user_email (user_email),
        INDEX idx_reset_expires_at (expires_at),
        INDEX idx_reset_used_at (used_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

if ($bootstrapConn) {
    mysqli_close($bootstrapConn);
}
?>