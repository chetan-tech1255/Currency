<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Indian Coins - Numismatic Encyclopedia</title>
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
            <h2>Indian Coins</h2>
            <p>Discover the rich history of coinage in India from ancient times to modern era.</p>
            <div class="coin-grid">
                <div class="coin-card">
                    <img src="../images/indian1.jpg" alt="Indian Coin 1">
                    <h4>Mauryan Karshapana</h4>
                    <p>Punch-marked silver coins from the Mauryan Empire.</p>
                    <button class="btn btn-primary" onclick="showPopup('Mauryan Karshapana', 'These coins were used during the reign of Emperor Ashoka and featured various symbols punched into the metal.')">Learn More</button>
                </div>
                <div class="coin-card">
                    <img src="../images/indian2.jpg" alt="Indian Coin 2">
                    <h4>Mughal Mohur</h4>
                    <p>Gold coins minted during the Mughal period.</p>
                    <button class="btn btn-primary" onclick="showPopup('Mughal Mohur', 'The Mohur was a standard unit of currency in the Mughal Empire, often used for large transactions.')">Learn More</button>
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