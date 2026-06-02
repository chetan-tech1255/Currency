<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saved Favorites - Numismatic Encyclopedia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../CSS/home.css">
    <link rel="stylesheet" href="../CSS/favorites.css">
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
            <h2>Saved Favorites</h2>
            <p class="lead">Your personal collection of favorite coins and artifacts.</p>
            <div id="favorites-container">
                <p>Loading your saved favorites...</p>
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
    <script>
        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function buildId(item, index) {
            const base = `${item.name || 'coin'}-${item.year || ''}-${index}`;
            let hash = 0;
            for (let i = 0; i < base.length; i++) {
                hash = ((hash << 5) - hash) + base.charCodeAt(i);
                hash |= 0;
            }
            return Math.abs(hash);
        }

        function normalizeImagePath(fileName) {
            return `../images/${String(fileName || '').replace(/^\/+/, '')}`;
        }

        function getRelatedImageCandidates(coin = {}) {
            const text = [
                coin.name,
                coin.country,
                coin.origin,
                coin.material,
                coin.period,
                coin.year
            ]
                .map((value) => String(value || '').toLowerCase())
                .join(' ')
                .replace(/\([^)]*\)/g, ' ')
                .replace(/[^a-z0-9\s]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();

            if (!text) {
                return [];
            }

            const stopWords = new Set(['coin', 'coins', 'the', 'of', 'and', 'era', 'period', 'ancient', 'modern']);
            const tokens = text
                .split(' ')
                .map((token) => token.trim())
                .filter((token) => token && !stopWords.has(token));

            const phrases = [];
            for (let size = 4; size >= 1; size -= 1) {
                for (let i = 0; i <= tokens.length - size; i += 1) {
                    phrases.push(tokens.slice(i, i + size).join('_'));
                }
            }

            const uniquePhrases = Array.from(new Set(phrases)).filter((phrase) => phrase.length >= 3);
            const candidates = [];

            uniquePhrases.forEach((phrase) => {
                candidates.push(`../images/${phrase}.jpg`);
                candidates.push(`../images/${phrase}.png`);
            });

            return Array.from(new Set(candidates));
        }

        function loadFirstAvailableImage(candidates) {
            return new Promise((resolve) => {
                if (!candidates.length) {
                    resolve(null);
                    return;
                }

                const tryIndex = (index) => {
                    if (index >= candidates.length) {
                        resolve(null);
                        return;
                    }

                    const testImg = new Image();
                    testImg.onload = () => resolve(candidates[index]);
                    testImg.onerror = () => tryIndex(index + 1);
                    testImg.src = candidates[index];
                };

                tryIndex(0);
            });
        }

        function dedupeGalleryItems(items) {
            const seen = new Map();

            items.forEach((item) => {
                const imageKey = String(item.image || '').trim().toLowerCase();
                const key = imageKey
                    ? `image|${imageKey}`
                    : [
                        String(item.name || '').trim().toLowerCase(),
                        String(item.country || item.origin || '').trim().toLowerCase(),
                        String(item.year || '').trim().toLowerCase(),
                        String(item.material || '').trim().toLowerCase(),
                    ].join('|');

                if (!seen.has(key)) {
                    seen.set(key, item);
                }
            });

            return Array.from(seen.values());
        }

        function loadFavoriteIds() {
            try {
                return JSON.parse(localStorage.getItem('coinFavorites') || '[]')
                    .map((id) => Number(id))
                    .filter((id) => Number.isInteger(id) && id > 0);
            } catch (_error) {
                return [];
            }
        }

        function saveFavoriteIds(ids) {
            const normalized = Array.from(new Set(
                ids
                    .map((id) => Number(id))
                    .filter((id) => Number.isInteger(id) && id > 0)
            ));
            localStorage.setItem('coinFavorites', JSON.stringify(normalized));
        }

        function renderFavorites(container, favoriteCoins) {
            if (!favoriteCoins.length) {
                container.innerHTML = '<p class="text-center mt-5">Saved IDs mil gaye, lekin matching coins dataset me nahi mile. <a href="gallery.php">Gallery</a> me jaake dubara save kijiye.</p>';
                return;
            }

            const html = `
                <div class="grid">
                    ${favoriteCoins.map((coin) => `
                        <div class="card">
                            <img
                                src="${escapeHtml(normalizeImagePath(coin.image))}"
                                alt="${escapeHtml(coin.name || 'Coin')}"
                                class="card-img"
                                loading="lazy"
                                data-coin-name="${escapeHtml(coin.name || '')}"
                                data-coin-country="${escapeHtml(coin.country || coin.origin || '')}"
                                data-coin-material="${escapeHtml(coin.material || '')}"
                                data-coin-period="${escapeHtml(coin.period || '')}"
                                data-coin-year="${escapeHtml(coin.year || '')}"
                            >
                            <h3>${escapeHtml(coin.name || 'Unnamed Coin')}</h3>
                            <p><strong>Origin:</strong> ${escapeHtml(coin.country || coin.origin || 'Unknown')}</p>
                            <p><strong>Year:</strong> ${escapeHtml(coin.year || 'Unknown')}</p>
                            <p><strong>Material:</strong> ${escapeHtml(coin.material || 'Unknown')}</p>
                            <button class="btn remove-favorite" data-coin-id="${coin.id}">Remove</button>
                        </div>
                    `).join('')}
                </div>
            `;

            container.innerHTML = html;

            container.querySelectorAll('.card-img').forEach((img) => {
                img.addEventListener('error', () => {
                    const coin = {
                        name: img.dataset.coinName || '',
                        country: img.dataset.coinCountry || '',
                        origin: img.dataset.coinCountry || '',
                        material: img.dataset.coinMaterial || '',
                        period: img.dataset.coinPeriod || '',
                        year: img.dataset.coinYear || ''
                    };
                    loadFirstAvailableImage(getRelatedImageCandidates(coin)).then((relatedSrc) => {
                        if (relatedSrc) {
                            img.src = relatedSrc;
                        }
                    });
                }, { once: true });
            });

            container.querySelectorAll('.remove-favorite').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const coinId = Number(btn.dataset.coinId);
                    const next = loadFavoriteIds().filter((id) => id !== coinId);
                    saveFavoriteIds(next);
                    location.reload();
                });
            });
        }

        document.addEventListener('DOMContentLoaded', async () => {
            const container = document.getElementById('favorites-container');
            const savedFavorites = loadFavoriteIds();

            if (!savedFavorites.length) {
                container.innerHTML = '<p class="text-center mt-5">You haven\'t saved any items yet. <a href="gallery.php">Browse the gallery</a> and click the heart icon to add favorites.</p>';
                return;
            }

            try {
                const response = await fetch('../data/world_coins_verified.json');
                const items = await response.json();

                if (!response.ok || !Array.isArray(items) || !items.length) {
                    throw new Error('Dataset unavailable');
                }

                const galleryItems = dedupeGalleryItems(items).slice(0, 120).map((item, index) => ({
                    ...item,
                    id: buildId(item, index),
                }));

                const favoriteCoins = galleryItems.filter((item) => savedFavorites.includes(item.id));
                renderFavorites(container, favoriteCoins);
            } catch (_error) {
                container.innerHTML = '<p class="text-center mt-5">Favorites load nahi ho pa rahe. Data file unavailable hai. Thodi der baad retry karein.</p>';
            }
        });
    </script>
    <script>
    </script>
</body>

</html>