<?php
session_start();

include 'db.php';
require_once __DIR__ . '/auth_helpers.php';
include 'mailer_helper.php';

app_auth_ensure_tables($conn);
app_auth_bootstrap_remembered_session($conn);

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

if (!app_auth_is_admin_session($conn)) {
    http_response_code(403);
    echo 'Admin access required. Please login with your admin account again.';
    exit();
}

$allowedStatuses = ['new', 'read', 'replied', 'closed'];
$pageMessage = '';
$pageMessageType = '';
$senderIdentity = get_contact_from_identity();
$senderEmailText = $senderIdentity['email'] !== '' ? $senderIdentity['email'] : 'Not configured';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'update_message') {
    $messageId = (int) ($_POST['message_id'] ?? 0);
    $status = strtolower(trim((string) ($_POST['status'] ?? 'new')));
    $replyMessage = trim((string) ($_POST['reply_message'] ?? ''));
    $shouldSendEmail = isset($_POST['send_email']) && $_POST['send_email'] === '1';

    if ($messageId > 0 && in_array($status, $allowedStatuses, true)) {
        $targetName = '';
        $targetEmail = '';
        $targetSubject = '';

        $findStmt = $conn->prepare('SELECT name, email, subject FROM contact_messages WHERE id = ? LIMIT 1');
        if ($findStmt) {
            $findStmt->bind_param('i', $messageId);
            $findStmt->execute();
            $findResult = $findStmt->get_result();
            $findRow = $findResult ? $findResult->fetch_assoc() : null;
            $findStmt->close();

            if ($findRow) {
                $targetName = (string) ($findRow['name'] ?? '');
                $targetEmail = (string) ($findRow['email'] ?? '');
                $targetSubject = (string) ($findRow['subject'] ?? '');
            }
        }

        $stmt = $conn->prepare('UPDATE contact_messages SET status = ?, reply_message = ?, replied_at = CASE WHEN ? = "replied" AND ? <> "" THEN NOW() ELSE replied_at END, updated_at = NOW() WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('ssssi', $status, $replyMessage, $status, $replyMessage, $messageId);
            if ($stmt->execute()) {
                $pageMessage = 'Contact message updated successfully.';
                $pageMessageType = 'success';

                if ($shouldSendEmail && $status === 'replied' && $replyMessage !== '' && $targetEmail !== '') {
                    $mailResult = send_contact_reply_email($targetName, $targetEmail, $targetSubject, $replyMessage);
                    if ($mailResult['ok']) {
                        $pageMessage = 'Contact message updated and reply email sent to user.';
                    } else {
                        $pageMessage = 'Message updated, but email send failed: ' . $mailResult['message'] . ' Check PHP/contact_mail_config.php SMTP credentials.';
                        $pageMessageType = 'warning';
                    }
                }
            } else {
                $pageMessage = 'Unable to update the selected message.';
                $pageMessageType = 'danger';
            }
            $stmt->close();
        } else {
            $pageMessage = 'Database update failed.';
            $pageMessageType = 'danger';
        }
    } else {
        $pageMessage = 'Invalid message update request.';
        $pageMessageType = 'danger';
    }
}

$summary = [
    'total' => 0,
    'new' => 0,
    'read' => 0,
    'replied' => 0,
    'closed' => 0,
];

$summaryResult = $conn->query('SELECT 
    COUNT(*) AS total,
    SUM(CASE WHEN status = "new" THEN 1 ELSE 0 END) AS new_count,
    SUM(CASE WHEN status = "read" THEN 1 ELSE 0 END) AS read_count,
    SUM(CASE WHEN status = "replied" THEN 1 ELSE 0 END) AS replied_count,
    SUM(CASE WHEN status = "closed" THEN 1 ELSE 0 END) AS closed_count
    FROM contact_messages');

if ($summaryResult && ($row = $summaryResult->fetch_assoc())) {
    $summary = [
        'total' => (int) ($row['total'] ?? 0),
        'new' => (int) ($row['new_count'] ?? 0),
        'read' => (int) ($row['read_count'] ?? 0),
        'replied' => (int) ($row['replied_count'] ?? 0),
        'closed' => (int) ($row['closed_count'] ?? 0),
    ];
}

$messages = [];
$messageResult = $conn->query('SELECT id, name, email, subject, message, status, reply_message, created_at, updated_at, replied_at FROM contact_messages ORDER BY id DESC');
if ($messageResult) {
    while ($row = $messageResult->fetch_assoc()) {
        $messages[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Inbox - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../CSS/contact-admin.css">
</head>
<body>
    <main class="contact-admin-page">
        <header class="admin-hero">
            <div>
                <p class="eyebrow">Admin Contact Inbox</p>
                <h1>Contact Messages</h1>
                <p class="sub">Review user enquiries, update status, and record replies in one place.</p>
                <p class="sender-line">Reply sender email: <strong><?php echo htmlspecialchars($senderEmailText); ?></strong></p>
            </div>
            <div class="admin-links">
                <a class="btn btn-outline-light" href="dashboard.php">Dashboard</a>
                <a class="btn btn-outline-light" href="home.php">Home</a>
                <a class="btn btn-warning" href="logout.php">Logout</a>
            </div>
        </header>

        <section class="summary-grid">
            <article class="summary-card">
                <span>Total</span>
                <strong><?php echo (int) $summary['total']; ?></strong>
            </article>
            <article class="summary-card">
                <span>New</span>
                <strong><?php echo (int) $summary['new']; ?></strong>
            </article>
            <article class="summary-card">
                <span>Read</span>
                <strong><?php echo (int) $summary['read']; ?></strong>
            </article>
            <article class="summary-card">
                <span>Replied</span>
                <strong><?php echo (int) $summary['replied']; ?></strong>
            </article>
            <article class="summary-card">
                <span>Closed</span>
                <strong><?php echo (int) $summary['closed']; ?></strong>
            </article>
        </section>

        <?php if ($pageMessage !== ''): ?>
            <div class="alert alert-<?php echo htmlspecialchars($pageMessageType); ?> inbox-alert">
                <?php echo htmlspecialchars($pageMessage); ?>
            </div>
        <?php endif; ?>

        <section class="messages-grid">
            <?php if (!$messages): ?>
                <article class="empty-state card">
                    <h2>No messages yet</h2>
                    <p>User contact submissions will appear here once the form is used.</p>
                </article>
            <?php endif; ?>

            <?php foreach ($messages as $message): ?>
                <article class="message-card card">
                    <div class="message-top">
                        <div>
                            <h2><?php echo htmlspecialchars((string) $message['subject']); ?></h2>
                            <p class="meta-line">From <strong><?php echo htmlspecialchars((string) $message['name']); ?></strong> &lt;<?php echo htmlspecialchars((string) $message['email']); ?>&gt;</p>
                        </div>
                        <span class="status-badge status-<?php echo htmlspecialchars((string) $message['status']); ?>">
                            <?php echo htmlspecialchars(strtoupper((string) $message['status'])); ?>
                        </span>
                    </div>

                    <div class="message-body">
                        <?php echo nl2br(htmlspecialchars((string) $message['message'])); ?>
                    </div>

                    <?php if (!empty($message['reply_message'])): ?>
                        <div class="reply-box">
                            <p class="reply-label">Saved Reply</p>
                            <div><?php echo nl2br(htmlspecialchars((string) $message['reply_message'])); ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="message-meta">
                        <span>Received: <?php echo htmlspecialchars((string) $message['created_at']); ?></span>
                        <span>Updated: <?php echo htmlspecialchars((string) $message['updated_at']); ?></span>
                        <?php if (!empty($message['replied_at'])): ?>
                            <span>Replied: <?php echo htmlspecialchars((string) $message['replied_at']); ?></span>
                        <?php endif; ?>
                    </div>

                    <form method="post" class="update-form">
                        <input type="hidden" name="action" value="update_message">
                        <input type="hidden" name="message_id" value="<?php echo (int) $message['id']; ?>">
                        <label>Status
                            <select name="status" class="form-select">
                                <?php foreach ($allowedStatuses as $statusOption): ?>
                                    <option value="<?php echo htmlspecialchars($statusOption); ?>" <?php echo $message['status'] === $statusOption ? 'selected' : ''; ?>><?php echo htmlspecialchars(ucfirst($statusOption)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Reply / Internal Note
                            <textarea name="reply_message" class="form-control" rows="4"><?php echo htmlspecialchars((string) ($message['reply_message'] ?? '')); ?></textarea>
                        </label>
                        <label class="check-row">
                            <input type="checkbox" name="send_email" value="1" checked>
                            Send this reply to user email
                        </label>
                        <button type="submit" class="btn btn-primary">Save Update</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </section>
    </main>
</body>
</html>