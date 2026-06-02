const adminState = {
    categories: [],
    coins: [],
    imageObjectUrl: ''
};

function normalizeImageUrl(value) {
    const raw = String(value || '').trim();
    if (!raw) {
        return '../images/coin.jpg';
    }

    if (/^https?:\/\//i.test(raw) || raw.startsWith('data:')) {
        return raw;
    }

    return `../images/${raw.replace(/^\/+/, '')}`;
}

function revokeCoinImageObjectUrl() {
    if (adminState.imageObjectUrl) {
        URL.revokeObjectURL(adminState.imageObjectUrl);
        adminState.imageObjectUrl = '';
    }
}

function updateCoinImagePreview(imageValue, labelText = '') {
    const preview = document.getElementById('coin-image-preview');
    const label = document.getElementById('coin-image-preview-text');
    if (!preview || !label) {
        return;
    }

    const imageUrl = normalizeImageUrl(imageValue);
    preview.src = imageUrl;
    preview.alt = imageValue ? `Preview for ${imageValue}` : 'Coin image preview';
    label.textContent = labelText || (imageValue ? imageValue : 'Set an image path to preview it here.');
}

function previewUploadedCoinImage(file) {
    const preview = document.getElementById('coin-image-preview');
    const label = document.getElementById('coin-image-preview-text');
    if (!preview || !label) {
        return;
    }

    revokeCoinImageObjectUrl();
    adminState.imageObjectUrl = URL.createObjectURL(file);
    preview.src = adminState.imageObjectUrl;
    preview.alt = `Preview for ${file.name}`;
    label.textContent = `Selected file: ${file.name}`;
}

function adminApiUrl(action, params = {}) {
    const url = new URL('../PHP/admin_coins_api.php', window.location.href);
    url.searchParams.set('action', action);
    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            url.searchParams.set(key, value);
        }
    });
    return url.toString();
}

async function apiGet(action, params = {}) {
    const res = await fetch(adminApiUrl(action, params));
    return res.json();
}

async function apiPost(action, payload) {
    if (payload instanceof FormData) {
        payload.set('action', action);

        const res = await fetch('../PHP/admin_coins_api.php', {
            method: 'POST',
            body: payload
        });

        return res.json();
    }

    const body = new URLSearchParams();
    body.set('action', action);
    Object.entries(payload).forEach(([key, value]) => {
        body.set(key, value ?? '');
    });

    const res = await fetch('../PHP/admin_coins_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    });
    return res.json();
}

function setMessage(id, text, isError = false) {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = text;
    el.style.color = isError ? '#9d2020' : '#0f5f2f';
}

function clearCategoryForm() {
    document.getElementById('category-id').value = '';
    document.getElementById('category-name').value = '';
    document.getElementById('category-slug').value = '';
    document.getElementById('category-icon').value = 'CN';
    document.getElementById('category-sort').value = '0';
    document.getElementById('category-description').value = '';
    document.getElementById('category-active').checked = true;
}

function clearCoinForm() {
    revokeCoinImageObjectUrl();
    document.getElementById('coin-id').value = '';
    document.getElementById('coin-name').value = '';
    document.getElementById('coin-period').value = '';
    document.getElementById('coin-country').value = '';
    document.getElementById('coin-origin').value = '';
    document.getElementById('coin-material').value = '';
    document.getElementById('coin-year').value = '';
    document.getElementById('coin-value').value = '';
    document.getElementById('coin-description').value = '';
    document.getElementById('coin-significance').value = '';
    document.getElementById('coin-image').value = '';
    document.getElementById('coin-image-file').value = '';
    document.getElementById('coin-image-remove').checked = false;
    document.getElementById('coin-image-source').value = '';
    document.getElementById('coin-image-license').value = '';
    document.getElementById('coin-image-attribution').value = '';
    document.getElementById('coin-data-quality').value = 'community';
    document.getElementById('coin-source-name').value = '';
    document.getElementById('coin-source-url').value = '';
    document.getElementById('coin-source-ref-id').value = '';
    // image_verified and is_active controls removed from UI
    updateCoinImagePreview('');
}

function fillCategoryOptions() {
    const coinCategory = document.getElementById('coin-category');
    const filter = document.getElementById('coin-category-filter');
    if (!coinCategory || !filter) return;

    const active = adminState.categories.filter((c) => c.isActive);

    coinCategory.innerHTML = active.map((c) => `<option value="${c.id}">${c.name}</option>`).join('');
    filter.innerHTML = ['<option value="">All categories</option>']
        .concat(adminState.categories.map((c) => `<option value="${c.id}">${c.name}</option>`))
        .join('');
}

function renderCategoryTable() {
    const body = document.getElementById('category-table');
    if (!body) return;

    body.innerHTML = adminState.categories.map((cat) => `
        <tr>
            <td>${cat.id}</td>
            <td>${cat.name}</td>
            <td>${cat.slug}</td>
            <td>${cat.coinCount}</td>
            <td><span class="status ${cat.isActive ? 'on' : 'off'}">${cat.isActive ? 'Active' : 'Inactive'}</span></td>
            <td>
                <div class="action-row">
                    <button data-edit-category="${cat.id}">Edit</button>
                    <button data-delete-category="${cat.id}">Delete</button>
                </div>
            </td>
        </tr>
    `).join('');
}

function renderCoinTable() {
    const body = document.getElementById('coin-table');
    if (!body) return;

    body.innerHTML = adminState.coins.map((coin) => `
        <tr>
            <td>${coin.id}</td>
            <td>${coin.name}</td>
            <td>${coin.categoryName}</td>
            <td>${coin.country || '-'}</td>
            <td>${coin.year || '-'}</td>
            <td>
                <div class="coin-image-cell">
                    <img class="coin-thumb" src="${normalizeImageUrl(coin.image)}" alt="${coin.name} preview">
                    <span class="coin-image-path">${coin.image || 'No image'}</span>
                </div>
            </td>
            <td>
                <div class="action-row">
                    <button data-edit-coin="${coin.id}">Edit</button>
                    <button data-delete-coin="${coin.id}">Delete</button>
                </div>
            </td>
        </tr>
    `).join('');
}

async function loadStats() {
    const data = await apiGet('stats');
    if (!data.ok) return;
    document.getElementById('stat-categories').textContent = data.stats.totalCategories;
    document.getElementById('stat-coins').textContent = data.stats.totalCoins;
}

async function loadCategories() {
    const data = await apiGet('list_categories');
    if (!data.ok) {
        setMessage('category-message', data.message || 'Failed to load categories', true);
        return;
    }

    adminState.categories = data.items;
    fillCategoryOptions();
    renderCategoryTable();
}

async function loadCoins() {
    const q = document.getElementById('coin-search').value.trim();
    const categoryId = document.getElementById('coin-category-filter').value;

    const data = await apiGet('list_coins', { q, category_id: categoryId, limit: 500 });
    if (!data.ok) {
        setMessage('coin-message', data.message || 'Failed to load coins', true);
        return;
    }

    adminState.coins = data.items;
    renderCoinTable();
}

function setCategoryForEdit(id) {
    const category = adminState.categories.find((c) => c.id === id);
    if (!category) return;

    document.getElementById('category-id').value = category.id;
    document.getElementById('category-name').value = category.name;
    document.getElementById('category-slug').value = category.slug;
    document.getElementById('category-icon').value = category.icon;
    document.getElementById('category-sort').value = category.sortOrder;
    document.getElementById('category-description').value = category.description;
    document.getElementById('category-active').checked = category.isActive;
}

function setCoinForEdit(id) {
    const coin = adminState.coins.find((c) => c.id === id);
    if (!coin) return;

    document.getElementById('coin-id').value = coin.id;
    document.getElementById('coin-category').value = coin.categoryId;
    document.getElementById('coin-name').value = coin.name;
    document.getElementById('coin-period').value = coin.period;
    document.getElementById('coin-country').value = coin.country;
    document.getElementById('coin-origin').value = coin.origin;
    document.getElementById('coin-material').value = coin.material;
    document.getElementById('coin-year').value = coin.year;
    document.getElementById('coin-value').value = coin.value;
    document.getElementById('coin-description').value = coin.description;
    document.getElementById('coin-significance').value = coin.significance;
    document.getElementById('coin-image').value = coin.image;
    document.getElementById('coin-image-file').value = '';
    document.getElementById('coin-image-remove').checked = false;
    document.getElementById('coin-image-source').value = coin.imageSource || '';
    document.getElementById('coin-image-license').value = coin.imageLicense || '';
    document.getElementById('coin-image-attribution').value = coin.imageAttribution || '';
    document.getElementById('coin-data-quality').value = coin.dataQuality || 'community';
    document.getElementById('coin-source-name').value = coin.sourceName || '';
    document.getElementById('coin-source-url').value = coin.sourceUrl || '';
    document.getElementById('coin-source-ref-id').value = coin.sourceRefId || '';
    // imageVerified and isActive are managed server-side, not editable here
    updateCoinImagePreview(coin.image);
}

async function submitCategoryForm(event) {
    event.preventDefault();

    const id = document.getElementById('category-id').value;
    const payload = {
        id,
        name: document.getElementById('category-name').value.trim(),
        slug: document.getElementById('category-slug').value.trim(),
        icon: document.getElementById('category-icon').value.trim() || 'CN',
        sort_order: document.getElementById('category-sort').value || '0',
        description: document.getElementById('category-description').value.trim(),
        is_active: document.getElementById('category-active').checked ? '1' : '0'
    };

    const action = id ? 'update_category' : 'create_category';
    const res = await apiPost(action, payload);

    if (!res.ok) {
        setMessage('category-message', res.message || 'Category save failed', true);
        return;
    }

    setMessage('category-message', res.message || 'Category saved');
    clearCategoryForm();
    await loadCategories();
    await loadCoins();
    await loadStats();
}

async function submitCoinForm(event) {
    event.preventDefault();

    const id = document.getElementById('coin-id').value;
    const fileInput = document.getElementById('coin-image-file');
    const removeImage = document.getElementById('coin-image-remove').checked;
    const hasFile = fileInput.files && fileInput.files.length > 0;
    const payload = new FormData();
    payload.set('id', id);
    payload.set('category_id', document.getElementById('coin-category').value);
    payload.set('name', document.getElementById('coin-name').value.trim());
    payload.set('period', document.getElementById('coin-period').value.trim());
    payload.set('country', document.getElementById('coin-country').value.trim());
    payload.set('origin', document.getElementById('coin-origin').value.trim());
    payload.set('material', document.getElementById('coin-material').value.trim());
    payload.set('year', document.getElementById('coin-year').value.trim());
    payload.set('value', document.getElementById('coin-value').value.trim());
    payload.set('description', document.getElementById('coin-description').value.trim());
    payload.set('significance', document.getElementById('coin-significance').value.trim());
    payload.set('image', removeImage ? '' : document.getElementById('coin-image').value.trim());
    payload.set('image_source', document.getElementById('coin-image-source').value.trim());
    payload.set('image_license', document.getElementById('coin-image-license').value.trim());
    payload.set('image_attribution', document.getElementById('coin-image-attribution').value.trim());
    payload.set('data_quality', document.getElementById('coin-data-quality').value);
    payload.set('source_name', document.getElementById('coin-source-name').value.trim());
    payload.set('source_url', document.getElementById('coin-source-url').value.trim());
    payload.set('source_ref_id', document.getElementById('coin-source-ref-id').value.trim());
    // Do not send image_verified/is_active from UI anymore
    payload.set('remove_image', removeImage ? '1' : '0');

    if (hasFile) {
        payload.set('remove_image', '0');
        payload.set('image_file', fileInput.files[0]);
    }

    const action = id ? 'update_coin' : 'create_coin';
    const res = await apiPost(action, payload);

    if (!res.ok) {
        setMessage('coin-message', res.message || 'Coin save failed', true);
        return;
    }

    setMessage('coin-message', res.message || 'Coin saved');
    clearCoinForm();
    await loadCategories();
    await loadCoins();
    await loadStats();
}

async function handleTableActions(event) {
    const editCategoryId = event.target.getAttribute('data-edit-category');
    const deleteCategoryId = event.target.getAttribute('data-delete-category');
    const editCoinId = event.target.getAttribute('data-edit-coin');
    const deleteCoinId = event.target.getAttribute('data-delete-coin');

    if (editCategoryId) {
        setCategoryForEdit(Number(editCategoryId));
        return;
    }

    if (deleteCategoryId) {
        if (!window.confirm('Delete this category? Make sure it has no coins.')) return;
        const res = await apiPost('delete_category', { id: deleteCategoryId });
        setMessage('category-message', res.message || 'Delete request done', !res.ok);
        if (res.ok) {
            await loadCategories();
            await loadCoins();
            await loadStats();
        }
        return;
    }

    if (editCoinId) {
        setCoinForEdit(Number(editCoinId));
        return;
    }

    if (deleteCoinId) {
        if (!window.confirm('Delete this coin?')) return;
        const res = await apiPost('delete_coin', { id: deleteCoinId });
        setMessage('coin-message', res.message || 'Delete request done', !res.ok);
        if (res.ok) {
            await loadCategories();
            await loadCoins();
            await loadStats();
        }
    }
}

function bindEvents() {
    document.getElementById('category-form').addEventListener('submit', submitCategoryForm);
    document.getElementById('coin-form').addEventListener('submit', submitCoinForm);

    document.getElementById('category-reset').addEventListener('click', clearCategoryForm);
    document.getElementById('coin-reset').addEventListener('click', clearCoinForm);

    document.getElementById('coin-refresh').addEventListener('click', loadCoins);
    document.getElementById('coin-search').addEventListener('input', loadCoins);
    document.getElementById('coin-category-filter').addEventListener('change', loadCoins);

    document.getElementById('category-table').addEventListener('click', handleTableActions);
    document.getElementById('coin-table').addEventListener('click', handleTableActions);

    document.getElementById('coin-image').addEventListener('input', (event) => {
        document.getElementById('coin-image-file').value = '';
        document.getElementById('coin-image-remove').checked = false;
        revokeCoinImageObjectUrl();
        updateCoinImagePreview(event.target.value);
    });

    document.getElementById('coin-image-file').addEventListener('change', (event) => {
        const file = event.target.files && event.target.files[0];
        if (!file) {
            if (document.getElementById('coin-image').value.trim()) {
                updateCoinImagePreview(document.getElementById('coin-image').value.trim());
            } else {
                updateCoinImagePreview('');
            }
            return;
        }

        document.getElementById('coin-image-remove').checked = false;
        previewUploadedCoinImage(file);
    });

    document.getElementById('coin-image-remove').addEventListener('change', (event) => {
        if (event.target.checked) {
            document.getElementById('coin-image').value = '';
            document.getElementById('coin-image-file').value = '';
            revokeCoinImageObjectUrl();
            updateCoinImagePreview('');
            return;
        }

        const file = document.getElementById('coin-image-file').files && document.getElementById('coin-image-file').files[0];
        if (file) {
            previewUploadedCoinImage(file);
            return;
        }

        updateCoinImagePreview(document.getElementById('coin-image').value.trim());
    });
}

document.addEventListener('DOMContentLoaded', async () => {
    bindEvents();
    clearCategoryForm();
    clearCoinForm();
    await loadCategories();
    await loadCoins();
    await loadStats();
});
