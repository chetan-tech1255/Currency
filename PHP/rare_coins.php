<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rare Coins - Numismatic Encyclopedia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../CSS/home.css">
    <link rel="stylesheet" href="../CSS/coin-info.css">
</head>

<body>
    <button id="sidebarToggle" class="sidebar-toggle" aria-label="Toggle navigation">&#9776;</button>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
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
                <h2>Rare Coins</h2>
                <p>Explore some of the most valuable and rare coins in history.</p>
                <div class="coin-grid">
                    <div class="coin-card">
                        <img src="../images/rare1.jpg" alt="Rare Coin 1">
                        <h4>1894-S dime</h4>
                        <p>One of the rarest U.S. coins, with only 24 minted.</p>
                        <button class="btn btn-primary" onclick="showPopup('1894-S dime', 'This dime sold for over $1 million at auction due to its extreme rarity.')">Learn More</button>
                    </div>
                    <div class="coin-card">
                        <img src="../images/rare2.jpg" alt="Rare Coin 2">
                        <h4>1933 Double Eagle</h4>
                        <p>A $20 gold coin that was never officially released.</p>
                        <button class="btn btn-primary" onclick="showPopup('1933 Double Eagle', 'Most of these coins were melted down, making survivors extremely valuable.')">Learn More</button>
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