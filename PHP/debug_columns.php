<?php
require_once 'db.php';
header('Content-Type: application/json');
$res = $conn->query("SHOW COLUMNS FROM coin_comments");
if (!$res) {
    echo json_encode(['success'=>false,'error'=>$conn->error]);
    exit;
}
$cols = [];
while ($r = $res->fetch_assoc()) {
    $cols[] = $r;
}
echo json_encode(['success'=>true,'columns'=>$cols]);
?>