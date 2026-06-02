<?php
/**
 * Mark coins "in review" as having verified images.
 * Usage (dry-run): open in browser or run CLI without `confirm` to see affected rows.
 * To apply changes, call with ?confirm=1 (or run with confirm=1 env in CLI).
 */

require_once __DIR__ . '/db.php';

// Use plain text output for clarity in browser/CLI
header('Content-Type: text/plain; charset=utf-8');

$selectSql = "SELECT id, name, image, image_verified, data_quality FROM coins
    WHERE (image_verified IS NULL OR image_verified = 0)
      AND image IS NOT NULL AND image <> ''
      AND (data_quality IS NULL OR data_quality <> 'draft')
    ORDER BY id ASC";

$res = $conn->query($selectSql);
if (!$res) {
    echo "Query failed: " . $conn->error . "\n";
    exit(1);
}

$rows = [];
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
}

if (!count($rows)) {
    echo "No coins currently in review (no matching rows).\n";
    exit(0);
}

echo "Found " . count($rows) . " coin(s) that would be marked image_verified=1:\n\n";
foreach ($rows as $r) {
    $id = (int) $r['id'];
    $name = $r['name'] ?: '(unnamed)';
    $image = $r['image'] ?: '(no image)';
    echo sprintf("%4d  | %-50s | %s\n", $id, substr($name, 0, 50), $image);
}

// Require explicit confirmation to apply changes
if ((isset($_GET['confirm']) && $_GET['confirm'] === '1') || (PHP_SAPI === 'cli' && in_array('--confirm', $argv))) {
    $ids = array_map(function ($r) { return (int) $r['id']; }, $rows);
    $idList = implode(',', $ids);
    $updateSql = "UPDATE coins SET image_verified = 1 WHERE id IN ($idList)";
    if ($conn->query($updateSql)) {
        echo "\nUpdated " . $conn->affected_rows . " coin(s) to image_verified=1.\n";
    } else {
        echo "\nUpdate failed: " . $conn->error . "\n";
        exit(1);
    }
} else {
    echo "\nDry run only. To apply changes, reload with ?confirm=1 in the URL, or run from CLI with --confirm.\n";
}

// close connection (db.php uses $conn)
if (isset($conn) && $conn) {
    mysqli_close($conn);
}

?>
