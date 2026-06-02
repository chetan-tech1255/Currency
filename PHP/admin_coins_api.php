<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

include 'db.php';
require_once __DIR__ . '/auth_helpers.php';
include 'coins_repository.php';

app_auth_ensure_tables($conn);
app_auth_bootstrap_remembered_session($conn);

if (empty($_SESSION['user']) || !app_auth_is_admin_session($conn)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Admin access required.'], JSON_UNESCAPED_UNICODE);
    exit;
}

function admin_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function admin_get_existing_coin_image(mysqli $conn, int $id): string
{
    $stmt = $conn->prepare('SELECT image FROM coins WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return '';
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();

    $image = '';
    if (method_exists($stmt, 'get_result')) {
        $result = $stmt->get_result();
        if ($result && ($row = $result->fetch_assoc())) {
            $image = trim((string) ($row['image'] ?? ''));
        }
    }

    $stmt->close();
    return $image;
}

function admin_delete_local_coin_image(string $imagePath): void
{
    $normalized = trim(str_replace('\\', '/', $imagePath));
    if ($normalized === '' || preg_match('/^https?:\/\//i', $normalized) === 1 || strpos($normalized, 'data:') === 0) {
        return;
    }

    $normalized = ltrim($normalized, '/');
    if (strpos($normalized, 'uploads/') !== 0) {
        return;
    }

    $fullPath = __DIR__ . '/../images/' . $normalized;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function admin_store_coin_image_upload(array $file): array
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'message' => 'No file uploaded'];
    }

    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Image upload failed'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'message' => 'Invalid uploaded file'];
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detected = finfo_file($finfo, $tmpName);
            if (is_string($detected)) {
                $mime = strtolower(trim($detected));
            }
            finfo_close($finfo);
        }
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    if ($mime === '' || !isset($allowed[$mime])) {
        return ['ok' => false, 'message' => 'Only JPG, PNG, GIF, and WEBP images are allowed'];
    }

    $originalName = pathinfo((string) ($file['name'] ?? 'coin-image'), PATHINFO_FILENAME);
    $safeBase = preg_replace('/[^a-z0-9_-]+/i', '_', $originalName) ?: 'coin-image';
    $safeBase = trim($safeBase, '_');
    if ($safeBase === '') {
        $safeBase = 'coin-image';
    }

    $uploadDir = __DIR__ . '/../images/uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
        return ['ok' => false, 'message' => 'Failed to create image upload folder'];
    }

    $fileName = $safeBase . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $targetPath = $uploadDir . '/' . $fileName;

    if (!move_uploaded_file($tmpName, $targetPath)) {
        return ['ok' => false, 'message' => 'Failed to store uploaded image'];
    }

    return [
        'ok' => true,
        'path' => 'uploads/' . $fileName,
    ];
}

coins_ensure_tables($conn);
coins_seed_categories_if_empty($conn);
coins_seed_coins_from_json_if_empty($conn);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = trim((string) ($_REQUEST['action'] ?? ''));

if ($method === 'GET') {
    if ($action === 'list_categories') {
        $items = [];
        $result = $conn->query("SELECT c.id, c.slug, c.name, c.icon, c.description, c.sort_order, c.is_active, COUNT(k.id) AS coin_count
            FROM coin_categories c
            LEFT JOIN coins k ON k.category_id = c.id AND k.is_active = 1
            GROUP BY c.id, c.slug, c.name, c.icon, c.description, c.sort_order, c.is_active
            ORDER BY c.sort_order ASC, c.name ASC");

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $items[] = [
                    'id' => (int) $row['id'],
                    'slug' => (string) $row['slug'],
                    'name' => (string) $row['name'],
                    'icon' => (string) $row['icon'],
                    'description' => (string) $row['description'],
                    'sortOrder' => (int) $row['sort_order'],
                    'isActive' => (int) $row['is_active'] === 1,
                    'coinCount' => (int) $row['coin_count'],
                ];
            }
        }

        admin_json_response(['ok' => true, 'items' => $items]);
    }

    if ($action === 'list_coins') {
        $q = trim((string) ($_GET['q'] ?? ''));
        $categoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 200;
        if ($limit < 1) {
            $limit = 200;
        }
        if ($limit > 500) {
            $limit = 500;
        }

        $where = ['1=1'];
        $types = '';
        $params = [];

        if ($categoryId > 0) {
            $where[] = 'k.category_id = ?';
            $types .= 'i';
            $params[] = $categoryId;
        }

        if ($q !== '') {
            $where[] = '(k.name LIKE ? OR k.period LIKE ? OR k.country LIKE ? OR k.origin LIKE ? OR k.material LIKE ?)';
            $like = '%' . $q . '%';
            for ($i = 0; $i < 5; $i++) {
                $types .= 's';
                $params[] = $like;
            }
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT k.id, k.category_id, c.name AS category_name, k.name, k.period, k.country, k.origin, k.material,
            k.year_label, k.estimated_value, k.description, k.significance, k.image,
            k.image_source, k.image_license, k.image_attribution, k.image_verified,
            k.source_name, k.source_url, k.source_ref_id, k.data_quality,
            k.is_active
            FROM coins k
            INNER JOIN coin_categories c ON c.id = k.category_id
            WHERE $whereSql
            ORDER BY c.sort_order ASC, c.name ASC, k.name ASC
            LIMIT ?";

        $types .= 'i';
        $params[] = $limit;

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            admin_json_response(['ok' => false, 'message' => 'Failed to prepare list query'], 500);
        }

        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $items = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $items[] = [
                    'id' => (int) $row['id'],
                    'categoryId' => (int) $row['category_id'],
                    'categoryName' => (string) $row['category_name'],
                    'name' => (string) $row['name'],
                    'period' => (string) $row['period'],
                    'country' => (string) $row['country'],
                    'origin' => (string) $row['origin'],
                    'material' => (string) $row['material'],
                    'year' => (string) $row['year_label'],
                    'value' => (string) $row['estimated_value'],
                    'description' => (string) $row['description'],
                    'significance' => (string) $row['significance'],
                    'image' => (string) $row['image'],
                    'imageSource' => (string) ($row['image_source'] ?? ''),
                    'imageLicense' => (string) ($row['image_license'] ?? ''),
                    'imageAttribution' => (string) ($row['image_attribution'] ?? ''),
                    'imageVerified' => (int) ($row['image_verified'] ?? 0) === 1,
                    'sourceName' => (string) ($row['source_name'] ?? ''),
                    'sourceUrl' => (string) ($row['source_url'] ?? ''),
                    'sourceRefId' => (string) ($row['source_ref_id'] ?? ''),
                    'dataQuality' => (string) ($row['data_quality'] ?? 'community'),
                    'isActive' => (int) $row['is_active'] === 1,
                ];
            }
        }

        $stmt->close();
        admin_json_response(['ok' => true, 'items' => $items]);
    }

    if ($action === 'stats') {
        $totalCoins = 0;
        $totalCategories = 0;

        $coinsResult = $conn->query('SELECT COUNT(*) AS c FROM coins WHERE is_active = 1');
        if ($coinsResult && ($row = $coinsResult->fetch_assoc())) {
            $totalCoins = (int) ($row['c'] ?? 0);
        }

        $categoryResult = $conn->query('SELECT COUNT(*) AS c FROM coin_categories WHERE is_active = 1');
        if ($categoryResult && ($row = $categoryResult->fetch_assoc())) {
            $totalCategories = (int) ($row['c'] ?? 0);
        }

        admin_json_response([
            'ok' => true,
            'stats' => [
                'totalCoins' => $totalCoins,
                'totalCategories' => $totalCategories,
            ],
        ]);
    }

    admin_json_response(['ok' => false, 'message' => 'Unknown action'], 400);
}

if ($method !== 'POST') {
    admin_json_response(['ok' => false, 'message' => 'Unsupported method'], 405);
}

if ($action === 'create_category') {
    $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
    $name = trim((string) ($_POST['name'] ?? ''));
    $icon = trim((string) ($_POST['icon'] ?? 'CN'));
    $description = trim((string) ($_POST['description'] ?? ''));
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);

    if ($slug === '' || $name === '') {
        admin_json_response(['ok' => false, 'message' => 'Slug and name are required'], 422);
    }

    $stmt = $conn->prepare('INSERT INTO coin_categories (slug, name, icon, description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)');
    if (!$stmt) {
        admin_json_response(['ok' => false, 'message' => 'Failed to prepare insert'], 500);
    }

    $stmt->bind_param('ssssi', $slug, $name, $icon, $description, $sortOrder);
    if (!$stmt->execute()) {
        $stmt->close();
        admin_json_response(['ok' => false, 'message' => 'Failed to create category. Slug or name may already exist.'], 409);
    }
    $stmt->close();

    admin_json_response(['ok' => true, 'message' => 'Category created']);
}

if ($action === 'update_category') {
    $id = (int) ($_POST['id'] ?? 0);
    $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
    $name = trim((string) ($_POST['name'] ?? ''));
    $icon = trim((string) ($_POST['icon'] ?? 'CN'));
    $description = trim((string) ($_POST['description'] ?? ''));
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? (int) $_POST['is_active'] : 1;

    if ($id <= 0 || $slug === '' || $name === '') {
        admin_json_response(['ok' => false, 'message' => 'Invalid category payload'], 422);
    }

    $stmt = $conn->prepare('UPDATE coin_categories SET slug = ?, name = ?, icon = ?, description = ?, sort_order = ?, is_active = ? WHERE id = ?');
    if (!$stmt) {
        admin_json_response(['ok' => false, 'message' => 'Failed to prepare update'], 500);
    }

    $stmt->bind_param('ssssiii', $slug, $name, $icon, $description, $sortOrder, $isActive, $id);
    if (!$stmt->execute()) {
        $stmt->close();
        admin_json_response(['ok' => false, 'message' => 'Failed to update category'], 500);
    }

    $stmt->close();
    admin_json_response(['ok' => true, 'message' => 'Category updated']);
}

if ($action === 'delete_category') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        admin_json_response(['ok' => false, 'message' => 'Invalid category id'], 422);
    }

    $checkStmt = $conn->prepare('SELECT COUNT(*) AS c FROM coins WHERE category_id = ?');
    if (!$checkStmt) {
        admin_json_response(['ok' => false, 'message' => 'Failed to prepare check query'], 500);
    }
    $checkStmt->bind_param('i', $id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    $coinCount = 0;
    if ($result && ($row = $result->fetch_assoc())) {
        $coinCount = (int) ($row['c'] ?? 0);
    }
    $checkStmt->close();

    if ($coinCount > 0) {
        admin_json_response(['ok' => false, 'message' => 'Delete all coins in this category first'], 409);
    }

    $stmt = $conn->prepare('DELETE FROM coin_categories WHERE id = ?');
    if (!$stmt) {
        admin_json_response(['ok' => false, 'message' => 'Failed to prepare delete'], 500);
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    admin_json_response(['ok' => true, 'message' => 'Category deleted']);
}

if ($action === 'create_coin') {
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $period = trim((string) ($_POST['period'] ?? ''));
    $country = trim((string) ($_POST['country'] ?? ''));
    $origin = trim((string) ($_POST['origin'] ?? ''));
    $material = trim((string) ($_POST['material'] ?? ''));
    $yearLabel = trim((string) ($_POST['year'] ?? ''));
    $estimatedValue = trim((string) ($_POST['value'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $significance = trim((string) ($_POST['significance'] ?? ''));
    $image = trim((string) ($_POST['image'] ?? ''));
    $imageSource = trim((string) ($_POST['image_source'] ?? ''));
    $imageLicense = trim((string) ($_POST['image_license'] ?? ''));
    $imageAttribution = trim((string) ($_POST['image_attribution'] ?? ''));
    $imageVerified = isset($_POST['image_verified']) ? (int) $_POST['image_verified'] : 0;
    $removeImage = isset($_POST['remove_image']) ? (int) $_POST['remove_image'] === 1 : false;
    $sourceName = trim((string) ($_POST['source_name'] ?? ''));
    $sourceUrl = trim((string) ($_POST['source_url'] ?? ''));
    $sourceRefId = trim((string) ($_POST['source_ref_id'] ?? ''));
    $dataQuality = trim((string) ($_POST['data_quality'] ?? 'community'));
    if (!in_array($dataQuality, ['verified', 'community', 'draft'], true)) {
        $dataQuality = 'community';
    }
    $isActive = isset($_POST['is_active']) ? (int) $_POST['is_active'] : 1;

    if (!$removeImage && isset($_FILES['image_file']) && is_array($_FILES['image_file'])) {
        $uploadResult = admin_store_coin_image_upload($_FILES['image_file']);
        if (!$uploadResult['ok']) {
            admin_json_response(['ok' => false, 'message' => (string) $uploadResult['message']], 422);
        }
        $image = (string) $uploadResult['path'];
    } elseif ($removeImage) {
        $image = '';
    }

    $uniquenessHash = coins_build_record_hash([
        'name' => $name,
        'period' => $period,
        'country' => $country,
        'origin' => $origin,
        'material' => $material,
        'year_label' => $yearLabel,
        'estimated_value' => $estimatedValue,
        'description' => $description,
        'significance' => $significance,
        'image' => $image,
        'image_source' => $imageSource,
        'image_license' => $imageLicense,
        'image_attribution' => $imageAttribution,
        'source_name' => $sourceName,
        'source_url' => $sourceUrl,
        'source_ref_id' => $sourceRefId,
        'data_quality' => $dataQuality,
    ]);

    if ($categoryId <= 0 || $name === '') {
        admin_json_response(['ok' => false, 'message' => 'Category and name are required'], 422);
    }

    $duplicateCheck = $conn->prepare('SELECT id FROM coins WHERE uniqueness_hash = ? LIMIT 1');
    if ($duplicateCheck) {
        $duplicateCheck->bind_param('s', $uniquenessHash);
        $duplicateCheck->execute();
        $duplicateResult = $duplicateCheck->get_result();
        if ($duplicateResult && $duplicateResult->fetch_assoc()) {
            $duplicateCheck->close();
            admin_json_response(['ok' => false, 'message' => 'This coin already exists with the same information'], 409);
        }
        $duplicateCheck->close();
    }

    $stmt = $conn->prepare('INSERT INTO coins (
        category_id, name, period, country, origin, material, year_label, estimated_value,
        description, significance, image, image_source, image_license, image_attribution,
        image_verified, source_name, source_url, source_ref_id, data_quality, is_active, uniqueness_hash
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        admin_json_response(['ok' => false, 'message' => 'Failed to prepare insert'], 500);
    }

    $createCoinTypes = 'i' . str_repeat('s', 13) . 'i' . str_repeat('s', 4) . 'is';
    $stmt->bind_param(
        $createCoinTypes,
        $categoryId,
        $name,
        $period,
        $country,
        $origin,
        $material,
        $yearLabel,
        $estimatedValue,
        $description,
        $significance,
        $image,
        $imageSource,
        $imageLicense,
        $imageAttribution,
        $imageVerified,
        $sourceName,
        $sourceUrl,
        $sourceRefId,
        $dataQuality,
        $isActive,
        $uniquenessHash
    );
    if (!$stmt->execute()) {
        $stmt->close();
        admin_json_response(['ok' => false, 'message' => 'Failed to create coin'], 500);
    }
    $stmt->close();

    admin_json_response(['ok' => true, 'message' => 'Coin created']);
}

if ($action === 'update_coin') {
    $id = (int) ($_POST['id'] ?? 0);
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $period = trim((string) ($_POST['period'] ?? ''));
    $country = trim((string) ($_POST['country'] ?? ''));
    $origin = trim((string) ($_POST['origin'] ?? ''));
    $material = trim((string) ($_POST['material'] ?? ''));
    $yearLabel = trim((string) ($_POST['year'] ?? ''));
    $estimatedValue = trim((string) ($_POST['value'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $significance = trim((string) ($_POST['significance'] ?? ''));
    $image = trim((string) ($_POST['image'] ?? ''));
    $imageSource = trim((string) ($_POST['image_source'] ?? ''));
    $imageLicense = trim((string) ($_POST['image_license'] ?? ''));
    $imageAttribution = trim((string) ($_POST['image_attribution'] ?? ''));
    $imageVerified = isset($_POST['image_verified']) ? (int) $_POST['image_verified'] : 0;
    $removeImage = isset($_POST['remove_image']) ? (int) $_POST['remove_image'] === 1 : false;
    $sourceName = trim((string) ($_POST['source_name'] ?? ''));
    $sourceUrl = trim((string) ($_POST['source_url'] ?? ''));
    $sourceRefId = trim((string) ($_POST['source_ref_id'] ?? ''));
    $dataQuality = trim((string) ($_POST['data_quality'] ?? 'community'));
    if (!in_array($dataQuality, ['verified', 'community', 'draft'], true)) {
        $dataQuality = 'community';
    }
    $isActive = isset($_POST['is_active']) ? (int) $_POST['is_active'] : 1;

    $existingImage = '';
    if ($id > 0) {
        $existingImage = admin_get_existing_coin_image($conn, $id);
    }

    if (!$removeImage && isset($_FILES['image_file']) && is_array($_FILES['image_file']) && (int) ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = admin_store_coin_image_upload($_FILES['image_file']);
        if (!$uploadResult['ok']) {
            admin_json_response(['ok' => false, 'message' => (string) $uploadResult['message']], 422);
        }
        $image = (string) $uploadResult['path'];
    } elseif ($removeImage) {
        $image = '';
    }

    $uniquenessHash = coins_build_record_hash([
        'name' => $name,
        'period' => $period,
        'country' => $country,
        'origin' => $origin,
        'material' => $material,
        'year_label' => $yearLabel,
        'estimated_value' => $estimatedValue,
        'description' => $description,
        'significance' => $significance,
        'image' => $image,
        'image_source' => $imageSource,
        'image_license' => $imageLicense,
        'image_attribution' => $imageAttribution,
        'source_name' => $sourceName,
        'source_url' => $sourceUrl,
        'source_ref_id' => $sourceRefId,
        'data_quality' => $dataQuality,
    ]);

    if ($id <= 0 || $categoryId <= 0 || $name === '') {
        admin_json_response(['ok' => false, 'message' => 'Invalid coin payload'], 422);
    }

    $duplicateCheck = $conn->prepare('SELECT id FROM coins WHERE uniqueness_hash = ? AND id <> ? LIMIT 1');
    if ($duplicateCheck) {
        $duplicateCheck->bind_param('si', $uniquenessHash, $id);
        $duplicateCheck->execute();
        $duplicateResult = $duplicateCheck->get_result();
        if ($duplicateResult && $duplicateResult->fetch_assoc()) {
            $duplicateCheck->close();
            admin_json_response(['ok' => false, 'message' => 'Another coin already uses the same information'], 409);
        }
        $duplicateCheck->close();
    }

    $stmt = $conn->prepare('UPDATE coins SET
        category_id = ?, name = ?, period = ?, country = ?, origin = ?, material = ?, year_label = ?, estimated_value = ?,
        description = ?, significance = ?, image = ?, image_source = ?, image_license = ?, image_attribution = ?, image_verified = ?,
        source_name = ?, source_url = ?, source_ref_id = ?, data_quality = ?, is_active = ?, uniqueness_hash = ?
        WHERE id = ?');
    if (!$stmt) {
        admin_json_response(['ok' => false, 'message' => 'Failed to prepare update'], 500);
    }

    $updateCoinTypes = 'i' . str_repeat('s', 13) . 'i' . str_repeat('s', 4) . 'isi';
    $stmt->bind_param(
        $updateCoinTypes,
        $categoryId,
        $name,
        $period,
        $country,
        $origin,
        $material,
        $yearLabel,
        $estimatedValue,
        $description,
        $significance,
        $image,
        $imageSource,
        $imageLicense,
        $imageAttribution,
        $imageVerified,
        $sourceName,
        $sourceUrl,
        $sourceRefId,
        $dataQuality,
        $isActive,
        $uniquenessHash,
        $id
    );
    if (!$stmt->execute()) {
        $stmt->close();
        admin_json_response(['ok' => false, 'message' => 'Failed to update coin'], 500);
    }

    $stmt->close();

    if ($existingImage !== '' && $existingImage !== $image) {
        admin_delete_local_coin_image($existingImage);
    }

    admin_json_response(['ok' => true, 'message' => 'Coin updated']);
}

if ($action === 'delete_coin') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        admin_json_response(['ok' => false, 'message' => 'Invalid coin id'], 422);
    }

    $stmt = $conn->prepare('DELETE FROM coins WHERE id = ?');
    if (!$stmt) {
        admin_json_response(['ok' => false, 'message' => 'Failed to prepare delete'], 500);
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    admin_json_response(['ok' => true, 'message' => 'Coin deleted']);
}

admin_json_response(['ok' => false, 'message' => 'Unknown action'], 400);
