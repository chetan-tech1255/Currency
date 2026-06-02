// home1.js - modern homepage intelligence layer

const home1State = {
    spotlightCoins: [],
    spotlightIndex: 0,
    spotlightInterval: null,
    spotlightImageToken: null,
    isMobileNavOpen: false,
    allCoins: [],
};

let coinCategories = [];

function siteText(key, fallback) {
    return typeof window.siteT === 'function' ? window.siteT(key, fallback) : fallback;
}

function formatTime(date) {
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    const seconds = String(date.getSeconds()).padStart(2, '0');
    return `${hours}:${minutes}:${seconds}`;
}

function formatToday(date) {
    return date.toLocaleDateString('en-IN', {
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
}

function updateClock() {
    const clock = document.getElementById('live-clock');
    if (clock) {
        clock.textContent = formatTime(new Date());
    }
}

function updateDate() {
    const dateLabel = document.getElementById('today-date');
    if (dateLabel) {
        dateLabel.textContent = formatToday(new Date());
    }
}

function toggleMobileNav() {
    home1State.isMobileNavOpen = !home1State.isMobileNavOpen;
    const nav = document.querySelector('.mobile-nav');
    if (!nav) return;
    nav.classList.toggle('open', home1State.isMobileNavOpen);
}

function closeMobileNav() {
    home1State.isMobileNavOpen = false;
    const nav = document.querySelector('.mobile-nav');
    if (!nav) return;
    nav.classList.remove('open');
}

function normalizeCoin(coin) {
    const safe = coin || {};
    return {
        name: String(safe.name || safe.title || 'Unnamed Coin').trim(),
        origin: String(safe.origin || safe.country || 'Unknown Origin').trim(),
        country: String(safe.country || safe.origin || 'Unknown Country').trim(),
        year: String(safe.year || '').trim(),
        value: String(safe.value || '').trim(),
        material: String(safe.material || 'Unknown Material').trim(),
        period: String(safe.period || 'Unknown Era').trim(),
        description: String(safe.description || safe.significance || 'Description unavailable').trim(),
        significance: String(safe.significance || safe.description || 'Significance unavailable').trim(),
        image: String(safe.image || '').trim()
    };
}

function getSpotlightImageCandidates(imageName) {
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

function loadFirstSpotlightImage(candidates) {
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

function resolveSpotlightImageSource(coin) {
    if (typeof window.resolveCoinImageSource === 'function') {
        return window.resolveCoinImageSource(coin);
    }

    return loadFirstSpotlightImage(getSpotlightImageCandidates(coin?.image)).then((src) => ({
        src,
        isPlaceholder: !src,
    }));
}

function fetchJson(categoryName) {
    const url = new URL('../PHP/coins_api.php', window.location.href);
    url.searchParams.set('category', categoryName);
    url.searchParams.set('perPage', '500');
    url.searchParams.set('page', '1');

    return fetch(url.toString())
        .then((res) => {
            if (!res.ok) throw new Error(`Failed ${categoryName}`);
            return res.json();
        })
        .then((payload) => (Array.isArray(payload.items) ? payload.items : []))
        .catch(() => []);
}

function fetchCategories() {
    if (coinCategories.length > 0) {
        return Promise.resolve(coinCategories);
    }

    const url = new URL('../PHP/coins_api.php?action=categories', window.location.href);
    return fetch(url.toString())
        .then((res) => {
            if (!res.ok) throw new Error('Failed categories');
            return res.json();
        })
        .then((payload) => {
            const items = Array.isArray(payload.items) ? payload.items : [];
            coinCategories = items.map((item) => ({
                title: item.name,
                icon: item.icon || 'CN',
            }));
            return coinCategories;
        })
        .catch(() => {
            coinCategories = [];
            return [];
        });
}

function loadAllCoins() {
    return fetchCategories().then((categories) => {
        const jobs = categories.map((category) => fetchJson(category.title));
        return Promise.all(jobs).then((allData) => {
            const merged = allData.flat().map(normalizeCoin).filter((coin) => coin.name);
            home1State.allCoins = merged;
            return merged;
        });
    });
}

function setSpotlightCoin(coin) {
    const title = document.getElementById('spotlight-title');
    const origin = document.getElementById('spotlight-origin');
    const year = document.getElementById('spotlight-year');
    const value = document.getElementById('spotlight-value');
    const description = document.getElementById('spotlight-description');
    const highlight = document.getElementById('spotlight-highlight');
    const image = document.getElementById('spotlight-image');
    const imagePlaceholder = document.getElementById('spotlight-image-fallback');

    if (!title || !coin) return;

    title.textContent = coin.name || 'Unknown coin';
    origin.textContent = `${siteText('coins.originLabel', 'Origin')}: ${coin.origin || 'Unknown'}`;
    year.textContent = `${siteText('coins.yearLabel', 'Year')}: ${coin.year || 'Unknown'}`;
    value.textContent = `${siteText('coins.estimatedValue', 'Estimated Value')}: ${coin.value || 'Collector dependent'}`;
    description.textContent = coin.description || coin.significance || 'No details available.';
    highlight.textContent = coin.material || coin.period || '--';

    if (!image) return;

    const requestToken = `${Date.now()}-${Math.random()}`;
    home1State.spotlightImageToken = requestToken;

    image.hidden = true;
    image.classList.remove('is-ready');
    image.removeAttribute('src');
    imagePlaceholder?.classList.remove('is-hidden');

    resolveSpotlightImageSource(coin).then((resolvedImage) => {
        if (home1State.spotlightImageToken !== requestToken) {
            return;
        }

        if (!resolvedImage?.src) {
            imagePlaceholder?.classList.remove('is-hidden');
            return;
        }

        image.src = resolvedImage.src;
        image.hidden = false;
        image.classList.add('is-ready');
        imagePlaceholder?.classList.add('is-hidden');
    });
}

function setupHeroHoverEffect() {
    const hero = document.querySelector('.hero');
    if (!hero) return;

    const reset = () => {
        hero.style.backgroundPosition = 'center';
        hero.style.transform = 'translateY(0)';
    };

    const onMove = (e) => {
        const rect = hero.getBoundingClientRect();
        const x = (e.clientX - rect.left) / rect.width;
        const y = (e.clientY - rect.top) / rect.height;
        const moveX = (x - 0.5) * 16;
        const moveY = (y - 0.5) * 16;
        hero.style.backgroundPosition = `calc(50% + ${moveX}px) calc(45% + ${moveY}px)`;
        hero.style.transform = 'translateY(-3px)';
    };

    hero.addEventListener('mousemove', onMove);
    hero.addEventListener('mouseleave', reset);
}

function setupQuickLaneSlider() {
    const slider = document.querySelector('.quick-lanes .lane-slider');
    const viewport = document.querySelector('.quick-lanes .lane-viewport');
    const track = document.querySelector('.quick-lanes .lane-track');
    const dotsWrap = document.querySelector('.quick-lanes .lane-dots');

    if (!slider || !viewport || !track) return;

    const cards = Array.from(track.querySelectorAll('.lane-card'));
    if (cards.length <= 1) {
        if (dotsWrap) dotsWrap.innerHTML = '';
        return;
    }

    // Clone one full set so track can scroll continuously without hard stops.
    if (!track.dataset.loopReady) {
        const clones = cards.map((card) => card.cloneNode(true));
        clones.forEach((clone) => {
            clone.setAttribute('aria-hidden', 'true');
            clone.tabIndex = -1;
            track.appendChild(clone);
        });
        track.dataset.loopReady = '1';
    }

    let dots = [];
    let offset = 0;
    let rafId = null;
    let lastTimestamp = 0;
    const pixelsPerSecond = 220;

    const getVisibleCount = () => {
        if (window.innerWidth <= 520) return 1;
        if (window.innerWidth <= 992) return 2;
        return 3;
    };

    const getMaxIndex = () => Math.max(0, cards.length - getVisibleCount());

    const getGap = () => {
        const computed = window.getComputedStyle(track);
        const raw = computed.gap || computed.columnGap || '0px';
        const gap = Number.parseFloat(raw);
        return Number.isFinite(gap) ? gap : 0;
    };

    const getSingleSetWidth = () => {
        if (!cards.length) return 0;
        const gap = getGap();
        const totalCardWidth = cards.reduce((sum, card) => sum + card.getBoundingClientRect().width, 0);
        return totalCardWidth + (cards.length - 1) * gap;
    };

    const getStepWidth = () => {
        if (cards.length > 1) {
            return cards[1].offsetLeft - cards[0].offsetLeft;
        }
        return cards[0].getBoundingClientRect().width;
    };

    const getCurrentIndex = () => {
        const step = getStepWidth();
        if (step <= 0) return 0;
        return Math.round(offset / step) % cards.length;
    };

    const updateActiveCard = () => {
        const allCards = track.querySelectorAll('.lane-card');
        allCards.forEach((card) => card.classList.remove('is-active'));

        const currentIndex = getCurrentIndex();
        const centerShift = Math.floor((getVisibleCount() - 1) / 2);
        const activeIndex = Math.min(cards.length - 1, currentIndex + centerShift);
        allCards[activeIndex]?.classList.add('is-active');
    };

    const updateDots = () => {
        dots.forEach((dot, index) => {
            dot.classList.toggle('active', index === Math.min(getMaxIndex(), getCurrentIndex()));
        });
    };

    const render = () => {
        track.style.transition = 'none';
        track.style.transform = `translateX(-${offset}px)`;
        updateActiveCard();
        updateDots();
    };

    const normalizeOffset = () => {
        const setWidth = getSingleSetWidth();
        if (setWidth <= 0) return;
        offset %= setWidth;
        if (offset < 0) {
            offset += setWidth;
        }
    };

    const buildDots = () => {
        if (!dotsWrap) return;
        dotsWrap.innerHTML = '';
        const pageCount = getMaxIndex() + 1;
        dots = [];

        for (let i = 0; i < pageCount; i += 1) {
            const dot = document.createElement('span');
            dot.className = 'lane-dot';
            dotsWrap.appendChild(dot);
            dots.push(dot);
        }
    };

    const tick = (timestamp) => {
        if (!lastTimestamp) {
            lastTimestamp = timestamp;
        }

        const deltaSeconds = Math.max(0, (timestamp - lastTimestamp) / 1000);
        lastTimestamp = timestamp;

        offset += pixelsPerSecond * deltaSeconds;
        normalizeOffset();
        render();
        rafId = window.requestAnimationFrame(tick);
    };

    const startLoop = () => {
        if (rafId !== null) return;
        lastTimestamp = 0;
        rafId = window.requestAnimationFrame(tick);
    };

    const stopLoop = () => {
        if (rafId === null) return;
        window.cancelAnimationFrame(rafId);
        rafId = null;
    };

    let resizeTimer = null;
    window.addEventListener('resize', () => {
        if (resizeTimer) clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            buildDots();
            normalizeOffset();
            render();
        }, 140);
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopLoop();
        } else {
            startLoop();
        }
    });

    buildDots();
    normalizeOffset();
    render();
    startLoop();
}

function loadSpotlightCoins() {
    return loadAllCoins().then((allCoins) => {
        home1State.spotlightCoins = allCoins;
        if (allCoins.length > 0) {
            home1State.spotlightIndex = 0;
            setSpotlightCoin(allCoins[0]);
        }
    });
}

function showNextSpotlight() {
    if (!home1State.spotlightCoins.length) return;
    home1State.spotlightIndex = (home1State.spotlightIndex + 1) % home1State.spotlightCoins.length;
    setSpotlightCoin(home1State.spotlightCoins[home1State.spotlightIndex]);
}

function showPrevSpotlight() {
    if (!home1State.spotlightCoins.length) return;
    home1State.spotlightIndex = (home1State.spotlightIndex - 1 + home1State.spotlightCoins.length) % home1State.spotlightCoins.length;
    setSpotlightCoin(home1State.spotlightCoins[home1State.spotlightIndex]);
}

function initializeSpotlightInterval() {
    if (home1State.spotlightInterval) {
        clearInterval(home1State.spotlightInterval);
    }
    home1State.spotlightInterval = setInterval(showNextSpotlight, 12000);
}

function initSearch() {
    const searchInput = document.getElementById('collection-search');
    if (!searchInput) return;

    const container = document.getElementById('about-cards');

    const applyFilter = () => {
        const term = searchInput.value.trim().toLowerCase();
        const cards = document.querySelectorAll('.collection-card');
        let visibleCount = 0;

        cards.forEach((card) => {
            const title = card.dataset.title?.toLowerCase() || '';
            const description = card.dataset.description?.toLowerCase() || '';
            const matches = term === '' || title.includes(term) || description.includes(term);

            card.style.display = matches ? '' : 'none';
            card.style.opacity = '1';
            card.style.pointerEvents = matches ? 'auto' : 'none';

            if (matches) visibleCount += 1;
        });

        if (!container) return;

        let noResult = document.getElementById('category-search-empty');
        if (visibleCount === 0 && term !== '') {
            if (!noResult) {
                noResult = document.createElement('p');
                noResult.id = 'category-search-empty';
                noResult.className = 'lead';
                noResult.style.marginTop = '8px';
                noResult.style.marginBottom = '0';
                noResult.style.textAlign = 'center';
                noResult.textContent = 'No category found. Try another keyword.';
                container.after(noResult);
            }
        } else if (noResult) {
            noResult.remove();
        }
    };

    searchInput.addEventListener('input', applyFilter);
    searchInput.addEventListener('keyup', applyFilter);
    searchInput.addEventListener('change', applyFilter);
    searchInput.addEventListener('search', applyFilter);

    if (container) {
        const observer = new MutationObserver(() => applyFilter());
        observer.observe(container, { childList: true, subtree: true });
    }

    applyFilter();
}

function setupExploreButton() {
    const exploreBtn = document.querySelector('.explore-btn');
    if (!exploreBtn) return;

    exploreBtn.addEventListener('click', (e) => {
        e.preventDefault();
        const loggedIn = window.userLoggedIn && window.userLoggedIn !== 'false';
        if (!loggedIn) {
            if (typeof showLoginPopup === 'function') showLoginPopup();
            return;
        }
        if (typeof showPopup === 'function') showPopup('Welcome back!', 'success');
        const aboutSection = document.getElementById('about-cards');
        if (aboutSection && aboutSection.innerHTML === '' && typeof loadCoinCategories === 'function') {
            loadCoinCategories();
        }
        aboutSection?.scrollIntoView({ behavior: 'smooth' });
    });
}

function animateNumber(elementId, target, suffix = '') {
    const el = document.getElementById(elementId);
    if (!el) return;

    const start = 0;
    const duration = 900;
    const t0 = performance.now();

    const tick = (now) => {
        const progress = Math.min((now - t0) / duration, 1);
        const value = Math.floor(start + (target - start) * progress);
        el.textContent = `${value}${suffix}`;
        if (progress < 1) requestAnimationFrame(tick);
    };

    requestAnimationFrame(tick);
}

function computeStats(coins) {
    const countries = new Set();
    const materials = new Set();
    const eras = new Set();

    coins.forEach((coin) => {
        if (coin.country) countries.add(coin.country.toLowerCase());
        if (coin.material) materials.add(coin.material.toLowerCase());
        if (coin.period) eras.add(coin.period.toLowerCase());
    });

    const readinessScore = Math.min(100, Math.round((materials.size * 2 + eras.size * 3 + countries.size) / 2));

    return {
        total: coins.length,
        categories: coinCategories.length,
        countries: countries.size,
        materials: materials.size,
        eras: eras.size,
        readinessScore
    };
}

function renderStats(coins) {
    const stats = computeStats(coins);
    animateNumber('stat-total-coins', stats.total);
    animateNumber('stat-categories', stats.categories);
    animateNumber('stat-countries', stats.countries);
    animateNumber('stat-materials', stats.materials);
    animateNumber('stat-eras', stats.eras);
    animateNumber('stat-feature-score', stats.readinessScore, '%');

    const diversityFill = document.getElementById('diversity-fill');
    const researchFill = document.getElementById('research-fill');
    const metadataFill = document.getElementById('metadata-fill');

    if (diversityFill) diversityFill.style.width = `${Math.min(100, stats.countries)}%`;
    if (researchFill) researchFill.style.width = `${Math.min(100, stats.eras * 2)}%`;
    if (metadataFill) metadataFill.style.width = `${Math.min(100, stats.materials * 7)}%`;
}

function scoreCoinForTrending(coin) {
    let score = 0;
    const text = `${coin.description} ${coin.significance} ${coin.material}`.toLowerCase();

    if (/gold|silver/.test(text)) score += 25;
    if (/rare|ancient|dynasty|empire|historic/.test(text)) score += 30;
    if (coin.year && /^\d+$/.test(coin.year)) {
        const year = Number(coin.year);
        if (year < 1700) score += 20;
    }
    if (coin.value) score += 15;
    if (coin.period && coin.period !== 'Unknown Era') score += 10;

    return score;
}

function buildMiniCoinCard(coin, badge) {
    return `
        <article class="mini-coin-card">
            <h4>${coin.name}</h4>
            <p>${coin.description}</p>
            <div class="mini-meta">
                <span>${coin.country}</span>
                <span>${coin.material}</span>
                <span>${coin.period}</span>
                <span>${badge}</span>
            </div>
        </article>
    `;
}

function renderTrending(coins) {
    const target = document.getElementById('trending-coins');
    if (!target) return;

    const top = [...coins]
        .sort((a, b) => scoreCoinForTrending(b) - scoreCoinForTrending(a))
        .slice(0, 6);

    if (!top.length) {
        target.innerHTML = '<p>No trending coin data available.</p>';
        return;
    }

    target.innerHTML = top.map((coin) => buildMiniCoinCard(coin, 'Trending')).join('');
}

function renderRecent(coins) {
    const target = document.getElementById('recent-coins');
    if (!target) return;

    const picked = [...coins].slice(-6).reverse();
    if (!picked.length) {
        target.innerHTML = '<p>No recent records available.</p>';
        return;
    }

    target.innerHTML = picked.map((coin) => buildMiniCoinCard(coin, 'Latest')).join('');
}

function tokenizeQuery(query) {
    return query
        .toLowerCase()
        .replace(/[^a-z0-9\s]/g, ' ')
        .split(/\s+/)
        .filter((token) => token.length > 2);
}

function scoreCoinByQuery(coin, tokens) {
    const name = String(coin.name || '').toLowerCase();
    const country = String(coin.country || '').toLowerCase();
    const material = String(coin.material || '').toLowerCase();
    const period = String(coin.period || '').toLowerCase();
    const description = String(coin.description || '').toLowerCase();
    const significance = String(coin.significance || '').toLowerCase();

    let score = scoreCoinForTrending(coin);

    tokens.forEach((token) => {
        if (name.includes(token)) score += 60;
        if (country.includes(token)) score += 32;
        if (material.includes(token)) score += 28;
        if (period.includes(token)) score += 24;
        if (description.includes(token)) score += 18;
        if (significance.includes(token)) score += 14;
    });

    if (tokens.length && tokens.every((token) => `${name} ${country} ${material} ${period} ${description} ${significance}`.includes(token))) {
        score += 30;
    }

    return score;
}

function rankByQuery(coins, query) {
    const tokens = tokenizeQuery(query);

    return [...coins]
        .map((coin) => ({
            coin,
            score: scoreCoinByQuery(coin, tokens)
        }))
        .sort((a, b) => b.score - a.score)
        .map((item) => item.coin);
}

function setupAiAssistant() {
    const queryInput = document.getElementById('ai-query');
    const runBtn = document.getElementById('ai-run');
    const answerBox = document.getElementById('ai-answer');
    const recBox = document.getElementById('ai-recommendations');
    const relatedModal = document.getElementById('ai-related-modal');
    const relatedModalClose = document.getElementById('ai-related-modal-close');
    const relatedBox = document.getElementById('ai-related-modal-body');

    if (!queryInput || !runBtn || !answerBox || !recBox) return;

    const openRelatedModal = () => {
        if (!relatedModal) return;
        relatedModal.classList.add('open');
        relatedModal.setAttribute('aria-hidden', 'false');
    };

    const closeRelatedModal = () => {
        if (!relatedModal) return;
        relatedModal.classList.remove('open');
        relatedModal.setAttribute('aria-hidden', 'true');
    };

    relatedModalClose?.addEventListener('click', closeRelatedModal);
    relatedModal?.addEventListener('click', (event) => {
        if (event.target === relatedModal) {
            closeRelatedModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && relatedModal?.classList.contains('open')) {
            closeRelatedModal();
        }
    });

    const renderRelatedInfo = (data) => {
        if (!relatedBox) return;

        const selected = data?.selected || null;
        const related = Array.isArray(data?.related) ? data.related : [];

        if (!selected) {
            relatedBox.textContent = 'No related information available.';
            return;
        }

        const valueText = selected.value ? ` | Value: ${escapeHtml(selected.value)}` : '';
        const description = escapeHtml(selected.description || 'Description not available.');
        const significance = escapeHtml(selected.significance || 'Significance not available.');
        const safeName = escapeHtml(selected.name || 'Unknown Coin');
        const safeCountry = escapeHtml(selected.country || 'Unknown Country');
        const safeMaterial = escapeHtml(selected.material || 'Unknown Material');
        const safePeriod = escapeHtml(selected.period || 'Unknown Period');
        const safeYear = escapeHtml(selected.year || 'Not specified');

        let relatedHtml = '<p>No close related coins found in the database.</p>';
        if (related.length) {
            relatedHtml = `<div class="related-list">${related
                .map((coin) => `<span class="related-item">${escapeHtml(coin.name || 'Unknown Coin')} (${escapeHtml(coin.country || coin.period || 'Unknown')})</span>`)
                .join('')}</div>`;
        }

        relatedBox.innerHTML = `
            <h4>${safeName}</h4>
            <div class="meta">${safeCountry} | ${safeMaterial} | ${safePeriod}${valueText}</div>
            <p><strong>Year:</strong> ${safeYear}</p>
            <p><strong>Description:</strong> ${description}</p>
            <p><strong>Significance:</strong> ${significance}</p>
            <p><strong>Related Coins:</strong></p>
            ${relatedHtml}
        `;
    };

    const loadRelatedInfo = async (coinMeta) => {
        if (!relatedBox) return;

        openRelatedModal();
        relatedBox.textContent = siteText('home.loadingRelatedInfo', 'Loading related information from database...');

        try {
            const url = new URL('../PHP/coin_related_info_api.php', window.location.href);
            if (coinMeta.id) {
                url.searchParams.set('id', String(coinMeta.id));
            } else {
                url.searchParams.set('name', String(coinMeta.name || ''));
                if (coinMeta.country) {
                    url.searchParams.set('country', String(coinMeta.country));
                }
            }

            const res = await fetch(url.toString());
            const data = await res.json();

            if (!res.ok || !data.ok) {
                relatedBox.textContent = data.message || 'Could not load related information.';
                return;
            }

            renderRelatedInfo(data);
        } catch (error) {
            relatedBox.textContent = 'Could not load related information. Please try again.';
        }
    };

    const renderRecommendationChips = (items, target = recBox) => {
        const recommendations = Array.isArray(items) ? items : [];
        target.innerHTML = '';

        if (!recommendations.length) return;

        recommendations.forEach((coin) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ai-rec-chip';
            btn.textContent = `${coin.name} (${coin.country || 'Unknown'})`;
            btn.addEventListener('click', () => loadRelatedInfo(coin));
            target.appendChild(btn);
        });

    };

    window.homeRenderAiRecommendationChips = renderRecommendationChips;
    window.homeLoadAiRelatedInfo = loadRelatedInfo;

    runBtn.addEventListener('click', async () => {
        const query = queryInput.value.trim();
        if (!query) {
            answerBox.textContent = siteText('home.enterQuery', 'Please enter a query for AI assistant.');
            return;
        }

        answerBox.textContent = 'Generating answer...';
        recBox.innerHTML = '';

        try {
            const res = await fetch('../PHP/ai_assistant_api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ query })
            });

            const data = await res.json();

            if (res.ok && data.ok) {
                const sourceLabel = data.sourceMode ? `Source: ${data.sourceMode}` : '';
                answerBox.textContent = sourceLabel ? `${data.answer} (${sourceLabel})` : data.answer;

                const recommendations = Array.isArray(data.recommendations) ? data.recommendations : [];
                renderRecommendationChips(recommendations);

                return;
            }
        } catch (error) {
            // Fall back to local ranking when API is unavailable.
        }

        const ranked = rankByQuery(home1State.allCoins, query).slice(0, 4);

        if (!ranked.length) {
            answerBox.textContent = siteText('coins.noCoinsFound', 'No matching records found. Try a broader query.');
            recBox.innerHTML = '';
            return;
        }

        const queryTokens = tokenizeQuery(query);
        const queryLabel = queryTokens.length ? queryTokens.join(', ') : query;
        const uniqueCountries = new Set(ranked.map((coin) => coin.country)).size;
        const avgTrend = Math.round(ranked.reduce((sum, coin) => sum + scoreCoinForTrending(coin), 0) / ranked.length);

        answerBox.textContent = `${siteText('home.aiSummary', 'AI Summary for')} "${query}": ${ranked.length} matches for (${queryLabel}) across ${uniqueCountries} regions. ${siteText('home.avgHistoricalScore', 'Avg historical score')} ${avgTrend}/100. ${ranked[0].name}.`;
        renderRecommendationChips(ranked);
    });

    queryInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            runBtn.click();
        }
    });
}

function setupAiIdentifier() {
    const imageInput = document.getElementById('ai-identify-image');
    const hintInput = document.getElementById('ai-identify-hint');
    const runBtn = document.getElementById('ai-identify-run');
    const answerBox = document.getElementById('ai-identify-answer');
    const recBox = document.getElementById('ai-identify-recommendations');

    if (!imageInput || !hintInput || !runBtn || !answerBox || !recBox) return;

    runBtn.addEventListener('click', async () => {
        const file = imageInput.files && imageInput.files.length ? imageInput.files[0] : null;
        const imageName = file ? String(file.name || '') : '';
        const imageHint = hintInput.value.trim();

        if (!imageName && !imageHint) {
            answerBox.textContent = siteText('home.identifyNeedInput', 'Please upload an image or add identification hints.');
            return;
        }

        answerBox.textContent = siteText('home.identifyLoading', 'Identifying coin...');
        recBox.innerHTML = '';

        try {
            const response = await fetch('../PHP/ai_assistant_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    mode: 'identify',
                    query: imageHint,
                    imageName,
                    imageHint,
                }),
            });

            const data = await response.json();
            if (!response.ok || !data.ok) {
                throw new Error(data.message || 'Identification failed');
            }

            answerBox.textContent = data.answer || siteText('home.identifyNoResult', 'No confident identification found.');
            if (typeof window.homeRenderAiRecommendationChips === 'function') {
                window.homeRenderAiRecommendationChips(data.recommendations || [], recBox);
            }
        } catch (_error) {
            answerBox.textContent = siteText('home.identifyError', 'Could not identify coin right now. Try adding better hint words.');
        }
    });
}

 

function setupCompareLab() {
    const selectA = document.getElementById('compare-a');
    const selectB = document.getElementById('compare-b');
    const runBtn = document.getElementById('compare-run');
    const result = document.getElementById('compare-result');

    if (!selectA || !selectB || !runBtn || !result) return;

    const options = home1State.allCoins.slice(0, 200).map((coin, index) => ({
        label: `${coin.name} | ${coin.country}`,
        value: String(index)
    }));

    selectA.innerHTML = options.map((opt) => `<option value="${opt.value}">${opt.label}</option>`).join('');
    selectB.innerHTML = options.map((opt) => `<option value="${opt.value}">${opt.label}</option>`).join('');

    if (options.length > 1) selectB.value = '1';

    runBtn.addEventListener('click', () => {
        const coinA = home1State.allCoins[Number(selectA.value)];
        const coinB = home1State.allCoins[Number(selectB.value)];

        if (!coinA || !coinB) {
            result.textContent = siteText('home.selectTwoValidCoins', 'Select two valid coins to compare.');
            return;
        }

        const scoreA = scoreCoinForTrending(coinA);
        const scoreB = scoreCoinForTrending(coinB);

        const winner = scoreA === scoreB ? 'Both coins are equally matched.' : `${scoreA > scoreB ? coinA.name : coinB.name} has a stronger historical-trend score.`;

        result.innerHTML = [
            `<strong>${coinA.name}</strong> (${coinA.country}) vs <strong>${coinB.name}</strong> (${coinB.country})`,
            `Material: ${coinA.material} vs ${coinB.material}`,
            `Period: ${coinA.period} vs ${coinB.period}`,
            `Trend score: ${scoreA} vs ${scoreB}`,
            winner
        ].join('<br>');
    });
}

function initializeEnhancements() {
    renderStats(home1State.allCoins);
    renderTrending(home1State.allCoins);
    renderRecent(home1State.allCoins);
    setupQuickLaneSlider();
    setupAiAssistant();
    setupAiIdentifier();
    setupCompareLab();
}

// Ensure side-effects are only run once
document.addEventListener('DOMContentLoaded', () => {
    updateClock();
    updateDate();
    setInterval(updateClock, 1000);

    document.getElementById('menuToggle')?.addEventListener('click', toggleMobileNav);

    document.querySelectorAll('.mobile-nav a').forEach((link) => {
        link.addEventListener('click', closeMobileNav);
    });

    initSearch();
    setupExploreButton();
    setupHeroHoverEffect();

    loadSpotlightCoins()
        .then(() => {
            initializeSpotlightInterval();
            initializeEnhancements();
        })
        .catch(() => {
            initializeEnhancements();
        });

    document.getElementById('spotlight-next')?.addEventListener('click', () => {
        showNextSpotlight();
        initializeSpotlightInterval();
    });

    document.getElementById('spotlight-prev')?.addEventListener('click', () => {
        showPrevSpotlight();
        initializeSpotlightInterval();
    });

    if (typeof loadCoinCategories === 'function') loadCoinCategories();
    if (typeof loadResearchHighlights === 'function') loadResearchHighlights();
});
