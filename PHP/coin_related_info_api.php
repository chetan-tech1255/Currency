<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

include 'db.php';
include 'coins_repository.php';

coins_ensure_tables($conn);
coins_seed_categories_if_empty($conn);
coins_seed_coins_from_json_if_empty($conn);

function related_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    related_json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$name = trim((string) ($_GET['name'] ?? ''));
$country = trim((string) ($_GET['country'] ?? ''));

$coin = null;

if ($id > 0) {
    $stmt = $conn->prepare('SELECT id, name, period, country, origin, material, year_label, estimated_value, description, significance FROM coins WHERE id = ? AND is_active = 1 LIMIT 1');
    if (!$stmt) {
        related_json_response(['ok' => false, 'message' => 'Failed to prepare coin detail query'], 500);
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        $coin = $res->fetch_assoc() ?: null;
    }
    $stmt->close();
}

if (!$coin && $name !== '') {
    $stmt = $conn->prepare('SELECT id, name, period, country, origin, material, year_label, estimated_value, description, significance FROM coins WHERE is_active = 1 AND name = ? AND (? = "" OR country = ?) LIMIT 1');
    if (!$stmt) {
        related_json_response(['ok' => false, 'message' => 'Failed to prepare coin search query'], 500);
    }

    $stmt->bind_param('sss', $name, $country, $country);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        $coin = $res->fetch_assoc() ?: null;
    }
    $stmt->close();
}

if (!$coin) {
    related_json_response(['ok' => false, 'message' => 'Coin not found'], 404);
}

$coinId = (int) ($coin['id'] ?? 0);
$coinCountry = trim((string) ($coin['country'] ?? ''));
$coinMaterial = trim((string) ($coin['material'] ?? ''));
$coinPeriod = trim((string) ($coin['period'] ?? ''));

$relatedStmt = $conn->prepare('SELECT id, name, country, material, period, year_label FROM coins WHERE is_active = 1 AND id <> ? AND (country = ? OR material = ? OR period = ?) ORDER BY name ASC LIMIT 8');
if (!$relatedStmt) {
    related_json_response(['ok' => false, 'message' => 'Failed to prepare related query'], 500);
}

$relatedStmt->bind_param('isss', $coinId, $coinCountry, $coinMaterial, $coinPeriod);
$relatedStmt->execute();
$relatedRes = $relatedStmt->get_result();
$related = [];
if ($relatedRes) {
    while ($row = $relatedRes->fetch_assoc()) {
        $related[] = [
            'id' => (int) ($row['id'] ?? 0),
            'name' => trim((string) ($row['name'] ?? '')),
            'country' => trim((string) ($row['country'] ?? '')),
            'material' => trim((string) ($row['material'] ?? '')),
            'period' => trim((string) ($row['period'] ?? '')),
            'year' => trim((string) ($row['year_label'] ?? '')),
        ];
    }
}
$relatedStmt->close();

related_json_response([
    'ok' => true,
    'selected' => [
        'id' => (int) ($coin['id'] ?? 0),
        'name' => trim((string) ($coin['name'] ?? '')),
        'period' => trim((string) ($coin['period'] ?? '')),
        'country' => trim((string) ($coin['country'] ?? '')),
        'origin' => trim((string) ($coin['origin'] ?? '')),
        'material' => trim((string) ($coin['material'] ?? '')),
        'year' => trim((string) ($coin['year_label'] ?? '')),
        'value' => trim((string) ($coin['estimated_value'] ?? '')),
        'description' => trim((string) ($coin['description'] ?? '')),
        'significance' => trim((string) ($coin['significance'] ?? '')),
    ],
    'related' => $related,
]);
