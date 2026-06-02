<?php
session_start();

include 'db.php';
require_once __DIR__ . '/auth_helpers.php';

app_auth_ensure_tables($conn);
app_auth_bootstrap_remembered_session($conn);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Numismatic Encyclopedia - Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../CSS/home.css">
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
                <span class="welcome-msg" id="welcomeMsg"><span data-i18n="home.status">Welcome,</span> <span id="userName"><?php echo htmlspecialchars(!empty($_SESSION['first_name']) ? $_SESSION['first_name'] : 'User'); ?></span></span>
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
        <section class="hero">
            <div class="hero-inner">
                <h1 data-i18n="home.heroTitle">Discover the Stories Behind Every Coin</h1>
                <p data-i18n="home.heroLead">Explore rare collections, unlock historic insights and track live numismatic highlights with our
                    interactive archive.</p>

                <div class="hero-actions">
                    <button class="btn-primary explore-btn" data-i18n="home.exploreCollections">Explore Collections</button>
                    <a href="coins_all.php" class="btn-secondary" data-i18n="home.browseAllCoins">Browse All Coins</a>
                </div>

                <div class="hero-meta">
                    <span><span data-i18n="home.liveTime">Live Time:</span> <strong id="live-clock">--:--:--</strong></span>
                    <span><span data-i18n="home.date">Date:</span> <strong id="today-date">--</strong></span>
                    <span><span data-i18n="home.status">Welcome,</span> <strong id="user-state-label"><?php echo htmlspecialchars(!empty($_SESSION['first_name']) ? $_SESSION['first_name'] : 'User'); ?></strong></span>
                </div>
            </div>
        </section>

        <section class="section spotlight" id="spotlight">
            <div class="section-headline">
                <h2 data-i18n="home.featuredTitle">Featured Coin Spotlight</h2>
                <p class="lead" data-i18n="home.featuredLead">Live rotating coin cards powered by your collection datasets and historical metadata.</p>
            </div>
            <div class="spotlight-inner">
                <div class="spotlight-content">
                    <h3 id="spotlight-title">Loading featured coin...</h3>
                    <p id="spotlight-description">Preparing coin intelligence feed.</p>
                    <div class="spotlight-meta">
                        <span id="spotlight-origin">Origin: --</span>
                        <span id="spotlight-year">Year: --</span>
                        <span id="spotlight-value">Estimated Value: --</span>
                        <span id="spotlight-highlight">--</span>
                    </div>
                    <div class="spotlight-actions">
                        <button id="spotlight-prev" class="btn-secondary" type="button">Previous</button>
                        <button id="spotlight-next" class="btn-primary" type="button">Next</button>
                    </div>
                </div>
                <aside class="spotlight-visual" aria-live="polite">
                    <img id="spotlight-image" alt="Featured coin image" loading="lazy" hidden />
                    <div id="spotlight-image-fallback" class="spotlight-image-fallback">
                        Matching coin image loading...
                    </div>
                </aside>
            </div>
        </section>

        <section class="section ai-zone" id="ai-zone">
            <h2 data-i18n="home.aiTitle">AI Research Assistant</h2>
            <p class="lead" data-i18n="home.aiLead">Ask in natural language and get smart summaries, quick recommendations and valuation hints.</p>
            <div class="ai-grid">
                <article class="ai-card">
                    <h3 data-i18n="home.askCoinAi">Ask Coin AI</h3>
                    <label for="ai-query" class="sr-only" data-i18n="home.askCoinAi">Ask query</label>
                    <textarea id="ai-query" rows="3" data-i18n-placeholder="home.aiQueryPlaceholder" placeholder="Example: best ancient gold coins for beginners with strong historical value"></textarea>
                    <button id="ai-run" class="btn-primary" type="button" data-i18n="home.generateInsight">Generate Insight</button>
                    <div id="ai-answer" class="ai-answer" data-i18n="home.aiAnswerPlaceholder">Type your query and click Generate Insight.</div>
                    <div id="ai-recommendations" class="pill-list"></div>
                    <p class="ai-related-hint" data-i18n="home.aiTypeHint">Click any result chip to open related database info in popup.</p>
                </article>
                <article class="ai-card">
                    <h3 data-i18n="home.identifyTitle">AI Coin Identifier</h3>
                    <label for="ai-identify-image" data-i18n="home.uploadCoinImage">Upload Coin Image</label>
                    <input id="ai-identify-image" type="file" accept="image/*" />
                    <label for="ai-identify-hint" data-i18n="home.identifyHint">Optional Hint</label>
                    <textarea id="ai-identify-hint" rows="2" data-i18n-placeholder="home.identifyHintPlaceholder" placeholder="Example: obverse has lion symbol, old script looks Persian, silver tone"></textarea>
                    <button id="ai-identify-run" class="btn-primary" type="button" data-i18n="home.identifyNow">Identify Coin</button>
                    <div id="ai-identify-answer" class="ai-answer" data-i18n="home.identifyPlaceholder">Upload a coin image and add hints to get likely matches.</div>
                    <div id="ai-identify-recommendations" class="pill-list"></div>
                </article>
                
            </div>
        </section>

        <section class="section quick-lanes" id="quick-lanes">
            <h2 data-i18n="home.fastLanesTitle">Fast Action Lanes</h2>
            <div class="lane-slider" aria-label="Fast action links slider">
                <div class="lane-viewport">
                    <div class="lane-track">
                        <a href="coins_all.php" class="lane-card" data-i18n="home.exploreInventory">Explore Inventory</a>
                        <a href="favorites.php" class="lane-card" data-i18n="home.myFavorites">My Favorites</a>
                        <a href="research.php" class="lane-card" data-i18n="home.researchArchive">Research Archive</a>
                        <a href="gallery.php" class="lane-card" data-i18n="home.galleryMode">Gallery Mode</a>
                        <a href="contact.php" class="lane-card" data-i18n="home.contactTeam">Contact Team</a>
                        <a href="about.php" class="lane-card" data-i18n="home.projectStory">Project Story</a>
                    </div>
                </div>
            </div>
            <div class="lane-dots" aria-label="Fast action slider pagination"></div>
        </section>

        <section class="section">
            <h2 data-i18n="home.collectionsTitle">Explore Collections</h2>
            <p class="lead" data-i18n="home.collectionsLead">Pick a category below to instantly explore curated coins, and unlock deep details with a
                single click. Try searching to filter categories fast.</p>

            <div style="max-width: 560px; margin: 0 auto 24px;">
                <input id="collection-search" type="search"
                    data-i18n-placeholder="home.searchCategories"
                    placeholder="Search categories (e.g. Asian, Ancient, European)"
                    style="width:100%; padding: 15px 16px;margin :20px auto auto auto; border-radius: 12px; border: 3px solid rgba(255,255,255,0.18); background: rgba(255,255,255,0.06); color: rgba(245,245,245,0.9); outline: none;" />
            </div>

            <div class="grid" id="about-cards">
            </div>
        </section>

        <section class="section" id="compare-section">
            <h2 data-i18n="home.compareTitle">Coin Compare Lab</h2>
            <p class="lead" data-i18n="home.compareLead">Select any two coins and get instant side-by-side analysis.</p>
            <div class="compare-wrap">
                <label>Coin A
                    <select id="compare-a"></select>
                </label>
                <label>Coin B
                    <select id="compare-b"></select>
                </label>
                <button id="compare-run" class="btn-primary" type="button" data-i18n="home.compareNow">Compare Now</button>
            </div>
            <div id="compare-result" class="compare-result" data-i18n="home.comparisonOutput">Comparison output will appear here.</div>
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

    <div id="ai-related-modal" class="ai-related-modal" aria-hidden="true">
        <div class="ai-related-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="ai-related-modal-title">
            <button id="ai-related-modal-close" class="ai-related-modal__close" type="button" aria-label="Close related information">&times;</button>
            <h3 id="ai-related-modal-title">Coin Related Information</h3>
            <div id="ai-related-modal-body" class="ai-related-info">Loading...</div>
        </div>
    </div>

    <script>
        window.userLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;
        
        // Responsive name font sizing
        function adjustWelcomeFontSize() {
            const nameEl = document.getElementById('userName');
            if (!nameEl) return;
            
            const name = nameEl.textContent.trim();
            const msgEl = document.getElementById('welcomeMsg');
            
            if (name.length > 20) {
                msgEl.style.fontSize = 'clamp(0.65rem, 1.8vw, 1.2rem)';
            } else if (name.length > 15) {
                msgEl.style.fontSize = 'clamp(0.8rem, 2.2vw, 1.4rem)';
            } else if (name.length > 10) {
                msgEl.style.fontSize = 'clamp(0.9rem, 2.5vw, 1.6rem)';
            } else {
                msgEl.style.fontSize = 'clamp(1rem, 3vw, 1.8rem)';
            }
        }
        
        document.addEventListener('DOMContentLoaded', adjustWelcomeFontSize);
        window.addEventListener('resize', adjustWelcomeFontSize);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../JS/sidebar.js"></script>
    <script src="../JS/home-dynamic.js"></script>
    <script src="../JS/home.js"></script>
</body>

</html>