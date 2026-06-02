<?php
// CLI script to create or promote an admin user.
// Usage:
//   php scripts/create_admin.php [email] [password]
// Or run without args and follow prompts.

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

require_once __DIR__ . '/../PHP/db.php';
require_once __DIR__ . '/../PHP/auth_helpers.php';

function prompt($label) {
    echo $label;
    $line = fgets(STDIN);
    return $line === false ? '' : trim($line);
}

$email = $argv[1] ?? '';
$password = $argv[2] ?? '';

if ($email === '') {
    $email = prompt('Admin email: ');
}

if ($password === '') {
    $password = prompt('Password (will be stored hashed): ');
}

$email = app_auth_normalize_email((string) $email);
if ($email === '') {
    fwrite(STDERR, "Invalid email provided.\n");
    exit(2);
}

if (strlen($password) < 6) {
    fwrite(STDERR, "Password must be at least 6 characters.\n");
    exit(3);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// Check if user exists
$stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
if (!$stmt) {
    fwrite(STDERR, "Database prepare failed.\n");
    exit(4);
}

mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if ($row) {
    $id = (int) $row['id'];
    $uStmt = mysqli_prepare($conn, 'UPDATE users SET password = ?, role = ? WHERE id = ?');
    if ($uStmt) {
        $role = 'admin';
        mysqli_stmt_bind_param($uStmt, 'ssi', $passwordHash, $role, $id);
        mysqli_stmt_execute($uStmt);
        mysqli_stmt_close($uStmt);
        echo "Updated existing user ($email) to admin.\n";
        exit(0);
    }
    fwrite(STDERR, "Failed to promote existing user.\n");
    exit(5);
} else {
    // Create new admin user
    $name = 'Admin';
    $role = 'admin';
    $iStmt = mysqli_prepare($conn, 'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    if ($iStmt) {
        mysqli_stmt_bind_param($iStmt, 'ssss', $name, $email, $passwordHash, $role);
        mysqli_stmt_execute($iStmt);
        mysqli_stmt_close($iStmt);
        echo "Created admin user: $email\n";
        exit(0);
    }
    fwrite(STDERR, "Failed to create admin user.\n");
    exit(6);
}
