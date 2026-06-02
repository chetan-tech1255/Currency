<?php
session_start();

include 'db.php';
require_once __DIR__ . '/auth_helpers.php';

app_auth_ensure_tables($conn);
app_auth_bootstrap_remembered_session($conn);

if (!empty($_SESSION['user'])) {
    header('Location: home.php');
    exit();
}

$successMessage = '';
if (isset($_GET['registered'])) {
    $successMessage = 'Account created successfully. Please log in.';
} elseif (isset($_GET['reset'])) {
    $successMessage = 'Password updated successfully. Please log in with your new password.';
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    if ($email === '' || $password === '') {
        $errorMessage = 'Please fill in all required fields.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id, name, email, password, role FROM users WHERE LOWER(email) = ? LIMIT 1');
        if ($stmt) {
            $normalizedEmail = app_auth_normalize_email($email);
            mysqli_stmt_bind_param($stmt, 's', $normalizedEmail);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, (string) $user['password'])) {
                $fullName = (string) ($user['name'] ?? '');
                $firstName = explode(' ', trim($fullName))[0] ?? 'User';
                $_SESSION['user'] = (string) $user['email'];
                $_SESSION['user_name'] = $fullName;
                $_SESSION['first_name'] = $firstName;
                $_SESSION['role'] = strtolower(trim((string) ($user['role'] ?? 'user')));

                app_auth_clear_remember_login($conn);
                if ($remember) {
                    app_auth_issue_remember_login($conn, (string) $user['email']);
                }

                header('Location: home.php?login=success');
                exit();
            }
        }

        $errorMessage = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Encyclopedia of Numismatic</title>
    <link rel="stylesheet" href="../CSS/auth.css">
    <script src="../JS/auth.js" defer></script>
</head>

<body class="auth-body">
    <main class="auth-shell">
        <section class="auth-card">
            <h1 class="auth-title">Login</h1>

            <?php if ($successMessage !== ''): ?>
                <div class="auth-message success"><?php echo htmlspecialchars($successMessage); ?></div>
            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>
                <div class="auth-message error"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form" data-auth-form>
                <div class="field">
                    <label for="email">Email</label>
                    <div class="field-row">
                        <input id="email" type="email" name="email" placeholder="hello@gmail.com" autocomplete="email" required value="<?php echo htmlspecialchars((string) ($_POST['email'] ?? '')); ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="field-row">
                        <input id="password" type="password" name="password" placeholder="Enter your password" data-password-field autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password">Show</button>
                    </div>
                </div>

                <div class="auth-row">
                    <label class="auth-check" for="remember">
                        <input id="remember" type="checkbox" name="remember" <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                        <span>Remember me</span>
                    </label>
                    <a class="auth-link" href="forgot_password.php">Forgot password?</a>
                </div>

                <button type="submit" class="auth-button">Log in</button>
            </form>

            <div class="auth-footer">
                Don't have an account? <a href="register.php">Register</a>
            </div>
        </section>
    </main>
</body>

</html>