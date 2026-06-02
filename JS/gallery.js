// gallery.js - render real coin records and local images from dataset

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function loadFavorites() {
    const saved = localStorage.getItem('coinFavorites');
    if (!saved) {
        return [];
    }

    try {
        return JSON.parse(saved)
            .map((value) => Number(value))
            .filter((value) => Number.isInteger(value) && value > 0);
    } catch (_error) {
        return [];
    }
}

function saveFavorites(favorites) {
    const normalized = Array.from(new Set(
        favorites
            .map((value) => Number(value))
            .filter((value) => Number.isInteger(value) && value > 0)
    ));
    localStorage.setItem('coinFavorites', JSON.stringify(normalized));
}

function isFavorite(coinId) {
    return loadFavorites().includes(coinId);
}

function toggleFavorite(coinId, heartIcon) {
    const favorites = loadFavorites();
    const normalizedCoinId = Number(coinId);

    if (favorites.includes(normalizedCoinId)) {
        favorites.splice(favorites.indexOf(normalizedCoinId), 1);
        heartIcon.classList.remove('favorited');
        heartIcon.innerHTML = '♡';
    } else {
        favorites.push(normalizedCoinId);
        heartIcon.classList.add('favorited');
        heartIcon.innerHTML = '♥';
    }
    saveFavorites(favorites);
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

function attachImageFallback(container) {
    container.querySelectorAll('.gallery-img').forEach((img) => {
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
}

function showCoinInfo(item) {
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.id = 'coinModal';
    modal.innerHTML = `
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content" style="background: linear-gradient(135deg, #1a1a1a, #2d2d2d); border: 1px solid rgba(212, 175, 55, 0.2); border-radius: 12px;">
                <!-- Professional Header with Close Button -->
                <div class="modal-header" style="background: linear-gradient(135deg, #0f0f0f, #1a1a1a); border-bottom: 2px solid rgba(212, 175, 55, 0.3); padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
                    <h5 class="modal-title" style="color: #d4af37; font-weight: 700; font-size: 1.5rem; margin: 0;">${escapeHtml(item.name || 'Coin')}</h5>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <button type="button" id="download-btn" title="Download Image" style="background-color: #d4af37 !important; border: 2px solid #ffed4e !important; width: 40px !important; height: 40px !important; border-radius: 6px !important; cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 0; font-size: 18px; color: #1a1a1a; position: relative; transition: all 0.3s ease;" onmouseover="this.style.background='#ffed4e !important'; this.style.transform='scale(1.15)';" onmouseout="this.style.background='#d4af37 !important'; this.style.transform='scale(1)';">
                            ⬇️
                        </button>
                        <button type="button" style="background-color: #d4af37 !important; border: 2px solid #ffed4e !important; width: 40px !important; height: 40px !important; border-radius: 6px !important; cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 0; font-size: 0; position: relative; transition: all 0.3s ease;" data-bs-dismiss="modal" aria-label="Close" onmouseover="this.style.background='#ffed4e !important'; this.style.transform='scale(1.15) rotate(90deg)';" onmouseout="this.style.background='#d4af37 !important'; this.style.transform='scale(1)';">
                            <span style="position: absolute; font-size: 22px; font-weight: bold; color: #1a1a1a; line-height: 1;">✕</span>
                        </button>
                    </div>
                </div>

                <div class="modal-body" style="padding: 25px; color: #f5f5f5;">
                    <!-- Main Content Grid -->
                    <div class="coin-preview-layout" style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 25px; margin-bottom: 30px;">
                        <!-- Image Section -->
                        <div class="coin-preview-image-wrap" style="background: linear-gradient(135deg, #f6f1df, #ece1bf); border: 2px solid rgba(212, 175, 55, 0.3); border-radius: 12px; padding: 16px; display: flex; align-items: center; justify-content: center;">
                            <img class="coin-preview-image" src="${escapeHtml(normalizeImagePath(item.image))}" alt="${escapeHtml(item.name || 'Coin')}" style="width: 100%; max-height: 400px; object-fit: contain; border-radius: 8px;">
                        </div>

                        <!-- Details Section -->
                        <div class="coin-preview-details" style="display: flex; flex-direction: column; gap: 14px;">
                            <div style="background: rgba(212, 175, 55, 0.1); padding: 14px; border-left: 3px solid #d4af37; border-radius: 6px;">
                                <p style="margin: 0; color: rgba(245, 245, 245, 0.9);"><strong style="color: #d4af37;">Country:</strong> ${escapeHtml(item.country || item.origin || 'Unknown')}</p>
                            </div>
                            <div style="background: rgba(212, 175, 55, 0.1); padding: 14px; border-left: 3px solid #d4af37; border-radius: 6px;">
                                <p style="margin: 0; color: rgba(245, 245, 245, 0.9);"><strong style="color: #d4af37;">Period:</strong> ${escapeHtml(item.period || 'Unknown')}</p>
                            </div>
                            <div style="background: rgba(212, 175, 55, 0.1); padding: 14px; border-left: 3px solid #d4af37; border-radius: 6px;">
                                <p style="margin: 0; color: rgba(245, 245, 245, 0.9);"><strong style="color: #d4af37;">Year:</strong> ${escapeHtml(item.year || 'Unknown')}</p>
                            </div>
                            <div style="background: rgba(212, 175, 55, 0.1); padding: 14px; border-left: 3px solid #d4af37; border-radius: 6px;">
                                <p style="margin: 0; color: rgba(245, 245, 245, 0.9);"><strong style="color: #d4af37;">Material:</strong> ${escapeHtml(item.material || 'Unknown')}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Description Section -->
                    <div style="background: rgba(212, 175, 55, 0.08); padding: 18px; border-radius: 8px; margin-bottom: 25px; border: 1px solid rgba(212, 175, 55, 0.2);">
                        <h6 style="color: #d4af37; font-weight: 700; margin-bottom: 10px; font-size: 1rem;">📖 Description</h6>
                        <p style="margin: 0; color: rgba(245, 245, 245, 0.9); line-height: 1.6;">${escapeHtml(item.description || 'No description available')}</p>
                    </div>

                    <!-- Rating Section -->
                    <div style="background: rgba(212, 175, 55, 0.08); padding: 18px; border-radius: 8px; margin-bottom: 25px; border: 1px solid rgba(212, 175, 55, 0.2);">
                        <h6 style="color: #d4af37; font-weight: 700; margin-bottom: 12px; font-size: 1rem;">⭐ Rate This Coin</h6>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <div id="rating-stars" style="display: flex; gap: 6px; font-size: 28px;">
                                <span class="star" data-rating="1" style="cursor: pointer; transition: all 0.2s; opacity: 0.5; color: #f5f5f5;">★</span>
                                <span class="star" data-rating="2" style="cursor: pointer; transition: all 0.2s; opacity: 0.5; color: #f5f5f5;">★</span>
                                <span class="star" data-rating="3" style="cursor: pointer; transition: all 0.2s; opacity: 0.5; color: #f5f5f5;">★</span>
                                <span class="star" data-rating="4" style="cursor: pointer; transition: all 0.2s; opacity: 0.5; color: #f5f5f5;">★</span>
                                <span class="star" data-rating="5" style="cursor: pointer; transition: all 0.2s; opacity: 0.5; color: #f5f5f5;">★</span>
                            </div>
                            <span id="rating-display" style="color: #d4af37; font-weight: bold; margin-left: 12px; font-size: 16px;">No rating</span>
                        </div>
                    </div>

                    <!-- Comments Section -->
                    <div style="background: rgba(212, 175, 55, 0.08); padding: 18px; border-radius: 8px; border: 1px solid rgba(212, 175, 55, 0.2);">
                        <h6 style="color: #d4af37; font-weight: 700; margin-bottom: 14px; font-size: 1rem;">💬 All Comments (Shared with Everyone)</h6>
                        
                        <!-- Add Comment -->
                        <div style="margin-bottom: 18px;">
                            <textarea id="comment-input" placeholder="Share your thoughts about this coin with all users..." style="width: 100%; padding: 12px; border: 1px solid rgba(212, 175, 55, 0.3); background: rgba(20, 20, 24, 0.8); color: #f5f5f5; border-radius: 6px; font-size: 13px; font-family: inherit; resize: vertical; min-height: 80px; outline: none;" onmouseover="this.style.borderColor='rgba(212, 175, 55, 0.6)'" onmouseout="this.style.borderColor='rgba(212, 175, 55, 0.3)'"></textarea>
                            <button id="submit-comment" style="margin-top: 10px; padding: 10px 18px; background: linear-gradient(135deg, #d4af37, #ffed4e); color: #1a1a1a; border: none; border-radius: 6px; font-weight: 700; cursor: pointer; transition: all 0.3s; font-size: 13px;">Post Comment</button>
                        </div>

                        <!-- Comments Display -->
                        <div id="comments-list" style="max-height: 350px; overflow-y: auto; border-top: 1px solid rgba(212, 175, 55, 0.2); padding-top: 14px;">
                            <p style="text-align: center; color: rgba(245, 245, 245, 0.6); font-size: 13px;">Loading comments...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.appendChild(modal);
    
    // Download button functionality
    const downloadBtn = modal.querySelector('#download-btn');
    downloadBtn.addEventListener('click', function() {
        const link = document.createElement('a');
        link.href = normalizeImagePath(item.image);
        link.download = (item.name || 'coin') + '.jpg';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });
    
    // Get coin ID from the database or use name as identifier
    const coinIdentifier = item.id || item.name;
    const coinName = escapeHtml(item.name || 'Unknown');
    
    // Set up rating functionality
    const stars = modal.querySelectorAll('.star');
    let currentRating = 0;
    
    stars.forEach(star => {
        star.addEventListener('click', function() {
            currentRating = parseInt(this.dataset.rating);
            updateStars(currentRating);
            modal.querySelector('#rating-display').textContent = currentRating + ' ⭐ rating';
            localStorage.setItem('coin-rating-' + coinIdentifier, currentRating);
        });
        
        star.addEventListener('mouseover', function() {
            const rating = parseInt(this.dataset.rating);
            updateStars(rating);
        });
    });
    
    modal.addEventListener('mouseleave', () => {
        updateStars(currentRating);
    });
    
    function updateStars(rating) {
        stars.forEach(star => {
            const starRating = parseInt(star.dataset.rating);
            if (starRating <= rating) {
                star.style.opacity = '1';
                star.style.color = '#d4af37';
            } else {
                star.style.opacity = '0.5';
                star.style.color = '#f5f5f5';
            }
        });
    }
    
    // Load saved rating
    const savedRating = localStorage.getItem('coin-rating-' + coinIdentifier);
    if (savedRating) {
        currentRating = parseInt(savedRating);
        updateStars(currentRating);
        modal.querySelector('#rating-display').textContent = currentRating + ' ⭐ rating';
    }
    
    // Set up comment functionality - Fetch from API
    const commentInput = modal.querySelector('#comment-input');
    const submitBtn = modal.querySelector('#submit-comment');
    const commentsList = modal.querySelector('#comments-list');
    
    // Load comments from database
    function loadComments() {
        fetch(`coin_comments_api.php?action=get&coin_name=${encodeURIComponent(coinName)}`)
            .then(response => response.json())
            .then(data => {
                console.log('Comments loaded:', data);
                if (data.success) {
                    renderComments(data.comments);
                } else {
                    console.error('Error loading comments:', data.message);
                    commentsList.innerHTML = '<p style="text-align: center; color: rgba(245, 245, 245, 0.6); font-size: 13px;">No comments yet. Be the first to share!</p>';
                }
            })
            .catch(error => {
                console.error('Error loading comments:', error);
                commentsList.innerHTML = '<p style="text-align: center; color: rgba(245, 245, 245, 0.6); font-size: 13px;">No comments yet. Be the first to share!</p>';
            });
    }
    
    submitBtn.addEventListener('click', () => {
        const comment = commentInput.value.trim();
        const rating = currentRating;
        if (comment) {
            submitComment(comment, rating, null);
        }
    });
    
    commentInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
            submitBtn.click();
        }
    });
    
    function submitComment(text, rating, parentId = null) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Posting...';
        
        fetch('coin_comments_api.php?action=post&coin_name=' + encodeURIComponent(coinName), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                comment: text,
                rating: rating,
                parent_id: parentId
            })
        })
        .then(response => response.json())
        .then(data => {
            console.log('API Response:', data);
            if (data.success) {
                commentInput.value = '';
                loadComments(); // Reload comments
            } else {
                alert('Error: ' + (data.message || 'Failed to post comment'));
                console.error('API Error:', data);
            }
        })
        .catch(error => {
            console.error('Error posting comment:', error);
            alert('Error posting comment: ' + error.message);
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Post Comment';
        });
    }
    
    function renderComments(comments) {
        if (!comments || comments.length === 0) {
            commentsList.innerHTML = '<p style="text-align: center; color: rgba(245, 245, 245, 0.6); font-size: 13px;">No comments yet. Be the first to share!</p>';
            return;
        }

        const renderNode = (node, depth = 0) => {
            const indent = depth * 14;
            const stars = node.rating > 0 ? `${'★'.repeat(node.rating)}${'☆'.repeat(5 - node.rating)}` : '';
            let html = `
                <div id="comment-${node.id}" style="background: rgba(212, 175, 55, 0.05); padding: 12px; margin-bottom: 10px; margin-left: ${indent}px; border-left: 2px solid #d4af37; border-radius: 4px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <p style="margin: 0; font-size: 12px; color: #d4af37; font-weight: 700;">${escapeHtml(node.user_name)}</p>
                        ${stars ? `<span style="font-size: 12px; color: #ffed4e;">${stars}</span>` : ''}
                    </div>
                    <p style="margin: 0 0 6px 0; color: rgba(245, 245, 245, 0.9); font-size: 13px; line-height: 1.5;">${escapeHtml(node.comment_text)}</p>
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <p style="margin: 0; font-size: 11px; color: rgba(245, 245, 245, 0.5);">${node.created_at}</p>
                        <div>
                            <button class="reply-btn" data-parent-id="${node.id}" style="background:none;border:none;color:#d4af37;cursor:pointer;font-size:13px;margin-left:8px;">Reply</button>
                        </div>
                    </div>
                </div>
            `;

            if (Array.isArray(node.children) && node.children.length) {
                node.children.forEach(child => {
                    html += renderNode(child, depth + 1);
                });
            }

            return html;
        };

        commentsList.innerHTML = comments.map(c => renderNode(c)).join('');

        // Attach reply handlers
        commentsList.querySelectorAll('.reply-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const parentId = btn.dataset.parentId;
                const parentDiv = document.getElementById('comment-' + parentId);
                if (!parentDiv) return;

                // If reply form already exists, toggle
                if (parentDiv.querySelector('.reply-form')) {
                    parentDiv.querySelector('.reply-form').remove();
                    return;
                }

                const form = document.createElement('div');
                form.className = 'reply-form';
                form.style.marginTop = '8px';
                form.innerHTML = `
                    <textarea class="reply-input" placeholder="Write a reply..." style="width:100%;padding:8px;border-radius:6px;background:rgba(20,20,24,0.8);color:#f5f5f5;border:1px solid rgba(212,175,55,0.2);min-height:60px;"></textarea>
                    <div style="display:flex;gap:8px;margin-top:6px;">
                        <button class="reply-submit" style="padding:6px 10px;background:linear-gradient(135deg,#d4af37,#ffed4e);border:none;border-radius:6px;cursor:pointer;color:#111;font-weight:700;">Reply</button>
                        <button class="reply-cancel" style="padding:6px 10px;background:transparent;border:1px solid rgba(212,175,55,0.2);border-radius:6px;color:#d4af37;cursor:pointer;">Cancel</button>
                    </div>
                `;

                parentDiv.appendChild(form);

                const submit = form.querySelector('.reply-submit');
                const cancel = form.querySelector('.reply-cancel');
                const input = form.querySelector('.reply-input');

                cancel.addEventListener('click', () => form.remove());

                submit.addEventListener('click', () => {
                    const text = input.value.trim();
                    if (!text) return alert('Reply cannot be empty');
                    submitComment(text, 0, parentId);
                    form.remove();
                });
            });
        });
    }
    
    // Load comments when modal opens
    loadComments();
    
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();

    const modalImg = modal.querySelector('img');
    if (modalImg) {
        modalImg.addEventListener('error', () => {
            loadFirstAvailableImage(getRelatedImageCandidates(item)).then((relatedSrc) => {
                if (relatedSrc) {
                    modalImg.src = relatedSrc;
                }
            });
        }, { once: true });
    }

    modal.addEventListener('hidden.bs.modal', () => modal.remove());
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

document.addEventListener('DOMContentLoaded', async () => {
    const container = document.getElementById('gallery-items');
    if (!container) {
        return;
    }

    try {
        const response = await fetch('../data/world_coins_verified.json');
        const items = await response.json();

        if (!response.ok || !Array.isArray(items) || items.length === 0) {
            throw new Error('Dataset unavailable');
        }

        const mapped = dedupeGalleryItems(items).slice(0, 120).map((item, index) => ({
            ...item,
            id: buildId(item, index),
        }));

        const html = `
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:24px;width:100%;">
                ${mapped.map((item) => `
                    <article class="gallery-card" data-coin-id="${item.id}" style="cursor:pointer;">
                        <div class="gallery-img-wrapper">
                            <img
                                src="${escapeHtml(normalizeImagePath(item.image))}"
                                class="gallery-img"
                                alt="${escapeHtml(item.name || 'Coin')}"
                                data-coin-name="${escapeHtml(item.name || '')}"
                                data-coin-country="${escapeHtml(item.country || item.origin || '')}"
                                data-coin-material="${escapeHtml(item.material || '')}"
                                data-coin-period="${escapeHtml(item.period || '')}"
                                data-coin-year="${escapeHtml(item.year || '')}"
                            >
                            <div class="gallery-overlay">
                                <h5>${escapeHtml(item.name || 'Coin')}</h5>
                                <p>${escapeHtml(item.country || item.origin || 'Unknown')} | ${escapeHtml(item.year || 'Unknown')}</p>
                            </div>
                        </div>
                        <div class="gallery-content">
                            <div>
                                <div class="gallery-title">${escapeHtml(item.name || 'Coin')}</div>
                                <div class="gallery-meta">
                                    <span class="gallery-badge">${escapeHtml(item.material || 'Unknown')}</span>
                                    <span class="gallery-badge">${escapeHtml(item.year || 'Unknown')}</span>
                                </div>
                                <p class="gallery-description">${escapeHtml(item.description || 'No description available')}</p>
                            </div>
                        </div>
                        <button class="heart-icon ${isFavorite(item.id) ? 'favorited' : ''}" data-coin-id="${item.id}">
                            ${isFavorite(item.id) ? '♥' : '♡'}
                        </button>
                    </article>
                `).join('')}
            </div>
        `;

        container.innerHTML = html;
        attachImageFallback(container);

        container.querySelectorAll('.heart-icon').forEach((icon) => {
            icon.addEventListener('click', (e) => {
                e.stopPropagation();
                const coinId = parseInt(icon.dataset.coinId, 10);
                toggleFavorite(coinId, icon);
            });
        });

        container.querySelectorAll('.gallery-card').forEach((card) => {
            card.addEventListener('click', () => {
                const coinId = parseInt(card.dataset.coinId, 10);
                const item = mapped.find((coin) => coin.id === coinId);
                if (item) {
                    showCoinInfo(item);
                }
            });
        });
    } catch (_error) {
        container.innerHTML = '<div style="padding:30px;text-align:center;color:#ddd;">Gallery images are not available right now. Run image downloader and refresh.</div>';
    }
});
