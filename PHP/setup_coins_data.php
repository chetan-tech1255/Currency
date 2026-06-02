<?php
include 'db.php';
include 'coins_repository.php';

coins_ensure_tables($conn);
coins_seed_categories_if_empty($conn);
$seedSummary = coins_seed_coins_from_json_if_empty($conn);

$catCount = 0;
$coinCount = 0;

$catResult = $conn->query("SELECT COUNT(*) AS c FROM coin_categories");
if ($catResult && ($row = $catResult->fetch_assoc())) {
    $catCount = (int) ($row['c'] ?? 0);
}

$coinResult = $conn->query("SELECT COUNT(*) AS c FROM coins");
if ($coinResult && ($row = $coinResult->fetch_assoc())) {
    $coinCount = (int) ($row['c'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coin Data Setup</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f3f5f7; margin: 0; padding: 24px; }
        .card { max-width: 760px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 24px; box-shadow: 0 8px 24px rgba(0,0,0,0.08); }
        h1 { margin-top: 0; }
        .ok { color: #0f8b3f; }
        .meta { margin: 12px 0; color: #333; }
        a { color: #1f5fbf; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Coin Data Setup Complete</h1>
        <p class="meta">Database tables are ready and JSON data import has been attempted.</p>
        <ul>
            <li class="meta">Categories in DB: <strong><?php echo $catCount; ?></strong></li>
            <li class="meta">Coins in DB: <strong><?php echo $coinCount; ?></strong></li>
            <li class="meta">Inserted this run: <strong><?php echo (int) $seedSummary['inserted']; ?></strong></li>
            <li class="meta">Skipped this run: <strong><?php echo (int) $seedSummary['skipped']; ?></strong></li>
            <li class="meta">Errors this run: <strong><?php echo (int) $seedSummary['errors']; ?></strong></li>
        </ul>
        <p class="ok">Next: open <a href="admin_coins.php">admin_coins.php</a> to manage content from admin panel.</p>
        <p class="meta">Tip: if admin access is blocked, set your user role to <code>admin</code> in the <code>users</code> table.</p>
    </div>
</body>
</html>
