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

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$resetRequest = $token !== '' ? app_auth_consume_password_reset_token($conn, $token) : null;
$errorMessage = '';
$successMessage = '';

if (!$resetRequest) {
    $errorMessage = 'This reset link is invalid or has expired. Please request a new one.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetRequest) {
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($password === '' || $confirmPassword === '') {
        $errorMessage = 'Please enter and confirm your new password.';
    } elseif ($password !== $confirmPassword) {
        $errorMessage = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $errorMessage = 'Password must be at least 6 characters long.';
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $updated = app_auth_update_user_password($conn, $resetRequest['email'], $passwordHash);

        if ($updated) {
            app_auth_mark_password_reset_used($conn, $resetRequest['token_hash']);
            app_auth_invalidate_user_remember_logins($conn, $resetRequest['email']);
            $successMessage = 'Password updated successfully. You can now log in.';
            $resetRequest = null;
        } else {
            $errorMessage = 'We could not update your password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Encyclopedia of Numismatic</title>
    <link rel="stylesheet" href="../CSS/auth.css">
    <script src="../JS/auth.js" defer></script>
</head>

<body class="auth-body">
    <main class="auth-shell">
        <section class="auth-card auth-card--wide">
            <h1 class="auth-title">Reset Password</h1>
            <p class="auth-copy">Create a new password for your account.</p>

            <?php if ($errorMessage !== ''): ?>
                <div class="auth-message error"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <div class="auth-message success"><?php echo htmlspecialchars($successMessage); ?></div>
                <div class="auth-footer" style="margin-top: 22px;">
                    <a href="login.php">Go to Login</a>
                </div>
            <?php elseif ($resetRequest): ?>
                <form class="auth-form" method="POST" action="" data-auth-form>
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                    <div class="field">
                        <label for="password">New Password</label>
                        <div class="field-row">
                            <input id="password" type="password" name="password" placeholder="Enter new password" data-password-field required minlength="6">
                            <button class="password-toggle" type="button" data-password-toggle="password">Show</button>
                        </div>
                    </div>

                    <div class="field">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="field-row">
                            <input id="confirm_password" type="password" name="confirm_password" placeholder="Repeat new password" data-password-field required minlength="6">
                            <button class="password-toggle" type="button" data-password-toggle="confirm_password">Show</button>
                        </div>
                    </div>

                    <button class="auth-button" type="submit">Update Password</button>
                </form>
            <?php endif; ?>

            <div class="auth-footer">
                <a href="login.php">Back to Login</a>
            </div>
        </section>
    </main>
</body>

</html>