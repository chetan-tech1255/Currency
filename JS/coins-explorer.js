const explorerState = {
    categories: [],
    currentCategory: '',
    coins: [],
    activeQuickFilter: { type: 'all', value: '' },
    page: 1,
    perPage: 12,
    meta: null,
    advancedFilters: {},
    previewCoin: null,
};

function siteText(key, fallback) {
    return typeof window.siteT === 'function' ? window.siteT(key, fallback) : fallback;
}

function toSafeValue(value) {
    return String(value ?? '').trim();
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function normalizeImagePath(imageValue) {
    const raw = String(imageValue || '').trim();
    if (!raw) {
        return '';
    }

    if (/^https?:\/\//i.test(raw) || raw.startsWith('data:')) {
        return raw;
    }

    return `../images/${raw.replace(/^\/+/, '')}`;
}

function getImageCandidates(imageValue) {
    const imageUrl = normalizeImagePath(imageValue);
    if (!imageUrl) {
        return [];
    }

    if (/^(https?:|data:)/i.test(imageUrl)) {
        return [imageUrl];
    }

    const file = String(imageValue || '').trim().replace(/^\.\//, '');
    return [
        `../images/${file}`,
        `images/${file}`,
        `/myProject/images/${file}`,
        `/images/${file}`,
        `../images/uploads/${file}`,
        `images/uploads/${file}`
    ];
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

function applyRealImageToElement(img, imageValue, coinMeta = {}) {
    if (!img) return;

    const candidates = [
        ...getImageCandidates(imageValue),
        ...getRelatedImageCandidates(coinMeta)
    ];
    img.hidden = true;
    img.removeAttribute('src');
    const placeholder = img.parentElement?.querySelector('.coin-image-placeholder, .coin-preview-placeholder');
    if (placeholder) {
        placeholder.style.display = 'flex';
    }

    loadFirstAvailableImage(candidates).then((availableSrc) => {
        if (!availableSrc) {
            return;
        }

        img.src = availableSrc;
        img.hidden = false;
        img.classList.add('is-real-photo');
        if (placeholder) {
            placeholder.style.display = 'none';
        }
    });
}

function buildCoinPreviewMarkup(coin) {
    const hasImage = Boolean(normalizeImagePath(coin.image));
    const sourceMarkup = coin.imageSource
        ? `<p><strong>Image Source:</strong> <a href="${escapeHtml(coin.imageSource)}" target="_blank" rel="noopener noreferrer">Open reference</a></p>`
        : '';
    const licenseMarkup = coin.imageLicense ? `<p><strong>Image License:</strong> ${escapeHtml(coin.imageLicense)}</p>` : '';
    const attributionMarkup = coin.imageAttribution ? `<p><strong>Attribution:</strong> ${escapeHtml(coin.imageAttribution)}</p>` : '';

    return `
        <div class="coin-preview-layout">
            <div class="coin-preview-image-wrap">
                <img class="coin-preview-image" alt="${escapeHtml(coin.name || 'Coin image')}" data-preview-image hidden>
                <div class="coin-preview-placeholder" style="min-height:260px;display:flex;align-items:center;justify-content:center;border-radius:12px;background:rgba(255,255,255,0.05);border:1px dashed rgba(255,255,255,0.18);color:rgba(255,255,255,0.82);font-weight:700;letter-spacing:0.06em;">
                    ${hasImage ? 'Loading image...' : 'No image available'}
                </div>
                <div class="coin-preview-actions">
                    <button type="button" class="btn-secondary" id="download-coin-image">${siteText('coins.downloadImage', 'Download Image')}</button>
                    <button type="button" class="btn-primary" id="download-coin-pdf">${siteText('coins.downloadPdf', 'Download PDF')}</button>
                </div>
            </div>
            <div class="coin-preview-details">
                <div class="coin-preview-badges">
                    <span>${escapeHtml(coin.denomination || 'General')}</span>
                    <span>${escapeHtml(coin.grade || 'Good')}</span>
                    <span>${escapeHtml(coin.rarity || 'Common')}</span>
                    <span>${escapeHtml(coin.mint || coin.origin || coin.country || 'Unknown')}</span>
                </div>
                <p><strong>Period:</strong> ${escapeHtml(coin.period || 'Unknown Period')}</p>
                <p><strong>Origin:</strong> ${escapeHtml(coin.origin || coin.country || 'Unknown')}</p>
                <p><strong>Material:</strong> ${escapeHtml(coin.material || 'Unknown')}</p>
                <p><strong>Year:</strong> ${escapeHtml(coin.year || 'Unknown')}</p>
                <p><strong>Description:</strong> ${escapeHtml(coin.description || 'Description unavailable')}</p>
                <p><strong>Significance:</strong> ${escapeHtml(coin.significance || 'No significance added')}</p>
                ${sourceMarkup}
                ${licenseMarkup}
                ${attributionMarkup}
                <section class="coin-community-wrap">
                    <h4>${siteText('coins.communityTitle', 'Ratings & Discussion')}</h4>
                    <div id="coin-community-panel" class="coin-community-panel">${siteText('coins.loadingCommunity', 'Loading ratings and comments...')}</div>
                </section>
            </div>
        </div>
    `;
}

function showCoinPreviewModal(coin) {
    const modalEl = document.getElementById('coinDetailModal');
    const titleEl = document.getElementById('coin-detail-title');
    const bodyEl = document.getElementById('coin-detail-body');

    if (!modalEl || !titleEl || !bodyEl) {
        return;
    }

    titleEl.textContent = coin.name || 'Coin Detail';
    bodyEl.innerHTML = buildCoinPreviewMarkup(coin);

    const previewImage = bodyEl.querySelector('[data-preview-image]');
    if (previewImage) {
        applyRealImageToElement(previewImage, coin.image, coin);
    }

    explorerState.previewCoin = coin;
    bindPreviewActions(coin);
    loadCoinCommunity(coin);

    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}

function coinsApiUrl(params = {}) {
    const url = new URL('../PHP/coins_api.php', window.location.href);
    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            url.searchParams.set(key, value);
        }
    });
    return url.toString();
}

function setResultsMeta(text) {
    const meta = document.getElementById('results-meta');
    if (meta) {
        meta.textContent = text;
    }
}

function getAdvancedFilterElement(id) {
    return document.getElementById(id);
}

function buildOptionList(items, placeholder) {
    const values = Array.isArray(items) ? items.filter(Boolean) : [];
    return [`<option value="">${escapeHtml(placeholder)}</option>`]
        .concat(values.map((item) => `<option value="${escapeHtml(item)}">${escapeHtml(item)}</option>`))
        .join('');
}

function renderAdvancedFilterPanel(filterData = {}) {
    const toolbar = document.querySelector('.explorer-toolbar');
    if (!toolbar) return;

    let panel = document.getElementById('advanced-filter-panel');
    if (!panel) {
        panel = document.createElement('section');
        panel.id = 'advanced-filter-panel';
        panel.className = 'advanced-filter-panel is-collapsed';
        panel.innerHTML = `
            <div class="advanced-filter-head">
                <div>
                    <h3>${siteText('coins.advancedTitle', 'Advanced Search')}</h3>
                    <p>${siteText('coins.advancedLead', 'Filter by year, country and metal.')}</p>
                </div>
                <button type="button" id="advanced-filter-toggle" class="reset-btn">${siteText('coins.showAdvanced', 'Show Filters')}</button>
            </div>
            <div class="advanced-filter-grid">
                <label>${siteText('coins.year', 'Year')}<input id="advanced-year" type="search" placeholder="${siteText('coins.yearPlaceholder', 'e.g. 1817, 510 BC')}"></label>
                <label>${siteText('coins.country', 'Country')}<select id="advanced-country"></select></label>
                <label>${siteText('coins.metal', 'Metal')}<select id="advanced-metal"></select></label>
            </div>
            <div class="advanced-filter-actions">
                <button type="button" id="advanced-filter-apply" class="btn-primary">${siteText('coins.applyFilters', 'Apply Filters')}</button>
                <button type="button" id="advanced-filter-reset" class="reset-btn">${siteText('coins.resetFilters', 'Reset Advanced')}</button>
            </div>
        `;
        toolbar.insertAdjacentElement('afterend', panel);

        const toggleBtn = panel.querySelector('#advanced-filter-toggle');
        toggleBtn?.addEventListener('click', () => {
            panel.classList.toggle('is-collapsed');
            toggleBtn.textContent = panel.classList.contains('is-collapsed')
                ? siteText('coins.showAdvanced', 'Show Filters')
                : siteText('coins.hideAdvanced', 'Hide Filters');
        });

        panel.querySelector('#advanced-filter-apply')?.addEventListener('click', () => {
            explorerState.page = 1;
            loadCoinsForCategory(explorerState.currentCategory);
        });

        panel.querySelector('#advanced-filter-reset')?.addEventListener('click', () => {
            ['advanced-year', 'advanced-country', 'advanced-metal'].forEach((id) => {
                const input = getAdvancedFilterElement(id);
                if (input) {
                    input.value = '';
                }
            });
            explorerState.advancedFilters = {};
            explorerState.page = 1;
            loadCoinsForCategory(explorerState.currentCategory);
        });
    }

    const countrySelect = getAdvancedFilterElement('advanced-country');
    const metalSelect = getAdvancedFilterElement('advanced-metal');

    if (countrySelect) countrySelect.innerHTML = buildOptionList(filterData.countries, siteText('coins.allCountries', 'All Countries'));
    if (metalSelect) metalSelect.innerHTML = buildOptionList(filterData.metals, siteText('coins.allMetals', 'All Metals'));

    const advancedDefaults = explorerState.advancedFilters || {};
    if (getAdvancedFilterElement('advanced-year')) getAdvancedFilterElement('advanced-year').value = advancedDefaults.year || '';
    if (countrySelect) countrySelect.value = advancedDefaults.country || '';
    if (metalSelect) metalSelect.value = advancedDefaults.metal || '';
}

function readAdvancedFilters() {
    return {
        year: toSafeValue(getAdvancedFilterElement('advanced-year')?.value),
        country: toSafeValue(getAdvancedFilterElement('advanced-country')?.value),
        metal: toSafeValue(getAdvancedFilterElement('advanced-metal')?.value),
    };
}

function bindAdvancedFilterEvents() {
    ['advanced-year', 'advanced-country', 'advanced-metal'].forEach((id) => {
        const field = getAdvancedFilterElement(id);
        if (!field) return;

        field.addEventListener('change', () => {
            explorerState.advancedFilters = readAdvancedFilters();
            explorerState.page = 1;
            loadCoinsForCategory(explorerState.currentCategory);
        });

        field.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                explorerState.advancedFilters = readAdvancedFilters();
                explorerState.page = 1;
                loadCoinsForCategory(explorerState.currentCategory);
            }
        });
    });
}

function getSortedComments(comments) {
    return Array.isArray(comments)
        ? [...comments].sort((a, b) => Number(a.parentId || 0) - Number(b.parentId || 0) || new Date(a.createdAt).getTime() - new Date(b.createdAt).getTime())
        : [];
}

function buildStars(value) {
    const rating = Number(value || 0);
    return Array.from({ length: 5 }, (_, index) => (index < rating ? '★' : '☆')).join('');
}

function bindPreviewActions(coin) {
    document.getElementById('download-coin-image')?.addEventListener('click', async () => {
        await downloadCoinImage(coin);
    });

    document.getElementById('download-coin-pdf')?.addEventListener('click', () => {
        const url = new URL('../PHP/coin_export_pdf.php', window.location.href);
        url.searchParams.set('id', String(coin.id));
        window.open(url.toString(), '_blank', 'noopener,noreferrer');
    });
}

async function resolveFirstImageUrl(coin) {
    const candidates = [...getImageCandidates(coin.image), ...getRelatedImageCandidates(coin)];
    for (const candidate of candidates) {
        try {
            const response = await fetch(candidate, { method: 'HEAD' });
            if (response.ok) {
                return candidate;
            }
        } catch (_error) {
            // keep trying other candidates
        }
    }
    return '';
}

async function downloadCoinImage(coin) {
    const imageUrl = await resolveFirstImageUrl(coin);
    if (!imageUrl) {
        showPopup(siteText('coins.noImageDownload', 'No downloadable image available.'), 'error');
        return;
    }

    try {
        const response = await fetch(imageUrl, { cache: 'no-store' });
        const blob = await response.blob();
        const objectUrl = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = objectUrl;
        link.download = `${(coin.name || 'coin').replace(/[^a-z0-9]+/gi, '-').toLowerCase() || 'coin'}.jpg`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(objectUrl), 1200);
        showPopup(siteText('coins.imageDownloadStarted', 'Image download started.'), 'success');
    } catch (_error) {
        const fallback = document.createElement('a');
        fallback.href = imageUrl;
        fallback.target = '_blank';
        fallback.rel = 'noopener noreferrer';
        fallback.click();
    }
}

function renderCommunityPanel(data) {
    const panel = document.getElementById('coin-community-panel');
    if (!panel) return;

    if (!data || !data.ok) {
        panel.innerHTML = `<p class="community-empty">${siteText('coins.communityUnavailable', 'Community discussion is unavailable right now.')}</p>`;
        return;
    }

    const summary = data.summary || {};
    const comments = getSortedComments(Array.isArray(data.comments) ? data.comments : []);
    const requiresLogin = Boolean(data.requiresLogin);
    const identityName = data.identity?.name || '';

    const grouped = comments.reduce((acc, comment) => {
        const parentId = Number(comment.parentId || 0);
        if (!acc[parentId]) acc[parentId] = [];
        acc[parentId].push(comment);
        return acc;
    }, {});

    const renderThread = (parentId = 0, depth = 0) => (grouped[parentId] || []).map((comment) => {
        const replies = renderThread(comment.id, depth + 1);
        return `
            <article class="community-comment" style="margin-left:${depth * 18}px">
                <div class="community-comment-head">
                    <strong>${escapeHtml(comment.userName || 'Guest')}</strong>
                    <span>${comment.rating ? buildStars(comment.rating) : siteText('coins.noRating', 'No rating')}</span>
                </div>
                <p>${escapeHtml(comment.comment || '')}</p>
                <div class="community-comment-foot">
                    <small>${escapeHtml(comment.createdAt || '')}</small>
                    <button type="button" class="community-reply-btn" data-reply-id="${comment.id}">${siteText('coins.reply', 'Reply')}</button>
                </div>
                ${replies}
            </article>`;
    }).join('');

    panel.innerHTML = `
        <div class="community-summary">
            <div><strong>${siteText('coins.averageRating', 'Average Rating')}:</strong> ${summary.averageRating || 0}</div>
            <div><strong>${siteText('coins.ratings', 'Ratings')}:</strong> ${summary.ratingCount || 0}</div>
            <div><strong>${siteText('coins.comments', 'Comments')}:</strong> ${summary.commentCount || 0}</div>
        </div>
        ${requiresLogin ? `<p class="community-login-note">${siteText('coins.loginToComment', 'Login to add a rating or comment.')}</p>` : ''}
        <form id="coin-community-form" class="community-form">
            <input type="hidden" id="community-parent-id" value="">
            <div class="community-form-grid">
                <label>${siteText('coins.rating', 'Rating')}<select id="community-rating"><option value="">${siteText('coins.selectRating', 'Select rating')}</option><option value="5">5 ★</option><option value="4">4 ★</option><option value="3">3 ★</option><option value="2">2 ★</option><option value="1">1 ★</option></select></label>
                <label>${siteText('coins.name', 'Name')}<input type="text" value="${escapeHtml(identityName)}" disabled></label>
            </div>
            <label>${siteText('coins.comment', 'Comment')}<textarea id="community-comment" rows="3" placeholder="${siteText('coins.commentPlaceholder', 'Share your observation or identification tip.')}"></textarea></label>
            <div class="community-form-actions">
                <button type="submit" class="btn-primary">${siteText('coins.postComment', 'Post Comment')}</button>
                <button type="button" id="community-clear-reply" class="reset-btn">${siteText('coins.clearReply', 'Clear Reply')}</button>
            </div>
        </form>
        <div class="community-thread">
            ${comments.length ? renderThread(0, 0) : `<p class="community-empty">${siteText('coins.noDiscussionYet', 'No discussion yet. Be the first to rate this coin.')}</p>`}
        </div>
    `;

    const form = document.getElementById('coin-community-form');
    const replyInput = document.getElementById('community-parent-id');
    const commentInput = document.getElementById('community-comment');

    document.getElementById('community-clear-reply')?.addEventListener('click', () => {
        if (replyInput) replyInput.value = '';
        panel.querySelectorAll('.community-reply-btn').forEach((btn) => btn.classList.remove('active'));
    });

    panel.querySelectorAll('.community-reply-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (replyInput) replyInput.value = String(btn.getAttribute('data-reply-id') || '');
            panel.querySelectorAll('.community-reply-btn').forEach((item) => item.classList.remove('active'));
            btn.classList.add('active');
            commentInput?.focus();
        });
    });

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (requiresLogin) {
            showLoginPopup();
            return;
        }

        const rating = document.getElementById('community-rating')?.value || '';
        const comment = commentInput?.value.trim() || '';
        const parentId = replyInput?.value || '';

        if (!rating && !comment) {
            showPopup(siteText('coins.addRatingOrComment', 'Add a rating or comment first.'), 'error');
            return;
        }

        try {
            const response = await fetch('../PHP/coin_community_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ coinId: explorerState.previewCoin?.id, rating, comment, parentId }),
            });
            const result = await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(result.message || 'Unable to save discussion');
            }
            showPopup(siteText('coins.discussionSaved', 'Discussion saved.'), 'success');
            loadCoinCommunity(explorerState.previewCoin);
        } catch (_error) {
            showPopup(siteText('coins.discussionFailed', 'Unable to save discussion right now.'), 'error');
        }
    });
}

async function loadCoinCommunity(coin) {
    const panel = document.getElementById('coin-community-panel');
    if (!panel || !coin || !coin.id) return;

    panel.innerHTML = `<p class="community-empty">${siteText('coins.loadingCommunity', 'Loading ratings and comments...')}</p>`;

    try {
        const url = new URL('../PHP/coin_community_api.php', window.location.href);
        url.searchParams.set('coin_id', String(coin.id));
        const response = await fetch(url.toString());
        const data = await response.json();
        renderCommunityPanel(data);
    } catch (_error) {
        panel.innerHTML = `<p class="community-empty">${siteText('coins.communityUnavailable', 'Community discussion is unavailable right now.')}</p>`;
    }
}

function initializeCategoryButtons() {
    const buttonContainer = document.getElementById('category-buttons');
    if (!buttonContainer) {
        return;
    }

    buttonContainer.innerHTML = '';

    explorerState.categories.forEach((category) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = `category-btn${category.name === explorerState.currentCategory ? ' active' : ''}`;
        btn.dataset.categoryName = String(category.name || '');
        btn.textContent = `${category.name} ${siteText('coins.categorySuffix', 'Coins')}`;
        btn.addEventListener('click', () => selectCategory(category.name));
        buttonContainer.appendChild(btn);
    });
}

function markActiveCategory(categoryName) {
    const buttons = document.querySelectorAll('.category-btn');
    buttons.forEach((btn) => {
        const isCurrent = String(btn.dataset.categoryName || '').toLowerCase() === String(categoryName || '').toLowerCase();
        btn.classList.toggle('active', isCurrent);
    });
}

function renderQuickFilterChips(filterData) {
    const chipContainer = document.getElementById('quick-filter-chips');
    if (!chipContainer) {
        return;
    }

    const origins = Array.isArray(filterData.mints) ? filterData.mints : (Array.isArray(filterData.origins) ? filterData.origins : []);
    const materials = Array.isArray(filterData.materials) ? filterData.materials : [];

    const chips = [{ type: 'all', value: '', label: siteText('coins.all', 'All') }]
        .concat(origins.map((origin) => ({ type: 'origin', value: origin, label: origin })))
        .concat(materials.map((material) => ({ type: 'material', value: material, label: material })));

    if (!chips.some((chip) => chip.type === explorerState.activeQuickFilter.type && chip.value === explorerState.activeQuickFilter.value)) {
        explorerState.activeQuickFilter = { type: 'all', value: '' };
    }

    chipContainer.innerHTML = '';
    chips.forEach((chip) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'filter-chip';
        if (chip.type === explorerState.activeQuickFilter.type && chip.value === explorerState.activeQuickFilter.value) {
            button.classList.add('active');
        }
        button.textContent = chip.label;
        button.addEventListener('click', () => {
            explorerState.activeQuickFilter = { type: chip.type, value: chip.value };
            explorerState.page = 1;
            loadCoinsForCategory(explorerState.currentCategory);
        });
        chipContainer.appendChild(button);
    });
}

function displayCoins(coins) {
    const display = document.getElementById('coins-display');
    if (!display) {
        return;
    }

    if (!coins.length) {
        display.innerHTML = `<div style="grid-column: 1/-1; text-align: center; padding: 40px; color: rgba(255,255,255,0.6); font-size: 16px;">${siteText('coins.noCoinsFound', 'No coins found for current filters.')}</div>`;
        return;
    }

    const cards = coins.map((coin) => `
        <article class="coin-item">
            <button type="button" class="coin-image-area coin-image-trigger" data-coin-id="${coin.id}">
                <img
                    class="coin-image"
                    alt="${escapeHtml(coin.name || 'Coin image')}"
                    loading="lazy"
                    decoding="async"
                    data-coin-name="${escapeHtml(coin.name || '')}"
                    hidden
                />
                ${coin.imageVerified && coin.image ? '<span class="coin-image-badge verified">Real Image</span>' : ''}
                <div class="coin-image-placeholder" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:radial-gradient(circle at 50% 40%, rgba(255,255,255,0.12), rgba(0,0,0,0.12));color:rgba(255,243,209,0.95);font-size:11px;font-weight:800;letter-spacing:0.14em;">Loading image...</div>
            </button>
            <div class="coin-content">
                <h5>${escapeHtml(coin.name || 'Unnamed Coin')}</h5>
                <div class="coin-meta-badges">
                    <span class="coin-period">${escapeHtml(coin.period || 'Unknown Period')}</span>
                    <span class="coin-period">${escapeHtml(coin.denomination || 'General')}</span>
                    <span class="coin-period">${escapeHtml(coin.rarity || 'Common')}</span>
                </div>
                <div class="coin-origin"><strong>Origin:</strong> ${escapeHtml(coin.origin || coin.country || 'Unknown')}</div>
                <div class="coin-material"><strong>Material:</strong> ${escapeHtml(coin.material || 'Unknown')}</div>
                <p class="coin-description">${escapeHtml(coin.description || 'Description unavailable')}</p>
                <div class="coin-material" style="margin-top: auto; border-top: 1px solid rgba(212, 175, 55, 0.1); padding-top: 10px;">
                    ${escapeHtml(coin.significance || 'No significance added')}<br>${escapeHtml(coin.grade || 'Good')} • ${escapeHtml(coin.mint || coin.origin || 'Unknown Mint')}
                </div>
                ${coin.imageVerified && coin.imageSource ? `<div class="coin-image-source">Image source: <a href="${escapeHtml(coin.imageSource)}" target="_blank" rel="noopener noreferrer">Reference</a></div>` : ''}
            </div>
        </article>
    `).join('');

    display.innerHTML = cards;

    display.querySelectorAll('.coin-image[data-coin-name]').forEach((img) => {
        const card = img.closest('.coin-image-area');
        const coinId = Number(card?.dataset.coinId || 0);
        const coin = explorerState.coins.find((item) => Number(item.id) === coinId);
        if (coin) {
            applyRealImageToElement(img, coin.image, coin);
        }
    });

    display.querySelectorAll('.coin-image-trigger').forEach((button) => {
        button.addEventListener('click', () => {
            const coinId = Number(button.dataset.coinId || 0);
            const coin = explorerState.coins.find((item) => Number(item.id) === coinId);
            if (coin) {
                showCoinPreviewModal(coin);
            }
        });
    });
}

function renderPagination() {
    const wrap = document.getElementById('pagination-wrap');
    if (!wrap || !explorerState.meta) {
        return;
    }

    const m = explorerState.meta;
    if (m.totalPages <= 1) {
        wrap.innerHTML = '';
        return;
    }

    wrap.innerHTML = `
        <button type="button" class="reset-btn" id="page-prev" ${m.hasPrev ? '' : 'disabled'}>${siteText('coins.previous', 'Previous')}</button>
        <span style="padding: 0 10px; color: rgba(255,255,255,0.9);">${siteText('coins.pageOf', 'Page')} ${m.page} ${siteText('coins.of', 'of')} ${m.totalPages}</span>
        <button type="button" class="reset-btn" id="page-next" ${m.hasNext ? '' : 'disabled'}>${siteText('coins.next', 'Next')}</button>
    `;

    wrap.querySelector('#page-prev')?.addEventListener('click', () => {
        if (explorerState.page > 1) {
            explorerState.page -= 1;
            loadCoinsForCategory(explorerState.currentCategory);
        }
    });

    wrap.querySelector('#page-next')?.addEventListener('click', () => {
        if (explorerState.meta && explorerState.page < explorerState.meta.totalPages) {
            explorerState.page += 1;
            loadCoinsForCategory(explorerState.currentCategory);
        }
    });
}

function buildQueryParams(categoryName) {
    const searchInput = document.getElementById('coin-search');
    const sortFilter = document.getElementById('sort-filter');
    const advancedFilters = readAdvancedFilters();

    explorerState.advancedFilters = advancedFilters;

    return {
        category: categoryName,
        q: (searchInput?.value || '').trim(),
        sort: sortFilter?.value || 'name-asc',
        quickType: explorerState.activeQuickFilter.type,
        quickValue: explorerState.activeQuickFilter.value,
        year: advancedFilters.year,
        country: advancedFilters.country,
        metal: advancedFilters.metal,
        page: explorerState.page,
        perPage: explorerState.perPage,
    };
}

async function loadCoinsForCategory(categoryName) {
    if (!categoryName) {
        return;
    }

    setResultsMeta(`${siteText('coins.loading', 'Loading')} ${categoryName} ${siteText('coins.categorySuffix', 'Coins')}...`);

    try {
        const response = await fetch(coinsApiUrl(buildQueryParams(categoryName)));
        const data = await response.json();

        if (!response.ok || !data.ok) {
            throw new Error(data.message || 'Unable to load coins');
        }

        explorerState.currentCategory = data.category;
        explorerState.coins = Array.isArray(data.items) ? data.items : [];
        explorerState.meta = data.meta || null;

        renderQuickFilterChips(data.filters || {});
        renderAdvancedFilterPanel(data.filters || {});
        displayCoins(explorerState.coins);
        renderPagination();

        if (explorerState.meta) {
            setResultsMeta(`Category: ${explorerState.currentCategory} | Showing ${explorerState.coins.length} of ${explorerState.meta.total} coins`);
        }
    } catch (_error) {
        explorerState.coins = [];
        explorerState.meta = null;
        displayCoins([]);
        setResultsMeta(siteText('coins.coinLoadError', 'Unable to load coin data right now.'));
    }
}

function selectCategory(categoryName) {
    explorerState.currentCategory = categoryName;
    explorerState.activeQuickFilter = { type: 'all', value: '' };
    explorerState.page = 1;
    markActiveCategory(categoryName);
    loadCoinsForCategory(categoryName);
}

function bindFilterEvents() {
    const searchInput = document.getElementById('coin-search');
    const sortFilter = document.getElementById('sort-filter');
    const perPageFilter = document.getElementById('per-page-filter');
    const resetBtn = document.getElementById('reset-filters');
    const favoritesOnlyBtn = document.getElementById('favorites-only');

    searchInput?.addEventListener('input', () => {
        explorerState.page = 1;
        loadCoinsForCategory(explorerState.currentCategory);
    });

    sortFilter?.addEventListener('change', () => {
        explorerState.page = 1;
        loadCoinsForCategory(explorerState.currentCategory);
    });

    perPageFilter?.addEventListener('change', () => {
        explorerState.perPage = Number(perPageFilter.value || 12);
        explorerState.page = 1;
        loadCoinsForCategory(explorerState.currentCategory);
    });

    resetBtn?.addEventListener('click', () => {
        if (searchInput) {
            searchInput.value = '';
        }
        if (sortFilter) {
            sortFilter.value = 'name-asc';
        }
        if (perPageFilter) {
            perPageFilter.value = '12';
            explorerState.perPage = 12;
        }
        explorerState.page = 1;
        explorerState.activeQuickFilter = { type: 'all', value: '' };
        explorerState.advancedFilters = {};
        ['advanced-year', 'advanced-country', 'advanced-metal'].forEach((id) => {
            const input = getAdvancedFilterElement(id);
            if (input) {
                input.value = '';
            }
        });
        loadCoinsForCategory(explorerState.currentCategory);
    });

    favoritesOnlyBtn?.addEventListener('click', () => {
        alert(siteText('coins.favoritesOnly', 'Favorites-only filter can be added next with user-wise favorite storage in database.'));
    });
}

function getInitialCategoryFromUrl() {
    const params = new URLSearchParams(window.location.search);
    return (params.get('category') || '').trim();
}

async function loadCategories() {
    const response = await fetch(coinsApiUrl({ action: 'categories' }));
    const data = await response.json();

    if (!response.ok || !data.ok || !Array.isArray(data.items) || data.items.length === 0) {
        throw new Error('Unable to load categories');
    }

    explorerState.categories = data.items;

    const requestedCategory = getInitialCategoryFromUrl();
    const matchedCategory = requestedCategory
        ? data.items.find((category) => String(category.name || '').toLowerCase() === requestedCategory.toLowerCase())
        : null;

    if (matchedCategory) {
        explorerState.currentCategory = matchedCategory.name;
    } else if (!explorerState.currentCategory) {
        explorerState.currentCategory = data.items[0].name;
    }

    initializeCategoryButtons();
}

document.addEventListener('DOMContentLoaded', async () => {
    bindFilterEvents();
    bindAdvancedFilterEvents();
    try {
        await loadCategories();
        await loadCoinsForCategory(explorerState.currentCategory);
    } catch (_error) {
        setResultsMeta(siteText('coins.categoryLoadError', 'Unable to load category data right now.'));
    }
});
