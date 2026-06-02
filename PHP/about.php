<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About - Numismatic Encyclopedia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../CSS/home.css">
    <link rel="stylesheet" href="../CSS/about.css">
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
        <section class="section">
            <h2>About Us</h2>
            <p class="lead">This project is dedicated to preserving the history of coins and currency from around the
                world. Through research, documentation and a growing gallery, we aim to make numismatic knowledge
                accessible to everyone.</p>

            <div class="grid">
                <div class="card">
                    <h3>Our Mission</h3>
                    <p>Provide collectors, researchers, and curious minds with a rich, interactive archive of coin
                        stories from every era.</p>
                </div>
                <div class="card">
                    <h3>Our Collection</h3>
                    <p>We curate rare coins from ancient empires to modern mints, with detailed metadata and historical
                        context.</p>
                </div>
                <div class="card">
                    <h3>Why Numismatics?</h3>
                    <p>Coins capture economic history, art, politics and culture in a small, portable relic. Each one
                        tells a story.</p>
                </div>
            </div>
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../JS/sidebar.js"></script>
    <script src="../JS/home.js"></script>
</body>

</html>