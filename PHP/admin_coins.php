<?php
session_start();

include 'db.php';
require_once __DIR__ . '/auth_helpers.php';

app_auth_ensure_tables($conn);
app_auth_bootstrap_remembered_session($conn);

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

if (!app_auth_is_admin_session($conn)) {
    http_response_code(403);
    exit('Admin access required.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Coin Panel</title>
    <link rel="stylesheet" href="../CSS/admin-coins.css">
</head>
<body>
    <div class="page">
        <header class="topbar">
            <div>
                <h1>Coin Admin Panel</h1>
                <p>Manage categories and coins without code changes.</p>
            </div>
            <div class="actions">
                <a href="dashboard.php" class="btn">Dashboard</a>
                <a href="home.php" class="btn ghost">Home</a>
            </div>
        </header>

        <section class="cards">
            <article class="card stat">
                <h3 id="stat-categories">0</h3>
                <p>Active Categories</p>
            </article>
            <article class="card stat">
                <h3 id="stat-coins">0</h3>
                <p>Active Coins</p>
            </article>
            <article class="card">
                <p><strong>Setup Tip:</strong> Run <a href="setup_coins_data.php">setup_coins_data.php</a> once to migrate JSON data into DB.</p>
            </article>
        </section>

        <section class="panel-grid">
            <article class="card">
                <h2>Category Form</h2>
                <form id="category-form" class="form-grid">
                    <input type="hidden" id="category-id">
                    <label>Name
                        <input id="category-name" required>
                    </label>
                    <label>Slug
                        <input id="category-slug" placeholder="ancient" required>
                    </label>
                    <label>Icon
                        <input id="category-icon" placeholder="AN" maxlength="12">
                    </label>
                    <label>Sort Order
                        <input id="category-sort" type="number" value="0">
                    </label>
                    <label class="full">Description
                        <textarea id="category-description" rows="2"></textarea>
                    </label>
                    <label>
                        <input id="category-active" type="checkbox" checked>
                        Active
                    </label>
                    <div class="btn-row full">
                        <button type="submit" class="btn primary">Save Category</button>
                        <button type="button" id="category-reset" class="btn">Reset</button>
                    </div>
                </form>
                <div id="category-message" class="message"></div>

                <h3>Categories</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Coins</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="category-table"></tbody>
                    </table>
                </div>
            </article>

            <article class="card">
                <h2>Coin Form</h2>
                <form id="coin-form" class="form-grid">
                    <input type="hidden" id="coin-id">
                    <label>Category
                        <select id="coin-category" required></select>
                    </label>
                    <label>Name
                        <input id="coin-name" required>
                    </label>
                    <label>Period
                        <input id="coin-period">
                    </label>
                    <label>Country
                        <input id="coin-country">
                    </label>
                    <label>Origin
                        <input id="coin-origin">
                    </label>
                    <label>Material
                        <input id="coin-material">
                    </label>
                    <label>Year
                        <input id="coin-year">
                    </label>
                    <label>Estimated Value
                        <input id="coin-value">
                    </label>
                    <label class="full">Image Path
                        <input id="coin-image" placeholder="example.jpg or https://...">
                    </label>
                    <label class="full">Upload Image File
                        <input id="coin-image-file" type="file" accept="image/*">
                    </label>
                    <p class="form-note full">Use a local image upload, a hosted image URL, or a relative file path. Enable Remove Image to clear the record.</p>
                    <div class="image-preview full">
                        <div class="image-preview-label">Current Image Preview</div>
                        <img id="coin-image-preview" src="../images/coin.jpg" alt="Coin image preview">
                        <p id="coin-image-preview-text">Set an image path to preview it here.</p>
                    </div>
                    <label class="image-toggle">
                        <input id="coin-image-remove" type="checkbox">
                        Remove Image
                    </label>
                    <label class="full">Image Source URL
                        <input id="coin-image-source" placeholder="https://source.example/coin-image-page">
                    </label>
                    <label>Image License
                        <input id="coin-image-license" placeholder="Public Domain / CC-BY-4.0 / Licensed">
                    </label>
                    <label>Image Attribution
                        <input id="coin-image-attribution" placeholder="Photographer/Museum/Mint name">
                    </label>
                    <label>Data Quality
                        <select id="coin-data-quality">
                            <option value="verified">Verified</option>
                            <option value="community" selected>Community</option>
                            <option value="draft">Draft</option>
                        </select>
                    </label>
                    <label class="full">Reference Source Name
                        <input id="coin-source-name" placeholder="US Mint / British Museum / Catalog Name">
                    </label>
                    <label class="full">Reference Source URL
                        <input id="coin-source-url" placeholder="https://...">
                    </label>
                    <label class="full">Reference ID
                        <input id="coin-source-ref-id" placeholder="Optional catalog or reference id">
                    </label>
                    <label class="full">Description
                        <textarea id="coin-description" rows="3"></textarea>
                    </label>
                    <label class="full">Significance
                        <textarea id="coin-significance" rows="3"></textarea>
                    </label>
                    <div class="btn-row full">
                        <button type="submit" class="btn primary">Save Coin</button>
                        <button type="button" id="coin-reset" class="btn">Reset</button>
                    </div>
                </form>

                <div class="toolbar">
                    <input id="coin-search" placeholder="Search coins by name/material/country">
                    <select id="coin-category-filter"></select>
                    <button id="coin-refresh" class="btn">Refresh</button>
                </div>
                <div id="coin-message" class="message"></div>

                <div class="table-wrap tall">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Country</th>
                                <th>Year</th>
                                <th>Image</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="coin-table"></tbody>
                    </table>
                </div>
            </article>
        </section>
    </div>

    <script src="../JS/admin-coins.js"></script>
</body>
</html>
