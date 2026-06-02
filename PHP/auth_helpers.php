<?php

if (!function_exists('app_auth_token_hash')) {
    function app_auth_token_hash(string $token): string
    {
        return hash('sha256', $token);
    }
}

if (!function_exists('app_auth_generate_token')) {
    function app_auth_generate_token(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
}

if (!function_exists('app_auth_cookie_options')) {
    function app_auth_cookie_options(int $expiresAt): array
    {
        return [
            'expires' => $expiresAt,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }
}

if (!function_exists('app_auth_set_cookie')) {
    function app_auth_set_cookie(string $name, string $value, int $expiresAt): void
    {
        setcookie($name, $value, app_auth_cookie_options($expiresAt));
    }
}

if (!function_exists('app_auth_clear_cookie')) {
    function app_auth_clear_cookie(string $name): void
    {
        setcookie($name, '', app_auth_cookie_options(time() - 3600));
    }
}

if (!function_exists('app_auth_ensure_tables')) {
    function app_auth_ensure_tables(mysqli $conn): void
    {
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
    }
}

if (!function_exists('app_auth_normalize_email')) {
    function app_auth_normalize_email(string $email): string
    {
        return strtolower(trim($email));
    }
}

if (!function_exists('app_auth_current_role')) {
    function app_auth_current_role(mysqli $conn): ?string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user'])) {
            return null;
        }

        $identity = trim((string) $_SESSION['user']);
        if ($identity === '') {
            return null;
        }

        $stmt = mysqli_prepare($conn, 'SELECT role FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(name) = LOWER(?) LIMIT 1');
        if (!$stmt) {
            return null;
        }

        mysqli_stmt_bind_param($stmt, 'ss', $identity, $identity);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        if (!$row || !isset($row['role'])) {
            return null;
        }

        $role = strtolower(trim((string) $row['role']));
        if ($role !== 'admin' && app_auth_count_admin_users($conn) === 0) {
            if (app_auth_promote_session_user_to_admin($conn, $identity)) {
                $_SESSION['role'] = 'admin';
                return 'admin';
            }
        }

        $_SESSION['role'] = $role;

        return $role;
    }
}

if (!function_exists('app_auth_count_admin_users')) {
    function app_auth_count_admin_users(mysqli $conn): int
    {
        $result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE LOWER(TRIM(role)) = 'admin'");
        if (!$result) {
            return 0;
        }

        $row = mysqli_fetch_assoc($result);
        return (int) ($row['total'] ?? 0);
    }
}

if (!function_exists('app_auth_promote_session_user_to_admin')) {
    function app_auth_promote_session_user_to_admin(mysqli $conn, string $identity): bool
    {
        $identity = trim($identity);
        if ($identity === '') {
            return false;
        }

        $stmt = mysqli_prepare($conn, "UPDATE users SET role = 'admin' WHERE LOWER(email) = LOWER(?) LIMIT 1");
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 's', $identity);
        mysqli_stmt_execute($stmt);
        $updated = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if ($updated) {
            $_SESSION['role'] = 'admin';
        }

        return $updated;
    }
}

if (!function_exists('app_auth_is_admin_session')) {
    function app_auth_is_admin_session(mysqli $conn): bool
    {
        return app_auth_current_role($conn) === 'admin';
    }
}

if (!function_exists('app_auth_bootstrap_remembered_session')) {
    function app_auth_bootstrap_remembered_session(mysqli $conn): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!empty($_SESSION['user'])) {
            return true;
        }

        if (empty($_COOKIE['remember_login'])) {
            return false;
        }

        $tokenHash = app_auth_token_hash((string) $_COOKIE['remember_login']);
        $sql = 'SELECT u.name, u.email, u.role FROM remember_logins r INNER JOIN users u ON LOWER(u.email) = r.user_email WHERE r.token_hash = ? AND r.expires_at > NOW() LIMIT 1';
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 's', $tokenHash);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        if (!$user) {
            app_auth_clear_cookie('remember_login');
            return false;
        }

        $fullName = (string) ($user['name'] ?? '');
        $firstName = explode(' ', trim($fullName))[0] ?? 'User';
        $_SESSION['user'] = (string) ($user['email'] ?? '');
        $_SESSION['user_name'] = $fullName;
        $_SESSION['first_name'] = $firstName;
        $_SESSION['role'] = strtolower(trim((string) ($user['role'] ?? 'user')));

        return true;
    }
}

if (!function_exists('app_auth_clear_remember_login')) {
    function app_auth_clear_remember_login(mysqli $conn, ?string $email = null): void
    {
        if (!empty($_COOKIE['remember_login'])) {
            $tokenHash = app_auth_token_hash((string) $_COOKIE['remember_login']);
            $stmt = mysqli_prepare($conn, 'DELETE FROM remember_logins WHERE token_hash = ?');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 's', $tokenHash);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }

        if ($email !== null && $email !== '') {
            $normalizedEmail = app_auth_normalize_email($email);
            $stmt = mysqli_prepare($conn, 'DELETE FROM remember_logins WHERE user_email = ?');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 's', $normalizedEmail);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }

        app_auth_clear_cookie('remember_login');
    }
}

if (!function_exists('app_auth_issue_remember_login')) {
    function app_auth_issue_remember_login(mysqli $conn, string $email): void
    {
        $normalizedEmail = app_auth_normalize_email($email);
        if ($normalizedEmail === '') {
            return;
        }

        app_auth_clear_remember_login($conn, $normalizedEmail);

        $token = app_auth_generate_token();
        $tokenHash = app_auth_token_hash($token);
        $expiresAt = time() + (60 * 60 * 24 * 30);

        $stmt = mysqli_prepare($conn, 'INSERT INTO remember_logins (user_email, token_hash, expires_at) VALUES (?, ?, FROM_UNIXTIME(?))');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssi', $normalizedEmail, $tokenHash, $expiresAt);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        app_auth_set_cookie('remember_login', $token, $expiresAt);
    }
}

if (!function_exists('app_auth_create_password_reset_token')) {
    function app_auth_create_password_reset_token(mysqli $conn, string $email): ?array
    {
        $normalizedEmail = app_auth_normalize_email($email);
        if ($normalizedEmail === '') {
            return null;
        }

        $stmt = mysqli_prepare($conn, 'SELECT name, email FROM users WHERE LOWER(email) = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }

        mysqli_stmt_bind_param($stmt, 's', $normalizedEmail);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        if (!$user) {
            return null;
        }

        $token = app_auth_generate_token();
        $tokenHash = app_auth_token_hash($token);
        $expiresAt = time() + (60 * 60);

        $stmt = mysqli_prepare($conn, 'DELETE FROM password_reset_tokens WHERE user_email = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $normalizedEmail);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        $stmt = mysqli_prepare($conn, 'INSERT INTO password_reset_tokens (user_email, token_hash, expires_at) VALUES (?, ?, FROM_UNIXTIME(?))');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssi', $normalizedEmail, $tokenHash, $expiresAt);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        return [
            'name' => (string) ($user['name'] ?? ''),
            'email' => (string) ($user['email'] ?? $normalizedEmail),
            'token' => $token,
            'expires_at' => $expiresAt,
        ];
    }
}

if (!function_exists('app_auth_consume_password_reset_token')) {
    function app_auth_consume_password_reset_token(mysqli $conn, string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        $tokenHash = app_auth_token_hash($token);
        $stmt = mysqli_prepare($conn, 'SELECT user_email FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
        if (!$stmt) {
            return null;
        }

        mysqli_stmt_bind_param($stmt, 's', $tokenHash);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        if (!$row) {
            return null;
        }

        return [
            'email' => (string) $row['user_email'],
            'token_hash' => $tokenHash,
        ];
    }
}

if (!function_exists('app_auth_mark_password_reset_used')) {
    function app_auth_mark_password_reset_used(mysqli $conn, string $tokenHash): void
    {
        $stmt = mysqli_prepare($conn, 'UPDATE password_reset_tokens SET used_at = NOW() WHERE token_hash = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $tokenHash);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

if (!function_exists('app_auth_update_user_password')) {
    function app_auth_update_user_password(mysqli $conn, string $email, string $passwordHash): bool
    {
        $normalizedEmail = app_auth_normalize_email($email);
        $stmt = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE LOWER(email) = ? LIMIT 1');
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, 'ss', $passwordHash, $normalizedEmail);
        mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        return $affected >= 0;
    }
}

if (!function_exists('app_auth_invalidate_user_remember_logins')) {
    function app_auth_invalidate_user_remember_logins(mysqli $conn, string $email): void
    {
        $normalizedEmail = app_auth_normalize_email($email);
        if ($normalizedEmail === '') {
            return;
        }

        $stmt = mysqli_prepare($conn, 'DELETE FROM remember_logins WHERE user_email = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $normalizedEmail);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}