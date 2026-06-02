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

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $errorMessage = 'Please fill in all required fields.';
    } elseif ($password !== $confirmPassword) {
        $errorMessage = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $errorMessage = 'Password must be at least 6 characters long.';
    } else {
        $normalizedEmail = app_auth_normalize_email($email);
        $stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $normalizedEmail);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $exists = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if ($exists) {
                $errorMessage = 'Email already exists.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'user';
                $stmt = mysqli_prepare($conn, 'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');

                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'ssss', $name, $normalizedEmail, $passwordHash, $role);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    header('Location: login.php?registered=1');
                    exit();
                }

                $errorMessage = 'Registration failed. Please try again.';
            }
        } else {
            $errorMessage = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Encyclopedia of Numismatic</title>
    <link rel="stylesheet" href="../CSS/auth.css">
    <script src="../JS/auth.js" defer></script>
</head>

<body class="auth-body">
    <main class="auth-shell">
        <section class="auth-card auth-card--wide">
            <h1 class="auth-title">Sign Up</h1>

            <?php if ($errorMessage !== ''): ?>
                <div class="auth-message error"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form" data-auth-form>
                <div class="field">
                    <label for="name">Full Name</label>
                    <div class="field-row">
                        <input id="name" type="text" name="name" placeholder="Enter your full name" autocomplete="name" required value="<?php echo htmlspecialchars((string) ($_POST['name'] ?? '')); ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <div class="field-row">
                        <input id="email" type="email" name="email" placeholder="hello@gmail.com" autocomplete="email" required value="<?php echo htmlspecialchars((string) ($_POST['email'] ?? '')); ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="field-row">
                        <input id="password" type="password" name="password" placeholder="Create a password" data-password-field autocomplete="new-password" required minlength="6">
                        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password">Show</button>
                    </div>
                </div>

                <div class="field">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="field-row">
                        <input id="confirm_password" type="password" name="confirm_password" placeholder="Repeat your password" data-password-field autocomplete="new-password" required minlength="6">
                        <button type="button" class="password-toggle" data-password-toggle="confirm_password" aria-label="Show password">Show</button>
                    </div>
                </div>

                <button type="submit" class="auth-button">Create Account</button>
            </form>

            <div class="auth-footer">
                Already have an account? <a href="login.php">Login</a>
            </div>
        </section>
    </main>
</body>

</html>