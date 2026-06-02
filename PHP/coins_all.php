<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore All Coins - Numismatic Encyclopedia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../CSS/home.css">
    <link rel="stylesheet" href="../CSS/coins-all.css">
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
            <h2 class="section-title" data-i18n="coins.pageTitle">Explore All Coins</h2>
            <p class="lead" data-i18n="coins.lead">Browse through curated coin categories and use smart filters to find the exact coin profile faster.</p>

            <div class="explorer-toolbar">
                <input id="coin-search" type="search" data-i18n-placeholder="coins.searchPlaceholder" placeholder="Search by name, period, origin, material, year" />
                <select id="sort-filter">
                    <option value="name-asc" data-i18n="coins.sortNameAsc">Sort: Name A-Z</option>
                    <option value="name-desc" data-i18n="coins.sortNameDesc">Sort: Name Z-A</option>
                    <option value="period-asc" data-i18n="coins.sortPeriodAsc">Sort: Period A-Z</option>
                    <option value="period-desc" data-i18n="coins.sortPeriodDesc">Sort: Period Z-A</option>
                </select>
                <select id="per-page-filter">
                    <option value="6">6 / page</option>
                    <option value="12" selected>12 / page</option>
                    <option value="24">24 / page</option>
                </select>
                <button id="favorites-only" type="button" class="reset-btn" data-i18n="coins.favoritesOnly">Favorites Only</button>
                <button id="reset-filters" type="button" class="reset-btn" data-i18n="coins.reset">Reset</button>
            </div>

            <div class="quick-filter-wrap">
                <span class="quick-filter-label" data-i18n="coins.quickFilters">Quick Filters:</span>
                <div class="quick-filter-chips" id="quick-filter-chips"></div>
            </div>

            <div class="results-meta" id="results-meta" data-i18n="coins.loading">Loading data...</div>

            <div class="category-grid" id="category-buttons"></div>
            <div class="coins-display" id="coins-display"></div>
            <div class="pagination-wrap" id="pagination-wrap"></div>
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
    <script src="../JS/coins-explorer.js"></script>
    <script src="../JS/home.js"></script>

    <div class="modal fade" id="coinDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content coin-detail-modal-content">
                <div class="modal-header coin-detail-header">
                    <h5 class="modal-title" id="coin-detail-title">Coin Detail</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="coin-detail-body"></div>
            </div>
        </div>
    </div>
</body>

</html>