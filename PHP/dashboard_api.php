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

function dashboard_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function dashboard_table_exists(mysqli $conn, string $table): bool
{
    $stmt = $conn->prepare('SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $table);
    $stmt->execute();

    if (method_exists($stmt, 'get_result')) {
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return (int) ($row['c'] ?? 0) > 0;
    }

    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    return (int) $count > 0;
}

coins_ensure_tables($conn);
coins_seed_categories_if_empty($conn);
coins_seed_coins_from_json_if_empty($conn);

$hasCoins = dashboard_table_exists($conn, 'coins');
$hasCoinCategories = dashboard_table_exists($conn, 'coin_categories');
$hasUsers = dashboard_table_exists($conn, 'users');
$hasContacts = dashboard_table_exists($conn, 'contact_messages');
$hasCoinImports = dashboard_table_exists($conn, 'coin_source_imports');

$overview = [
    'totalCoins' => 0,
    'totalCategories' => 0,
    'totalUsers' => 0,
    'totalAdmins' => 0,
    'activeCoins' => 0,
    'inactiveCoins' => 0,
    'verifiedCoins' => 0,
];

$statsSql = 'SELECT '
    . ($hasCoins ? '(SELECT COUNT(*) FROM coins)' : '0') . ' AS total_coins, '
    . ($hasCoinCategories ? '(SELECT COUNT(*) FROM coin_categories)' : '0') . ' AS total_categories, '
    . ($hasUsers ? '(SELECT COUNT(*) FROM users)' : '0') . ' AS total_users, '
    . ($hasUsers ? "(SELECT COUNT(*) FROM users WHERE LOWER(TRIM(role)) = 'admin')" : '0') . ' AS total_admins, '
    . ($hasCoins ? '(SELECT COUNT(*) FROM coins WHERE is_active = 1)' : '0') . ' AS active_coins, '
    . ($hasCoins ? '(SELECT COUNT(*) FROM coins WHERE is_active = 0)' : '0') . ' AS inactive_coins, '
    . ($hasCoins ? "(SELECT COUNT(*) FROM coins WHERE data_quality = 'verified')" : '0') . ' AS verified_coins';

$statsResult = $conn->query($statsSql);
if ($statsResult && ($row = $statsResult->fetch_assoc())) {
    $overview = [
        'totalCoins' => (int) ($row['total_coins'] ?? 0),
        'totalCategories' => (int) ($row['total_categories'] ?? 0),
        'totalUsers' => (int) ($row['total_users'] ?? 0),
        'totalAdmins' => (int) ($row['total_admins'] ?? 0),
        'activeCoins' => (int) ($row['active_coins'] ?? 0),
        'inactiveCoins' => (int) ($row['inactive_coins'] ?? 0),
        'verifiedCoins' => (int) ($row['verified_coins'] ?? 0),
    ];
}

$topCategories = [];
$categoryResult = $hasCoins && $hasCoinCategories
    ? $conn->query("SELECT c.name, COUNT(k.id) AS coin_count
        FROM coin_categories c
        LEFT JOIN coins k ON k.category_id = c.id
        GROUP BY c.id, c.name
        ORDER BY coin_count DESC, c.name ASC
        LIMIT 7")
    : false;

if ($categoryResult) {
    while ($row = $categoryResult->fetch_assoc()) {
        $topCategories[] = [
            'name' => (string) $row['name'],
            'count' => (int) $row['coin_count'],
        ];
    }
}

$materialMix = [];
$materialResult = $hasCoins
        ? $conn->query("SELECT
                CASE
                    WHEN material IS NULL OR TRIM(material) = '' THEN 'Unknown'
                    ELSE material
                END AS material_name,
                COUNT(*) AS total
                FROM coins
                GROUP BY material_name
                ORDER BY total DESC, material_name ASC
                LIMIT 6")
        : false;

if ($materialResult) {
    while ($row = $materialResult->fetch_assoc()) {
        $materialMix[] = [
            'material' => (string) $row['material_name'],
            'count' => (int) $row['total'],
        ];
    }
}

$latestEntriesTrend = [];
$trendResult = $hasCoins
    ? $conn->query("SELECT DATE(created_at) AS entry_date, COUNT(*) AS total
        FROM coins
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(created_at)
        ORDER BY DATE(created_at) ASC")
    : false;

$trendMap = [];
if ($trendResult) {
    while ($row = $trendResult->fetch_assoc()) {
        $trendMap[(string) $row['entry_date']] = (int) ($row['total'] ?? 0);
    }
}

for ($i = 6; $i >= 0; $i--) {
    $dateKey = date('Y-m-d', strtotime("-{$i} days"));
    $latestEntriesTrend[] = [
        'date' => $dateKey,
        'count' => (int) ($trendMap[$dateKey] ?? 0),
    ];
}

$contactSummary = [
    'total' => 0,
    'inbox' => 0,
    'read' => 0,
    'replied' => 0,
    'closed' => 0,
];

$contactResult = $hasContacts
    ? $conn->query("SELECT
        COUNT(*) AS total_messages,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) AS inbox_messages,
        SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) AS read_messages,
        SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) AS replied_messages,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS closed_messages
        FROM contact_messages")
    : false;

if ($contactResult && ($row = $contactResult->fetch_assoc())) {
    $contactSummary = [
        'total' => (int) ($row['total_messages'] ?? 0),
        'inbox' => (int) ($row['inbox_messages'] ?? 0),
        'read' => (int) ($row['read_messages'] ?? 0),
        'replied' => (int) ($row['replied_messages'] ?? 0),
        'closed' => (int) ($row['closed_messages'] ?? 0),
    ];
}

$registeredUsers = max(0, $overview['totalUsers'] - $overview['totalAdmins']);
$userSummary = [
    'totalUsers' => (int) $overview['totalUsers'],
    'admins' => (int) $overview['totalAdmins'],
    'registeredUsers' => $registeredUsers,
];

$recentUsers = [];

$userColumns = [];
$columnsResult = $hasUsers ? $conn->query("SHOW COLUMNS FROM users") : false;
if ($columnsResult) {
    while ($col = $columnsResult->fetch_assoc()) {
        $userColumns[] = strtolower((string) ($col['Field'] ?? ''));
    }
}

$hasId = in_array('id', $userColumns, true);
$hasName = in_array('name', $userColumns, true);
$hasEmail = in_array('email', $userColumns, true);
$hasRole = in_array('role', $userColumns, true);
$hasCreatedAt = in_array('created_at', $userColumns, true);

$usersResult = null;
if ($hasId) {
    $nameSelect = $hasName ? 'name' : "'' AS name";
    $emailSelect = $hasEmail ? 'email' : "'' AS email";
    $roleSelect = $hasRole ? 'role' : "'user' AS role";
    $createdAtSelect = $hasCreatedAt ? 'created_at' : "NULL AS created_at";

    $usersSql = "SELECT id, {$nameSelect}, {$emailSelect}, {$roleSelect}, {$createdAtSelect}
        FROM users
        ORDER BY id DESC
        LIMIT 50";

    $usersResult = $conn->query($usersSql);
}

if ($usersResult) {
    while ($row = $usersResult->fetch_assoc()) {
        $recentUsers[] = [
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'role' => (string) ($row['role'] ?? 'user'),
            'createdAt' => (string) ($row['created_at'] ?? ''),
        ];
    }
}

$recentCoins = [];
$recentResult = $hasCoins && $hasCoinCategories
    ? $conn->query("SELECT k.id, k.name, k.country, k.year_label, k.estimated_value, k.is_active, c.name AS category_name
        FROM coins k
        INNER JOIN coin_categories c ON c.id = k.category_id
        ORDER BY k.id DESC
        LIMIT 8")
    : false;

if ($recentResult) {
    while ($row = $recentResult->fetch_assoc()) {
        $recentCoins[] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'country' => (string) ($row['country'] ?? ''),
            'year' => (string) ($row['year_label'] ?? ''),
            'value' => (string) ($row['estimated_value'] ?? ''),
            'category' => (string) ($row['category_name'] ?? ''),
            'isActive' => (int) ($row['is_active'] ?? 0) === 1,
        ];
    }
}

$importSync = [
    'sourceFiles' => 0,
    'totalImportedRows' => 0,
    'lastImportedAt' => null,
];

if ($hasCoinImports) {
    $importResult = $conn->query("SELECT COUNT(*) AS source_files, SUM(imported_rows) AS imported_rows, MAX(last_imported_at) AS last_imported_at FROM coin_source_imports");
    if ($importResult && ($row = $importResult->fetch_assoc())) {
        $importSync = [
            'sourceFiles' => (int) ($row['source_files'] ?? 0),
            'totalImportedRows' => (int) ($row['imported_rows'] ?? 0),
            'lastImportedAt' => $row['last_imported_at'] ?: null,
        ];
    }
}

dashboard_json_response([
    'ok' => true,
    'overview' => $overview,
    'topCategories' => $topCategories,
    'materialMix' => $materialMix,
    'latestEntriesTrend' => $latestEntriesTrend,
    'contactSummary' => $contactSummary,
    'userSummary' => $userSummary,
    'importSync' => $importSync,
    'recentUsers' => $recentUsers,
    'recentCoins' => $recentCoins,
    'generatedAt' => date('c'),
]);
