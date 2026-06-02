<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ancient Coins - Numismatic Encyclopedia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../CSS/home.css">
    <link rel="stylesheet" href="../CSS/coin-info.css">
</head>

<body>
    <button id="sidebarToggle" class="sidebar-toggle" aria-label="Toggle navigation">&#9776;</button>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <h5>Legacy of Currency & Monetary History</h5>
            <div class="user-info">
                <?php if (isset($_SESSION['user'])): ?>
                    Hello, <?php echo htmlspecialchars($_SESSION['user']); ?>
                <?php else: ?>
                    <a href="login.php" class="login-btn">Login</a>
                    <a href="register.php" class="register-btn">Register</a>
                <?php endif; ?>
            </div>
        </div>

        <section class="coin-section container mt-4">
            <h2>Ancient Coins</h2>
            <p>Explore the earliest forms of currency from ancient civilizations.</p>
            <div class="coin-grid">
                <div class="coin-card">
                    <img src="../images/ancient1.jpg" alt="Ancient Coin 1">
                    <h4>Lydian Stater</h4>
                    <p>The first official currency, minted around 600 BC in Lydia.</p>
                    <button class="btn btn-primary" onclick="showPopup('Lydian Stater', 'The Lydian stater was the first coin officially made by a government. It was made of electrum, a natural alloy of gold and silver.')">Learn More</button>
                </div>
                <div class="coin-card">
                    <img src="../images/ancient2.jpg" alt="Ancient Coin 2">
                    <h4>Athenian Owl</h4>
                    <p>Famous silver tetradrachm from ancient Athens, featuring an owl.</p>
                    <button class="btn btn-primary" onclick="showPopup('Athenian Owl', 'This coin was widely used in trade and symbolized wisdom and prosperity in ancient Greece.')">Learn More</button>
                </div>
            </div>
        </section>

        <footer> © 2026 Numismatic Encyclopedia | All Rights Reserved </footer>
    </div>

    <div id="popup" class="popup">
        <div class="popup-content">
            <span class="close" onclick="closePopup()">&times;</span>
            <h3 id="popup-title"></h3>
            <p id="popup-text"></p>
        </div>
    </div>

    <script src="../JS/sidebar.js"></script>
    <script src="../JS/coin-info.js"></script>
    <script src="../JS/button-handlers.js"></script>
</body>

</html>