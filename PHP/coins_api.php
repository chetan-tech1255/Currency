<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

include 'db.php';
include 'coins_repository.php';
include 'coin_support.php';

function stmt_fetch_all_assoc(mysqli_stmt $stmt): array
{
    if (method_exists($stmt, 'get_result')) {
        $result = $stmt->get_result();
        if (!$result) {
            return [];
        }

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    $stmt->store_result();
    $meta = $stmt->result_metadata();
    if (!$meta) {
        return [];
    }

    $row = [];
    $bindRefs = [];
    while ($field = $meta->fetch_field()) {
        $row[$field->name] = null;
        $bindRefs[] = &$row[$field->name];
    }

    call_user_func_array([$stmt, 'bind_result'], $bindRefs);

    $data = [];
    while ($stmt->fetch()) {
        $item = [];
        foreach ($row as $key => $value) {
            $item[$key] = $value;
        }
        $data[] = $item;
    }

    $meta->free();
    return $data;
}

coins_ensure_tables($conn);
coins_seed_categories_if_empty($conn);
coins_seed_coins_from_json_if_empty($conn);

$allowedSort = ['name-asc', 'name-desc', 'period-asc', 'period-desc', 'year-asc', 'year-desc', 'rarity-desc', 'value-desc'];
$allowedQuickType = ['all', 'origin', 'material'];

$action = isset($_GET['action']) ? trim((string) $_GET['action']) : '';

if ($action === 'categories') {
    $categories = [];
    $result = $conn->query("SELECT c.id, c.slug, c.name, c.icon, c.description, c.sort_order, COUNT(k.id) AS coin_count
        FROM coin_categories c
        LEFT JOIN coins k ON k.category_id = c.id AND k.is_active = 1
        WHERE c.is_active = 1
        GROUP BY c.id, c.slug, c.name, c.icon, c.description, c.sort_order
        ORDER BY c.sort_order ASC, c.name ASC");

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = [
                'id' => (int) $row['id'],
                'slug' => (string) $row['slug'],
                'name' => (string) $row['name'],
                'icon' => (string) $row['icon'],
                'description' => (string) $row['description'],
                'coinCount' => (int) $row['coin_count'],
            ];
        }
    }

    echo json_encode(['ok' => true, 'items' => $categories], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'insights') {
    $categoryFilter = isset($_GET['category']) ? trim((string) $_GET['category']) : '';
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 8;
    if ($limit < 3) {
        $limit = 3;
    }
    if ($limit > 20) {
        $limit = 20;
    }

    $where = 'WHERE k.is_active = 1';
    $types = '';
    $params = [];

    if ($categoryFilter !== '') {
        $where .= ' AND c.is_active = 1 AND (c.name = ? OR c.slug = ?)';
        $types = 'ss';
        $params[] = $categoryFilter;
        $params[] = strtolower($categoryFilter);
    }

    $insightsStmt = $conn->prepare("SELECT
        k.name,
        k.period,
        k.country,
        k.origin,
        k.material,
        k.year_label,
        k.estimated_value,
        k.description,
        k.significance,
        k.image,
        k.image_verified,
        k.data_quality
        FROM coins k
        INNER JOIN coin_categories c ON c.id = k.category_id
        $where
        ORDER BY k.id ASC
        LIMIT 5000");

    if (!$insightsStmt) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Failed to prepare insights query']);
        exit;
    }

    if ($types !== '') {
        $insightsStmt->bind_param($types, ...$params);
    }

    $insightsStmt->execute();
    $insightRows = stmt_fetch_all_assoc($insightsStmt);
    $insightsStmt->close();

    $bucketCountry = [];
    $bucketEra = [];
    $bucketMetal = [];
    $bucketMint = [];
    $bucketRarity = [];

    foreach ($insightRows as $row) {
        $view = coin_support_build_view($row);

        $country = trim((string) ($view['country'] ?? 'Unknown'));
        $era = trim((string) ($view['period'] ?? 'Unknown Era'));
        $metal = trim((string) ($view['material'] ?? 'Unknown Material'));
        $mint = trim((string) ($view['mint'] ?? ($view['origin'] ?? 'Unknown Mint')));
        $rarity = trim((string) ($view['rarity'] ?? 'Common'));

        $bucketCountry[$country] = ($bucketCountry[$country] ?? 0) + 1;
        $bucketEra[$era] = ($bucketEra[$era] ?? 0) + 1;
        $bucketMetal[$metal] = ($bucketMetal[$metal] ?? 0) + 1;
        $bucketMint[$mint] = ($bucketMint[$mint] ?? 0) + 1;
        $bucketRarity[$rarity] = ($bucketRarity[$rarity] ?? 0) + 1;
    }

    $toTopList = static function (array $map, int $max) {
        arsort($map, SORT_NUMERIC);
        $top = array_slice($map, 0, $max, true);
        $items = [];
        foreach ($top as $name => $count) {
            $items[] = ['label' => (string) $name, 'count' => (int) $count];
        }
        return $items;
    };

    echo json_encode([
        'ok' => true,
        'category' => $categoryFilter,
        'totals' => [
            'records' => count($insightRows),
            'countries' => count($bucketCountry),
            'eras' => count($bucketEra),
            'metals' => count($bucketMetal),
            'mints' => count($bucketMint),
            'rarities' => count($bucketRarity),
        ],
        'top' => [
            'countries' => $toTopList($bucketCountry, $limit),
            'eras' => $toTopList($bucketEra, $limit),
            'metals' => $toTopList($bucketMetal, $limit),
            'mints' => $toTopList($bucketMint, $limit),
            'rarities' => $toTopList($bucketRarity, $limit),
        ],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$category = isset($_GET['category']) ? trim((string) $_GET['category']) : 'Ancient';
$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$sort = isset($_GET['sort']) ? trim((string) $_GET['sort']) : 'name-asc';
$quickType = isset($_GET['quickType']) ? trim((string) $_GET['quickType']) : 'all';
$quickValue = isset($_GET['quickValue']) ? trim((string) $_GET['quickValue']) : '';
$yearFilter = isset($_GET['year']) ? trim((string) $_GET['year']) : '';
$countryFilter = isset($_GET['country']) ? trim((string) $_GET['country']) : '';
$mintFilter = isset($_GET['mint']) ? trim((string) $_GET['mint']) : '';
$denominationFilter = isset($_GET['denomination']) ? trim((string) $_GET['denomination']) : '';
$metalFilter = isset($_GET['metal']) ? trim((string) $_GET['metal']) : '';
$gradeFilter = isset($_GET['grade']) ? trim((string) $_GET['grade']) : '';
$rarityFilter = isset($_GET['rarity']) ? trim((string) $_GET['rarity']) : '';
$minValueFilter = isset($_GET['minValue']) ? trim((string) $_GET['minValue']) : '';
$maxValueFilter = isset($_GET['maxValue']) ? trim((string) $_GET['maxValue']) : '';
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$perPage = isset($_GET['perPage']) ? (int) $_GET['perPage'] : 12;

if (!in_array($sort, $allowedSort, true)) {
    $sort = 'name-asc';
}

if (!in_array($quickType, $allowedQuickType, true)) {
    $quickType = 'all';
}

if ($page < 1) {
    $page = 1;
}

if ($perPage < 1) {
    $perPage = 12;
}
if ($perPage > 200) {
    $perPage = 200;
}

$categoryStmt = $conn->prepare('SELECT id, name FROM coin_categories WHERE is_active = 1 AND (name = ? OR slug = ?) LIMIT 1');
if (!$categoryStmt) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Failed to prepare category query']);
    exit;
}

$categorySlug = strtolower($category);
$categoryStmt->bind_param('ss', $category, $categorySlug);
$categoryStmt->execute();
$categoryRows = stmt_fetch_all_assoc($categoryStmt);
$categoryRow = $categoryRows[0] ?? null;
$categoryStmt->close();

if (!$categoryRow) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid category']);
    exit;
}

$categoryId = (int) $categoryRow['id'];
$categoryName = (string) $categoryRow['name'];

$coinsStmt = $conn->prepare('SELECT id, name, period, country, origin, material, year_label, estimated_value, description, significance, image, image_verified, image_source, image_license, image_attribution, source_name, source_url, source_ref_id, data_quality FROM coins WHERE category_id = ? AND is_active = 1 ORDER BY id ASC');
if (!$coinsStmt) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Failed to prepare list query']);
    exit;
}

$coinsStmt->bind_param('i', $categoryId);
$coinsStmt->execute();
$coinRows = stmt_fetch_all_assoc($coinsStmt);
$coinsStmt->close();

$allItems = [];
foreach ($coinRows as $row) {
    $allItems[] = $row;
}

$facets = coin_support_collect_facets($allItems);

$filteredItems = [];
foreach ($allItems as $row) {
    $row['year'] = (string) ($row['year_label'] ?? '');
    $row['value'] = (string) ($row['estimated_value'] ?? '');

    if (!coin_support_coin_matches_filters($row, [
        'year' => $yearFilter,
        'country' => $countryFilter,
        'mint' => $mintFilter,
        'denomination' => $denominationFilter,
        'metal' => $metalFilter,
        'grade' => $gradeFilter,
        'rarity' => $rarityFilter,
        'q' => $q,
        'minValue' => $minValueFilter,
        'maxValue' => $maxValueFilter,
    ])) {
        continue;
    }

    $view = coin_support_build_view($row);

    if ($quickType === 'origin' && $quickValue !== '' && coin_support_normalize_text($view['origin']) !== coin_support_normalize_text($quickValue)) {
        continue;
    }

    if ($quickType === 'material' && $quickValue !== '' && coin_support_normalize_text($view['material']) !== coin_support_normalize_text($quickValue)) {
        continue;
    }

    $filteredItems[] = $view;
}

$rarityRank = [
    'Common' => 1,
    'Scarce' => 2,
    'Rare' => 3,
    'Very Rare' => 4,
    'Legendary' => 5,
];

$sorters = [
    'name-asc' => static fn(array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']),
    'name-desc' => static fn(array $a, array $b): int => strcmp((string) $b['name'], (string) $a['name']),
    'period-asc' => static fn(array $a, array $b): int => strcmp((string) $a['period'], (string) $b['period']),
    'period-desc' => static fn(array $a, array $b): int => strcmp((string) $b['period'], (string) $a['period']),
    'year-asc' => static fn(array $a, array $b): int => strcmp((string) $a['year'], (string) $b['year']),
    'year-desc' => static fn(array $a, array $b): int => strcmp((string) $b['year'], (string) $a['year']),
    'rarity-desc' => static fn(array $a, array $b): int => ($rarityRank[(string) ($b['rarity'] ?? 'Common')] ?? 0) <=> ($rarityRank[(string) ($a['rarity'] ?? 'Common')] ?? 0),
    'value-desc' => static fn(array $a, array $b): int => (float) ($b['valueNumber'] ?? 0) <=> (float) ($a['valueNumber'] ?? 0),
];

if (!isset($sorters[$sort])) {
    $sort = 'name-asc';
}

usort($filteredItems, $sorters[$sort]);

$total = count($filteredItems);
$totalPages = max(1, (int) ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$items = array_slice($filteredItems, $offset, $perPage);

$origins = $facets['mints'];
$materials = $facets['metals'];
$years = $facets['years'];
$countries = $facets['countries'];
$denominations = $facets['denominations'];
$grades = $facets['grades'];
$rarities = $facets['rarities'];

echo json_encode([
    'ok' => true,
    'category' => $categoryName,
    'meta' => [
        'total' => $total,
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => $totalPages,
        'hasNext' => $page < $totalPages,
        'hasPrev' => $page > 1,
    ],
    'filters' => [
        'quickType' => $quickType,
        'quickValue' => $quickValue,
        'query' => $q,
        'sort' => $sort,
        'years' => $years,
        'countries' => $countries,
        'mints' => $origins,
        'materials' => $materials,
        'denominations' => $denominations,
        'grades' => $grades,
        'rarities' => $rarities,
        'valueRange' => $facets['valueRange'],
    ],
    'items' => $items,
], JSON_UNESCAPED_UNICODE);
