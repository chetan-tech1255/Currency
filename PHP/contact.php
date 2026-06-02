<?php
session_start();

include 'db.php';

const CONTACT_MESSAGE_MAX_WORDS = 50;

function contact_word_count(string $text): int
{
    $trimmed = trim($text);
    if ($trimmed === '') {
        return 0;
    }

    $parts = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY);
    return is_array($parts) ? count($parts) : 0;
}

$flashMessage = '';
$flashType = '';
$nameValue = '';
$emailValue = '';
$subjectValue = '';
$messageValue = '';
$userContactHistory = [];

if (isset($_SESSION['user'])) {
    $sessionIdentity = trim((string) $_SESSION['user']);
    if ($sessionIdentity !== '') {
        $stmt = $conn->prepare('SELECT name, email FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(name) = LOWER(?) LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('ss', $sessionIdentity, $sessionIdentity);
            $stmt->execute();
            $result = $stmt->get_result();
            $userRow = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($userRow) {
                $nameValue = (string) ($userRow['name'] ?? '');
                $emailValue = (string) ($userRow['email'] ?? '');
            } elseif (filter_var($sessionIdentity, FILTER_VALIDATE_EMAIL)) {
                $emailValue = $sessionIdentity;
            } else {
                $nameValue = $sessionIdentity;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameValue = trim((string) ($_POST['name'] ?? ''));
    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $subjectValue = trim((string) ($_POST['subject'] ?? ''));
    $messageValue = trim((string) ($_POST['message'] ?? ''));

    $validationErrors = [];
    if ($nameValue === '') {
        $validationErrors[] = 'Name is required.';
    }
    if ($emailValue === '' || !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        $validationErrors[] = 'Valid email is required.';
    }
    if ($subjectValue === '') {
        $validationErrors[] = 'Subject is required.';
    }
    if ($messageValue === '') {
        $validationErrors[] = 'Message is required.';
    } else {
        $messageWordCount = contact_word_count($messageValue);
        if ($messageWordCount > CONTACT_MESSAGE_MAX_WORDS) {
            $validationErrors[] = 'Message must be 50 words or fewer.';
        }
    }

    if ($validationErrors) {
        $flashType = 'danger';
        $flashMessage = implode(' ', $validationErrors);
    } else {
        $stmt = $conn->prepare('INSERT INTO contact_messages (name, email, subject, message, status, created_at, updated_at) VALUES (?, ?, ?, ?, "new", NOW(), NOW())');
        if ($stmt) {
            $stmt->bind_param('ssss', $nameValue, $emailValue, $subjectValue, $messageValue);
            if ($stmt->execute()) {
                $stmt->close();
                header('Location: contact.php?sent=1');
                exit();
            }
            $stmt->close();
        }

        $flashType = 'danger';
        $flashMessage = 'Message could not be saved right now. Please try again.';
    }
}

if (isset($_GET['sent']) && $_GET['sent'] === '1') {
    $flashType = 'success';
    $flashMessage = 'Thanks. Your message has been sent successfully.';
}

if ($emailValue !== '' && filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
    $historyStmt = $conn->prepare('SELECT subject, message, status, reply_message, created_at, replied_at FROM contact_messages WHERE LOWER(email) = LOWER(?) ORDER BY id DESC LIMIT 12');
    if ($historyStmt) {
        $historyStmt->bind_param('s', $emailValue);
        $historyStmt->execute();
        $historyResult = $historyStmt->get_result();
        if ($historyResult) {
            while ($row = $historyResult->fetch_assoc()) {
                $userContactHistory[] = $row;
            }
        }
        $historyStmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Numismatic Encyclopedia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../CSS/home.css">
    <link rel="stylesheet" href="../CSS/contact.css">
</head>

<body>
    <header class="header">
        <a href="home.php" class="brand">
            <img src="../images/logo.jpeg" alt="Logo">
            <span>Numismatic Encyclopedia</span>
        </a>

        <nav class="desktop-nav">
            <a href="home.php">Home</a>
            <a href="about.php">About</a>
            <a href="coins_all.php">All Coins</a>
            <a href="gallery.php">Gallery</a>
            <a href="favorites.php">Favorites</a>
            <a href="research.php">Research</a>
            <a href="contact.php">Contact</a>
        </nav>

        <div class="actions">
            <?php if (isset($_SESSION['user'])): ?>
                <span class="welcome-msg" id="welcomeMsg">Welcome, <span id="userName"><?php echo htmlspecialchars(!empty($_SESSION['first_name']) ? $_SESSION['first_name'] : 'User'); ?></span></span>
                <a href="logout.php" class="cta">Logout</a>
            <?php else: ?>
                <a href="login.php" class="cta">Login</a>
                <a href="register.php" class="cta">Register</a>
            <?php endif; ?>
        </div>

        <button id="menuToggle" class="menu-toggle" aria-label="Toggle menu">
            <span style="font-size: 22px;">☰</span>
        </button>
    </header>

    <div class="mobile-nav" aria-hidden="true">
        <a href="home.php">Home</a>
            <a href="about.php">About</a>
            <a href="coins_all.php">All Coins</a>
            <a href="gallery.php">Gallery</a>
            <a href="favorites.php">Favorites</a>
        <a href="research.php">Research</a>
        <a href="contact.php">Contact</a>
        <?php if (isset($_SESSION['user'])): ?>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php" class="cta">Register</a>
        <?php endif; ?>
    </div>

    <main>
        <section class="section contact-section">
            <h2>Contact Us</h2>
            <p class="lead">Have questions or suggestions? Use the form below and we’ll get back to you.</p>

            <?php if ($flashMessage !== ''): ?>
                <div class="alert alert-<?php echo htmlspecialchars($flashType); ?> contact-alert" role="alert">
                    <?php echo htmlspecialchars($flashMessage); ?>
                </div>
            <?php endif; ?>

            <div style="max-width: 600px; margin: 0 auto;">
                <form id="contact-form" method="post" action="">
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($nameValue); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($emailValue); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="subject" class="form-label">Subject</label>
                        <input type="text" class="form-control" id="subject" name="subject" value="<?php echo htmlspecialchars($subjectValue); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="message" class="form-label">Message</label>
                        <textarea class="form-control" id="message" name="message" rows="4" required><?php echo htmlspecialchars($messageValue); ?></textarea>
                        <div id="message-word-help" class="form-text">0/<?php echo CONTACT_MESSAGE_MAX_WORDS; ?> words</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Send</button>
                </form>
            </div>

            <?php if (isset($_SESSION['user']) && $emailValue !== ''): ?>
                <div class="contact-history-wrap">
                    <h3>Your Messages & Replies</h3>
                    <?php if (!$userContactHistory): ?>
                        <p class="history-empty">No previous messages found for your account yet.</p>
                    <?php endif; ?>

                    <?php foreach ($userContactHistory as $history): ?>
                        <article class="history-card">
                            <div class="history-head">
                                <strong><?php echo htmlspecialchars((string) $history['subject']); ?></strong>
                                <span class="history-status status-<?php echo htmlspecialchars((string) $history['status']); ?>">
                                    <?php echo htmlspecialchars(strtoupper((string) $history['status'])); ?>
                                </span>
                            </div>
                            <p class="history-date">Sent: <?php echo htmlspecialchars((string) $history['created_at']); ?></p>
                            <div class="history-user-message"><?php echo nl2br(htmlspecialchars((string) $history['message'])); ?></div>
                            <?php if (!empty($history['reply_message'])): ?>
                                <div class="history-admin-reply">
                                    <p class="reply-title">Admin Reply</p>
                                    <div><?php echo nl2br(htmlspecialchars((string) $history['reply_message'])); ?></div>
                                    <?php if (!empty($history['replied_at'])): ?>
                                        <p class="reply-date">Replied: <?php echo htmlspecialchars((string) $history['replied_at']); ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <footer class="footer">
            <div>© 2026 Numismatic Encyclopedia | Crafted for collectors & researchers.</div>
            <div class="social">
                <a href="#" aria-label="Follow on X">X</a>
                <a href="#" aria-label="Follow on Instagram">📸</a>
                <a href="contact.php" aria-label="Join community">💬</a>
            </div>
        </footer>
    </main>

    <script>
        window.userLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;
    </script>
    <script>
        (function () {
            const form = document.getElementById('contact-form');
            const messageInput = document.getElementById('message');
            const wordHelp = document.getElementById('message-word-help');
            const maxWords = <?php echo CONTACT_MESSAGE_MAX_WORDS; ?>;

            if (!form || !messageInput || !wordHelp) return;

            const getWordCount = (value) => {
                const trimmed = String(value || '').trim();
                if (!trimmed) return 0;
                return trimmed.split(/\s+/).filter(Boolean).length;
            };

            const clampToMaxWords = (value) => {
                const words = String(value || '').trim().split(/\s+/).filter(Boolean);
                if (words.length <= maxWords) {
                    return String(value || '');
                }
                return words.slice(0, maxWords).join(' ');
            };

            const updateWordState = () => {
                const limited = clampToMaxWords(messageInput.value);
                if (limited !== messageInput.value) {
                    messageInput.value = limited;
                }

                const count = getWordCount(messageInput.value);
                wordHelp.textContent = `${count}/${maxWords} words`;

                if (count >= maxWords) {
                    wordHelp.classList.add('text-danger');
                    messageInput.setCustomValidity('Maximum 50 words reached.');
                } else {
                    wordHelp.classList.remove('text-danger');
                    messageInput.setCustomValidity('');
                }
            };

            messageInput.addEventListener('input', updateWordState);
            form.addEventListener('submit', (event) => {
                updateWordState();
                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.reportValidity();
                }
            });

            updateWordState();
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../JS/sidebar.js"></script>
    <script src="../JS/home.js"></script>
</body>

</html>