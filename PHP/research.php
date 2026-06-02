<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Latest Research - Numismatic Encyclopedia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../CSS/home.css">
    <link rel="stylesheet" href="../CSS/research.css">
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
            <h2>Latest Research Highlights</h2>
            <p class="lead">Dive into recent discoveries and coin-study stories curated from our archive.</p>
            <div class="grid" id="research-items">
                <!-- Research items loaded via JS -->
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
    <script src="../JS/home-dynamic.js"></script>
    <script src="../JS/home.js"></script>
</body>

</html>