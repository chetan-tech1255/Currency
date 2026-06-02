<?php

function clean_mail_header_value(string $value): string
{
    return trim(str_replace(["\r", "\n"], '', $value));
}

function get_contact_mail_config(): array
{
    $fileConfig = [];
    $configPath = __DIR__ . '/contact_mail_config.php';
    if (is_file($configPath)) {
        $loaded = include $configPath;
        if (is_array($loaded)) {
            $fileConfig = $loaded;
        }
    }

    return [
        'host' => (string) (getenv('CONTACT_SMTP_HOST') ?: ($fileConfig['host'] ?? '')),
        'port' => (int) (getenv('CONTACT_SMTP_PORT') ?: ($fileConfig['port'] ?? 587)),
        'encryption' => strtolower((string) (getenv('CONTACT_SMTP_ENCRYPTION') ?: ($fileConfig['encryption'] ?? 'tls'))),
        'username' => (string) (getenv('CONTACT_SMTP_USERNAME') ?: ($fileConfig['username'] ?? '')),
        'password' => (string) (getenv('CONTACT_SMTP_PASSWORD') ?: ($fileConfig['password'] ?? '')),
        'from_email' => (string) (getenv('CONTACT_FROM_EMAIL') ?: ($fileConfig['from_email'] ?? '')),
        'from_name' => (string) (getenv('CONTACT_FROM_NAME') ?: ($fileConfig['from_name'] ?? 'Numismatic Encyclopedia Support')),
    ];
}

function get_contact_from_identity(): array
{
    $cfg = get_contact_mail_config();
    return [
        'email' => trim((string) ($cfg['from_email'] ?? '')),
        'name' => trim((string) ($cfg['from_name'] ?? 'Numismatic Encyclopedia Support')),
        'host' => trim((string) ($cfg['host'] ?? '')),
    ];
}

function smtp_read_response($socket): string
{
    $response = '';
    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $response;
}

function smtp_expect_ok(string $response, array $okCodes): bool
{
    $code = (int) substr($response, 0, 3);
    return in_array($code, $okCodes, true);
}

function smtp_send_command($socket, string $command, array $okCodes): array
{
    fwrite($socket, $command . "\r\n");
    $response = smtp_read_response($socket);
    if (!smtp_expect_ok($response, $okCodes)) {
        return ['ok' => false, 'response' => $response];
    }
    return ['ok' => true, 'response' => $response];
}

function smtp_is_gmail_like(string $host, string $username): bool
{
    $host = strtolower(trim($host));
    $username = strtolower(trim($username));
    return strpos($host, 'gmail.com') !== false || str_ends_with($username, '@gmail.com');
}

function smtp_send_plain_text_mail(array $cfg, string $toName, string $toEmail, string $subject, string $body): array
{
    $host = trim((string) ($cfg['host'] ?? ''));
    $port = (int) ($cfg['port'] ?? 587);
    $enc = strtolower(trim((string) ($cfg['encryption'] ?? 'tls')));
    $username = trim((string) ($cfg['username'] ?? ''));
    $password = (string) ($cfg['password'] ?? '');
    $fromEmail = trim((string) ($cfg['from_email'] ?? ''));
    $fromName = trim((string) ($cfg['from_name'] ?? 'Numismatic Encyclopedia Support'));

    if (smtp_is_gmail_like($host, $username)) {
        // Gmail app passwords are shown with spaces; remove them to avoid auth failures.
        $username = strtolower($username);
        $password = preg_replace('/\s+/', '', $password) ?? $password;
        if ($fromEmail === '') {
            $fromEmail = $username;
        }
    }

    if ($host === '' || $username === '' || $password === '' || $fromEmail === '') {
        return ['ok' => false, 'message' => 'SMTP settings are incomplete. Configure host, username, password and from_email.'];
    }

    if (
        str_contains($username, 'your-admin-email@gmail.com')
        || str_contains($password, 'your-app-password')
        || str_contains($fromEmail, 'your-admin-email@gmail.com')
    ) {
        return ['ok' => false, 'message' => 'SMTP settings still use placeholder values. Update PHP/contact_mail_config.php with your real Gmail and App Password.'];
    }

    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Invalid configured from_email.'];
    }

    $transportHost = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host;
    $socket = @stream_socket_client($transportHost . ':' . $port, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        return ['ok' => false, 'message' => 'SMTP connect failed: ' . $errstr . ' (' . $errno . ')'];
    }

    stream_set_timeout($socket, 20);
    $greeting = smtp_read_response($socket);
    if (!smtp_expect_ok($greeting, [220])) {
        fclose($socket);
        return ['ok' => false, 'message' => 'SMTP greeting failed: ' . trim($greeting)];
    }

    $ehloHost = preg_replace('/[^a-z0-9\.-]/i', '', $_SERVER['SERVER_NAME'] ?? 'localhost');
    if ($ehloHost === '') {
        $ehloHost = 'localhost';
    }

    $step = smtp_send_command($socket, 'EHLO ' . $ehloHost, [250]);
    if (!$step['ok']) {
        fclose($socket);
        return ['ok' => false, 'message' => 'SMTP EHLO failed: ' . trim((string) $step['response'])];
    }

    if ($enc === 'tls') {
        $startTls = smtp_send_command($socket, 'STARTTLS', [220]);
        if (!$startTls['ok']) {
            fclose($socket);
            return ['ok' => false, 'message' => 'SMTP STARTTLS failed: ' . trim((string) $startTls['response'])];
        }

        $cryptoEnabled = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($cryptoEnabled !== true) {
            fclose($socket);
            return ['ok' => false, 'message' => 'SMTP TLS handshake failed.'];
        }

        $step = smtp_send_command($socket, 'EHLO ' . $ehloHost, [250]);
        if (!$step['ok']) {
            fclose($socket);
            return ['ok' => false, 'message' => 'SMTP EHLO after TLS failed: ' . trim((string) $step['response'])];
        }
    }

    $auth = smtp_send_command($socket, 'AUTH LOGIN', [334]);
    if ($auth['ok']) {
        $authUser = smtp_send_command($socket, base64_encode($username), [334]);
        if (!$authUser['ok']) {
            fclose($socket);
            return ['ok' => false, 'message' => 'SMTP username rejected: ' . trim((string) $authUser['response'])];
        }

        $authPass = smtp_send_command($socket, base64_encode($password), [235]);
        if (!$authPass['ok']) {
            $responseText = trim((string) $authPass['response']);
            if (strpos($responseText, '535-5.7.8') !== false || strpos($responseText, 'BadCredentials') !== false) {
                fclose($socket);
                return ['ok' => false, 'message' => 'SMTP auth failed (Gmail). Use Gmail address + 16-char App Password (without spaces), and keep 2-Step Verification enabled. Raw: ' . $responseText];
            }

            fclose($socket);
            return ['ok' => false, 'message' => 'SMTP password/auth rejected: ' . $responseText];
        }
    } else {
        // Some providers disable AUTH LOGIN but allow AUTH PLAIN.
        $plainToken = base64_encode("\0" . $username . "\0" . $password);
        $authPlain = smtp_send_command($socket, 'AUTH PLAIN ' . $plainToken, [235]);
        if (!$authPlain['ok']) {
            fclose($socket);
            return ['ok' => false, 'message' => 'SMTP auth failed. LOGIN response: ' . trim((string) $auth['response']) . '; PLAIN response: ' . trim((string) $authPlain['response'])];
        }
    }

    $fromCmd = smtp_send_command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
    if (!$fromCmd['ok']) {
        fclose($socket);
        return ['ok' => false, 'message' => 'MAIL FROM failed: ' . trim((string) $fromCmd['response'])];
    }

    $rcptCmd = smtp_send_command($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
    if (!$rcptCmd['ok']) {
        fclose($socket);
        return ['ok' => false, 'message' => 'RCPT TO failed: ' . trim((string) $rcptCmd['response'])];
    }

    $dataCmd = smtp_send_command($socket, 'DATA', [354]);
    if (!$dataCmd['ok']) {
        fclose($socket);
        return ['ok' => false, 'message' => 'DATA command failed: ' . trim((string) $dataCmd['response'])];
    }

    $safeFromName = clean_mail_header_value($fromName);
    $safeToName = clean_mail_header_value($toName);
    $safeSubject = clean_mail_header_value($subject);

    $headers = [
        'Date: ' . date(DATE_RFC2822),
        'From: ' . $safeFromName . ' <' . $fromEmail . '>',
        'To: ' . ($safeToName !== '' ? $safeToName . ' <' . $toEmail . '>' : $toEmail),
        'Subject: ' . $safeSubject,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        '',
        $body,
    ];

    fwrite($socket, implode("\r\n", $headers) . "\r\n.\r\n");
    $queued = smtp_read_response($socket);
    if (!smtp_expect_ok($queued, [250])) {
        fclose($socket);
        return ['ok' => false, 'message' => 'SMTP queue failed: ' . trim($queued)];
    }

    smtp_send_command($socket, 'QUIT', [221]);
    fclose($socket);

    return ['ok' => true, 'message' => 'Reply email sent'];
}

function send_contact_reply_email(string $toName, string $toEmail, string $subject, string $replyMessage): array
{
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Invalid recipient email'];
    }

    $cfg = get_contact_mail_config();
    $mailSubject = 'Reply: ' . trim($subject);
    $plainBody = "Hello " . (trim($toName) !== '' ? trim($toName) : 'Collector') . ",\n\n"
        . "Thanks for contacting us.\n\n"
        . "Our reply:\n"
        . $replyMessage
        . "\n\nBest regards,\n"
        . ($cfg['from_name'] ?: 'Numismatic Encyclopedia Support');

    return smtp_send_plain_text_mail($cfg, $toName, $toEmail, $mailSubject, $plainBody);
}
