// home-dynamic.js - dynamically load coin categories and display as cards

const dynamicCoinCategories = [];
const resolvedCoinImageCache = new Map();

// Load and display coins when button is clicked
document.addEventListener('DOMContentLoaded', () => {
    // Explore button - shows coin categories (with login check)
    const exploreBtn = document.querySelector('.explore-btn');
    if (exploreBtn) {
        exploreBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const aboutSection = document.getElementById('about-cards');
            if (aboutSection && aboutSection.innerHTML === '') {
                loadCoinCategories();
            }
            aboutSection?.scrollIntoView({ behavior: 'smooth' });
        });
    }

    // Load initial content
    loadCoinCategories();

    const researchContainer = document.getElementById('research-cards');
    if (researchContainer) {
        loadResearchHighlights();
        // Refresh research every 30 seconds
        setInterval(loadResearchHighlights, 30000);
    }
});

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function normalizeCountryName(coin) {
    const value = (coin.country || coin.origin || 'Unknown Region').trim();
    return value.replace(/\s*\([^)]*\)\s*$/g, '').trim() || value;
}

function groupCoinsByCountry(coins) {
    return coins.reduce((acc, coin) => {
        const country = normalizeCountryName(coin);
        if (!acc[country]) {
            acc[country] = [];
        }
        acc[country].push(coin);
        return acc;
    }, {});
}

function normalizeCoinRecord(coin) {
    const safe = coin || {};
    const country = String(safe.country || safe.origin || 'Unknown Country').trim() || 'Unknown Country';
    const origin = String(safe.origin || country).trim() || 'Unknown Origin';

    return {
        ...safe,
        name: String(safe.name || 'Unnamed Coin').trim() || 'Unnamed Coin',
        period: String(safe.period || 'Period not specified').trim() || 'Period not specified',
        country,
        origin,
        material: String(safe.material || 'Material not specified').trim() || 'Material not specified',
        year: String(safe.year || 'Year not specified').trim() || 'Year not specified',
        description: String(safe.description || 'Description not available').trim() || 'Description not available',
        significance: String(safe.significance || 'Significance not available').trim() || 'Significance not available',
        image: String(safe.image || '').trim(),
        imageVerified: Boolean(safe.imageVerified),
        imageSource: String(safe.imageSource || '').trim(),
        imageLicense: String(safe.imageLicense || '').trim(),
        imageAttribution: String(safe.imageAttribution || '').trim()
    };
}

function normalizeImageKey(imageValue) {
    return String(imageValue || '').trim().toLowerCase();
}

function buildCoinFingerprint(coin) {
    return [
        coin.name,
        coin.country,
        coin.origin,
        coin.year,
        coin.period,
        coin.material,
        coin.description,
        coin.significance
    ].map((value) => String(value || '').trim().toLowerCase()).join('|');
}

function dedupeCountryCoins(coins) {
    const seenImages = new Set();
    const seenRecords = new Set();
    const uniqueCoins = [];

    coins.forEach((coin) => {
        const normalized = normalizeCoinRecord(coin);
        const imageKey = normalizeImageKey(normalized.image);
        const recordKey = buildCoinFingerprint(normalized);

        if (imageKey && seenImages.has(imageKey)) {
            return;
        }

        if (seenRecords.has(recordKey)) {
            return;
        }

        if (imageKey) {
            seenImages.add(imageKey);
        }

        seenRecords.add(recordKey);
        uniqueCoins.push(normalized);
    });

    return uniqueCoins;
}

function fetchCoinDataset(categoryName) {
    const url = new URL('../PHP/coins_api.php', window.location.href);
    url.searchParams.set('category', categoryName);
    url.searchParams.set('perPage', '200');
    url.searchParams.set('page', '1');

    return fetch(url.toString())
        .then((res) => {
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }
            return res.json();
        })
        .then((data) => (Array.isArray(data.items) ? data.items : []));
}

function getImageCandidates(imageName) {
    if (!imageName) return [];

    if (/^(https?:|data:|\/)/i.test(imageName)) {
        return [imageName];
    }

    const file = String(imageName).replace(/^\.\//, '');
    return [
        `../images/${file}`,
        `images/${file}`,
        `/myProject/images/${file}`,
        `../images/uploads/${file}`,
        `images/uploads/${file}`
    ];
}

function hashString(value) {
    let hash = 0;
    const input = String(value || 'coin');
    for (let i = 0; i < input.length; i += 1) {
        hash = ((hash << 5) - hash) + input.charCodeAt(i);
        hash |= 0;
    }
    return Math.abs(hash);
}

function getCoinTheme(coin) {
    const key = `${coin.name || ''}|${coin.country || ''}|${coin.material || ''}`;
    const palettes = [
        { bgA: '#5a472f', bgB: '#201910', ringA: '#f6e2a4', ringB: '#cca34a', ringC: '#7c5f22', text: '#5d4517' },
        { bgA: '#39444f', bgB: '#161d24', ringA: '#dbe5ef', ringB: '#a9bacb', ringC: '#6b7888', text: '#2f3a45' },
        { bgA: '#5c3f33', bgB: '#201612', ringA: '#efc3a2', ringB: '#bd825f', ringC: '#6f452d', text: '#5a311c' },
        { bgA: '#3f4f39', bgB: '#141a12', ringA: '#d8e5bd', ringB: '#a8bc7a', ringC: '#5d6f3f', text: '#3f4d28' },
        { bgA: '#4c3f57', bgB: '#18131f', ringA: '#e3d6ef', ringB: '#b8a1d1', ringC: '#6f5b86', text: '#4f3d67' }
    ];

    return palettes[hashString(key) % palettes.length];
}

function escapeXml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function createCoinPlaceholderDataUri(coin) {
    const coinName = (coin.name || 'Coin').slice(0, 28);
    const region = normalizeCountryName(coin).slice(0, 24);
    const year = String(coin.year || coin.period || 'Historic').slice(0, 16);
    const material = String(coin.material || 'Collectible').slice(0, 14);
    const theme = getCoinTheme(coin);
    const initials = coinName
        .split(/\s+/)
        .filter(Boolean)
        .map((word) => word[0])
        .join('')
        .slice(0, 3)
        .toUpperCase() || 'CN';

    const svg = `<svg xmlns='http://www.w3.org/2000/svg' width='640' height='420' viewBox='0 0 640 420'>
        <defs>
            <radialGradient id='bg' cx='38%' cy='28%' r='80%'>
                <stop offset='0%' stop-color='${theme.bgA}'/>
                <stop offset='52%' stop-color='${theme.bgB}'/>
                <stop offset='100%' stop-color='#121212'/>
            </radialGradient>
            <radialGradient id='coinOuter' cx='32%' cy='28%' r='74%'>
                <stop offset='0%' stop-color='${theme.ringA}'/>
                <stop offset='48%' stop-color='${theme.ringB}'/>
                <stop offset='100%' stop-color='${theme.ringC}'/>
            </radialGradient>
            <radialGradient id='coinInner' cx='35%' cy='30%' r='72%'>
                <stop offset='0%' stop-color='#fff4cf'/>
                <stop offset='52%' stop-color='#e0bf60'/>
                <stop offset='100%' stop-color='#9f7d2c'/>
            </radialGradient>
        </defs>
        <rect width='640' height='420' fill='url(#bg)'/>
        <circle cx='320' cy='180' r='138' fill='url(#coinOuter)' stroke='${theme.ringC}' stroke-width='6'/>
        <circle cx='320' cy='180' r='112' fill='url(#coinInner)' stroke='rgba(255,255,255,0.35)' stroke-width='2'/>
        <circle cx='320' cy='180' r='86' fill='none' stroke='rgba(110,84,24,0.35)' stroke-width='2'/>
        <text x='320' y='192' text-anchor='middle' font-family='Segoe UI, Arial, sans-serif' font-size='52' font-weight='700' fill='${theme.text}'>${escapeXml(initials)}</text>
        <text x='320' y='305' text-anchor='middle' font-family='Segoe UI, Arial, sans-serif' font-size='28' font-weight='700' fill='rgba(255,255,255,0.96)'>${escapeXml(coinName)}</text>
        <text x='320' y='338' text-anchor='middle' font-family='Segoe UI, Arial, sans-serif' font-size='20' fill='rgba(255,255,255,0.9)'>${escapeXml(region)}</text>
        <text x='320' y='364' text-anchor='middle' font-family='Segoe UI, Arial, sans-serif' font-size='18' fill='rgba(255,255,255,0.82)'>${escapeXml(year)}</text>
        <text x='320' y='386' text-anchor='middle' font-family='Segoe UI, Arial, sans-serif' font-size='16' fill='rgba(255,255,255,0.78)'>${escapeXml(material)}</text>
    </svg>`;

    return `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg)}`;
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

function buildCoinImageCacheKey(coin) {
    const normalized = normalizeCoinRecord(coin);
    return `${buildCoinFingerprint(normalized)}|${normalizeImageKey(normalized.image)}`;
}

function resolveCoinImageSource(coin) {
    const normalizedCoin = normalizeCoinRecord(coin);
    const cacheKey = buildCoinImageCacheKey(normalizedCoin);

    if (resolvedCoinImageCache.has(cacheKey)) {
        return Promise.resolve(resolvedCoinImageCache.get(cacheKey));
    }

    const primaryCandidates = getImageCandidates(normalizedCoin.image);

    return loadFirstAvailableImage(primaryCandidates).then((availableSrc) => {
        const resolved = {
            src: availableSrc || createCoinPlaceholderDataUri(normalizedCoin),
            isPlaceholder: !availableSrc,
        };
        resolvedCoinImageCache.set(cacheKey, resolved);
        return resolved;
    });
}

window.resolveCoinImageSource = resolveCoinImageSource;

function bindCoinImage(img, placeholder, coin) {
    if (!img) return;

    const requestToken = `${Date.now()}-${Math.random()}`;
    img.dataset.requestToken = requestToken;

    img.hidden = true;
    img.removeAttribute('src');
    img.classList.remove('is-real-photo');

    if (placeholder) {
        const dot = placeholder.querySelector('.placeholder-dot');
        if (dot) {
            dot.textContent = 'LOADING';
        }
        placeholder.classList.remove('is-hidden');
    }

    resolveCoinImageSource(coin).then((resolvedImage) => {
        if (img.dataset.requestToken !== requestToken || !resolvedImage?.src) {
            return;
        }

        img.src = resolvedImage.src;
        img.hidden = false;
        img.classList.toggle('is-real-photo', !resolvedImage.isPlaceholder);
        placeholder?.classList.add('is-hidden');
    });
}

function renderCountryButtons(countries, selectedCountry, container, onSelect) {
    container.innerHTML = '';

    countries.forEach((countryEntry) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = `country-chip ${countryEntry.country === selectedCountry ? 'active' : ''}`;
        btn.textContent = `${countryEntry.country}`;
        btn.addEventListener('click', () => onSelect(countryEntry.country));
        container.appendChild(btn);
    });
}

function renderCoinsForCountry(coins, country, target, countInfo = {}) {
    target.innerHTML = '';

    const uniqueCoins = dedupeCountryCoins(Array.isArray(coins) ? coins : []);

    if (!uniqueCoins.length) {
        target.innerHTML = '<div class="country-empty">No coin data available for this country.</div>';
        return;
    }

    const info = document.createElement('div');
    info.className = 'country-meta';
    const recordCount = Number.isFinite(countInfo.rawCount) ? countInfo.rawCount : uniqueCoins.length;
    info.innerHTML = `<h4>${escapeHtml(country)}</h4><p>${recordCount} records found | ${uniqueCoins.length} unique image cards</p>`;
    target.appendChild(info);

    const coinGrid = document.createElement('div');
    coinGrid.className = 'country-coin-grid';

    uniqueCoins.forEach((coin) => {
        const normalizedCoin = normalizeCoinRecord(coin);
        const card = document.createElement('article');
        card.className = 'country-coin-card';

        card.innerHTML = `
            <div class="coin-card-image">
                <img alt="${escapeHtml(normalizedCoin.name)}" class="coin-image" loading="lazy" />
                <div class="coin-image-placeholder">
                    <span class="placeholder-dot">COIN</span>
                </div>
            </div>
            <div class="coin-card-content">
                <h5>${escapeHtml(normalizedCoin.name)}</h5>
                <p><strong>Period:</strong> ${escapeHtml(normalizedCoin.period)}</p>
                <p><strong>Country:</strong> ${escapeHtml(normalizedCoin.country)}</p>
                <p><strong>Origin:</strong> ${escapeHtml(normalizedCoin.origin)}</p>
                <p><strong>Material:</strong> ${escapeHtml(normalizedCoin.material)}</p>
                <p><strong>Year:</strong> ${escapeHtml(normalizedCoin.year)}</p>
                <p class="description"><strong>Description:</strong> ${escapeHtml(normalizedCoin.description)}</p>
                <p class="significance"><strong>Significance:</strong> ${escapeHtml(normalizedCoin.significance)}</p>
            </div>
        `;

        const imageElement = card.querySelector('.coin-image');
        const imagePlaceholder = card.querySelector('.coin-image-placeholder');
        bindCoinImage(imageElement, imagePlaceholder, normalizedCoin);

        coinGrid.appendChild(card);
    });

    target.appendChild(coinGrid);
}

function showCountryCoinsExplorer(categoryName, categoryTitle) {
    fetchCoinDataset(categoryName)
        .then((coins) => {
            const coinArray = (Array.isArray(coins) ? coins : []).map(normalizeCoinRecord);
            const grouped = groupCoinsByCountry(coinArray);
            const countryEntries = Object.entries(grouped)
                .map(([country, countryCoins]) => ({
                    country,
                    rawCount: countryCoins.length,
                    coins: dedupeCountryCoins(countryCoins),
                }))
                .sort((a, b) => {
                    const diff = b.coins.length - a.coins.length;
                    if (diff !== 0) return diff;
                    return a.country.localeCompare(b.country);
                });

            const modal = document.createElement('div');
            modal.className = 'modal fade category-explorer-modal';
            modal.setAttribute('tabindex', '-1');

            modal.innerHTML = `
                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                    <div class="modal-content category-explorer-content">
                        <div class="modal-header category-explorer-header">
                            <div class="category-explorer-title-wrap">
                                <h5 class="modal-title">${escapeHtml(categoryTitle)} by Country</h5>
                                <small class="category-steps">Step 1: Choose country  Step 2: Explore all related coins</small>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body category-explorer-body">
                            <aside class="country-sidebar">
                                <label for="country-search" class="country-search-label">Find Country</label>
                                <input id="country-search" class="country-search-input" type="search" placeholder="Type country name..." />
                                <div class="country-list" id="country-list"></div>
                            </aside>
                            <section class="country-details" id="country-details"></section>
                        </div>
                    </div>
                </div>`;

            document.body.appendChild(modal);

            const listContainer = modal.querySelector('#country-list');
            const detailContainer = modal.querySelector('#country-details');
            const searchInput = modal.querySelector('#country-search');

            if (!countryEntries.length) {
                detailContainer.innerHTML = '<div class="country-empty">No data found in this category.</div>';
            } else {
                let selectedCountry = countryEntries[0].country;
                let filteredCountries = [...countryEntries];

                const updateView = () => {
                    renderCountryButtons(filteredCountries, selectedCountry, listContainer, (country) => {
                        selectedCountry = country;
                        updateView();
                    });

                    const currentEntry = filteredCountries.find((entry) => entry.country === selectedCountry)
                        || countryEntries.find((entry) => entry.country === selectedCountry)
                        || filteredCountries[0]
                        || countryEntries[0];

                    if (!currentEntry) {
                        detailContainer.innerHTML = '<div class="country-empty">Try another search term to view coins.</div>';
                        return;
                    }

                    renderCoinsForCountry(currentEntry.coins, currentEntry.country, detailContainer, currentEntry);
                };

                searchInput.addEventListener('input', () => {
                    const term = searchInput.value.trim().toLowerCase();
                    filteredCountries = countryEntries.filter((entry) => entry.country.toLowerCase().includes(term));

                    if (!filteredCountries.some((entry) => entry.country === selectedCountry)) {
                        selectedCountry = filteredCountries[0]?.country || '';
                    }

                    if (!selectedCountry) {
                        listContainer.innerHTML = '<div class="country-empty">No countries match your search.</div>';
                        detailContainer.innerHTML = '<div class="country-empty">Try another search term to view coins.</div>';
                        return;
                    }

                    updateView();
                });

                updateView();
            }

            const bsModal = new bootstrap.Modal(modal);
            bsModal.show();
            modal.addEventListener('hidden.bs.modal', () => modal.remove());
        })
        .catch((err) => {
            console.error('Failed to load coin data', err);
            showPopup('Coin data could not be loaded right now.', 'error');
        });
}

// helpers to guard actions with login
function handleCategoryClick(categoryName, title) {
    const loggedIn = window.userLoggedIn && window.userLoggedIn !== 'false';
    if (!loggedIn) {
        showLoginPopup();
        return;
    }
    showCountryCoinsExplorer(categoryName, title);
}

function handleResearchClick(title, details) {
    const loggedIn = window.userLoggedIn && window.userLoggedIn !== 'false';
    if (!loggedIn) {
        showLoginPopup();
        return;
    }
    showResearchDetail(title, details);
}

// Load coin categories as about cards
function loadCoinCategories() {
    const container = document.getElementById('about-cards');
    if (!container) return;

    container.innerHTML = '';
    const url = new URL('../PHP/coins_api.php?action=categories', window.location.href);
    fetch(url.toString())
        .then((res) => {
            if (!res.ok) throw new Error('Failed to load categories');
            return res.json();
        })
        .then((data) => {
            const items = Array.isArray(data.items) ? data.items : [];
            dynamicCoinCategories.length = 0;
            items.forEach((item) => {
                dynamicCoinCategories.push({
                    key: item.name,
                    title: `${item.name} Coins`,
                    icon: item.icon || 'CN',
                    description: item.description || 'Click to explore by country',
                });
            });

            renderCategoryCards();
        })
        .catch(() => {
            container.innerHTML = '<p class="lead" style="text-align:center;">Unable to load categories. Run setup_coins_data.php once.</p>';
        });
}

function renderCategoryCards() {
    const container = document.getElementById('about-cards');
    if (!container) return;

    container.innerHTML = '';
    dynamicCoinCategories.forEach((category) => {
        const card = document.createElement('article');
        card.className = 'info-card collection-card';
        card.dataset.title = category.title;
        card.dataset.description = category.description;
        card.setAttribute('role', 'button');
        card.setAttribute('tabindex', '0');
        card.innerHTML = `
            <h4 class="collection-icon">${category.icon}</h4>
            <h5>${category.title}</h5>
            <p>Click to explore countries and coins</p>
        `;

    const onClick = () => handleCategoryClick(category.key, category.title);

        card.addEventListener('click', onClick);
        card.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                onClick();
            }
        });
        container.appendChild(card);
    });
}

// Load research highlights
function loadResearchHighlights() {
    const container = document.getElementById('research-cards') || document.getElementById('research-items');
    if (!container) return;

    container.innerHTML = '<p class="lead" style="text-align:center;">Loading research highlights...</p>';

    const fallbackResearchItems = [
        {
            title: 'Western Kshatrapas Coinage',
            description: 'Study of coin evolution and iconography from Indo-Greek kingdoms.',
            details: 'Discovered through systematic numismatic analysis spanning 200 years of Indian history.'
        },
        {
            title: 'Maratha Era Currency Systems',
            description: 'Understanding medieval Indian monetary transitions.',
            details: 'Research reveals how Maratha coins reflected political power and economic strength.'
        },
        {
            title: 'Silk Road Trade Coins',
            description: 'Evidence of international commerce through numismatic studies.',
            details: 'Coins found along ancient trade routes show unprecedented intercontinental connections.'
        },
        {
            title: 'Byzantine Economic Stability',
            description: 'How consistent coinage maintained empire for 1000 years.',
            details: 'The solidus coin\'s stability was key to Byzantine economic success.'
        }
    ];

    const renderResearchCards = (items) => {
        container.innerHTML = '';
        const safeItems = Array.isArray(items) ? items : [];

        if (!safeItems.length) {
            container.innerHTML = '<p class="lead" style="text-align:center;">No research highlights available right now.</p>';
            return;
        }

        safeItems.forEach((item) => {
            const title = escapeHtml(item.title || 'Untitled Research');
            const description = escapeHtml(item.description || 'Summary not available.');
            const details = escapeHtml(item.details || item.description || 'Detailed notes coming soon.');

            const col = document.createElement('div');
            col.className = 'col-md-6 mb-3';
            col.innerHTML = `
                <div class="article-card" style="cursor: pointer; transition: all 0.3s;"
                    data-research-title="${title}"
                    data-research-details="${details}">
                    <h5 style="color: #735835; margin-bottom: 10px;">${title}</h5>
                    <p style="color: #666; margin: 0; font-size: 14px;">${description}</p>
                    <p style="color: #d4af37; font-size: 12px; margin-top: 10px;"><em>Click to read more</em></p>
                </div>`;

            const card = col.querySelector('.article-card');
            card?.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-5px)';
                card.style.boxShadow = '0 8px 16px rgba(0,0,0,0.2)';
            });
            card?.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0)';
                card.style.boxShadow = '0 2px 6px rgba(0,0,0,0.1)';
            });
            card?.addEventListener('click', () => {
                handleResearchClick(item.title || 'Untitled Research', item.details || item.description || 'Detailed notes coming soon.');
            });

            container.appendChild(col);
        });
    };

    fetch('../data/research.json')
        .then((res) => {
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }
            return res.json();
        })
        .then((data) => {
            renderResearchCards(data);
        })
        .catch(() => {
            renderResearchCards(fallbackResearchItems);
        });
}

// Show research detail modal
function showResearchDetail(title, details) {
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background: #a79458; color: white;">
                    <h5 class="modal-title">${title}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>${details}</p>
                    <p style="margin-top: 15px; color: #735835; font-weight: bold;">Latest Research, 2026</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>`;
    document.body.appendChild(modal);
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    modal.addEventListener('hidden.bs.modal', () => modal.remove());
}
