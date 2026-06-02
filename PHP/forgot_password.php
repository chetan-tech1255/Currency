<?php
session_start();

include 'db.php';
require_once __DIR__ . '/auth_helpers.php';
require_once __DIR__ . '/mailer_helper.php';

app_auth_ensure_tables($conn);
app_auth_bootstrap_remembered_session($conn);

if (!empty($_SESSION['user'])) {
    header('Location: home.php');
    exit();
}

$successMessage = '';
$errorMessage = '';
$resetLink = '';
$mailErrorDetail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));

    if ($email === '') {
        $errorMessage = 'Please enter your email address.';
    } else {
        $resetRequest = app_auth_create_password_reset_token($conn, $email);

        if (!$resetRequest) {
            $errorMessage = 'We could not find an account with that email.';
        } else {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            $resetLink = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $basePath . '/reset_password.php?token=' . urlencode($resetRequest['token']);

            $mailConfig = get_contact_mail_config();
            $canSendMail = !empty($mailConfig['host']) && !empty($mailConfig['username']) && !empty($mailConfig['password']) && !empty($mailConfig['from_email']);

            if ($canSendMail) {
                $subject = 'Reset your Numismatic Encyclopedia password';
                $body = "Hello " . ($resetRequest['name'] !== '' ? $resetRequest['name'] : 'Collector') . ",\n\n"
                    . "We received a request to reset your password.\n\n"
                    . "Reset link: " . $resetLink . "\n\n"
                    . "This link expires in 60 minutes. If you did not request this, you can ignore this email.";

                $mailResult = smtp_send_plain_text_mail(
                    $mailConfig,
                    $resetRequest['name'] !== '' ? $resetRequest['name'] : 'Collector',
                    $resetRequest['email'],
                    $subject,
                    $body
                );

                if (!$mailResult['ok']) {
                    $successMessage = 'Reset link created, but email could not be sent. Use the link below.';
                    $mailErrorDetail = (string) ($mailResult['message'] ?? 'Unknown SMTP error.');
                } else {
                    $successMessage = 'Reset link sent to your email address.';
                }
            } else {
                $successMessage = 'Reset link created. Use the link below.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Encyclopedia of Numismatic</title>
    <link rel="stylesheet" href="../CSS/auth.css">
    <script src="../JS/auth.js" defer></script>
</head>

<body class="auth-body">
    <main class="auth-shell">
        <section class="auth-card auth-card--wide">
            <h1 class="auth-title">Forgot Password</h1>
            <p class="auth-copy">Enter your registered email and we will help you set a new password.</p>

            <?php if ($errorMessage !== ''): ?>
                <div class="auth-message error"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <div class="auth-message success">
                    <?php echo htmlspecialchars($successMessage); ?>
                    <?php if ($mailErrorDetail !== ''): ?>
                        <div class="auth-helper" style="margin-top: 8px; word-break: break-word;">
                            Mail error: <?php echo htmlspecialchars($mailErrorDetail); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($resetLink !== ''): ?>
                        <div class="auth-helper" style="word-break: break-word;">
                            Reset link: <a class="auth-link" href="<?php echo htmlspecialchars($resetLink); ?>"><?php echo htmlspecialchars($resetLink); ?></a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="POST" action="">
                <div class="field">
                    <label for="email">Email</label>
                    <div class="field-row">
                        <input id="email" type="email" name="email" placeholder="hello@gmail.com" autocomplete="email" required>
                    </div>
                </div>

                <button class="auth-button" type="submit">Send Reset Link</button>
            </form>

            <div class="auth-footer">
                Remembered your password? <a href="login.php">Login</a>
            </div>
        </section>
    </main>
</body>

</html>