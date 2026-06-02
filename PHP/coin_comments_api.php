<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors directly, we'll return them as JSON

$action = $_GET['action'] ?? '';
$coinName = $_GET['coin_name'] ?? '';

if (!$coinName) {
    echo json_encode(['success' => false, 'message' => 'Coin name required']);
    exit;
}

// Create comments table if it doesn't exist (supports threaded replies and soft-delete)
$createTableSQL = "CREATE TABLE IF NOT EXISTS coin_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coin_name VARCHAR(255) NOT NULL,
    parent_id INT DEFAULT NULL,
    user_name VARCHAR(120) DEFAULT 'Anonymous',
    comment_text TEXT NOT NULL,
    rating INT DEFAULT 0,
    is_deleted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_coin_name (coin_name),
    INDEX idx_parent_id (parent_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

// Ensure existing table has required columns (migration without data loss)
$tableExists = false;
$res = $conn->query("SHOW TABLES LIKE 'coin_comments'");
if ($res && $res->num_rows > 0) {
    $tableExists = true;
}

if ($tableExists) {
    $cols = [];
    $colRes = $conn->query("SHOW COLUMNS FROM coin_comments");
    while ($c = $colRes->fetch_assoc()) {
        $cols[$c['Field']] = true;
    }

    $alterStmts = [];
    if (!isset($cols['coin_name'])) {
        $alterStmts[] = "ADD COLUMN coin_name VARCHAR(255) NOT NULL AFTER id";
    }
    if (!isset($cols['parent_id'])) {
        $alterStmts[] = "ADD COLUMN parent_id INT DEFAULT NULL AFTER coin_name";
    }
    if (!isset($cols['is_deleted'])) {
        $alterStmts[] = "ADD COLUMN is_deleted TINYINT(1) DEFAULT 0 AFTER rating";
    }
    if (!isset($cols['created_at'])) {
        $alterStmts[] = "ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER is_deleted";
    }

    if (!empty($alterStmts)) {
        $sql = "ALTER TABLE coin_comments " . implode(', ', $alterStmts);
        if (!$conn->query($sql)) {
            error_log('Migration ALTER error: ' . $conn->error);
        }
    }
} 

// Finally ensure table exists with current schema
if (!$conn->query($createTableSQL)) {
    error_log("Table creation error: " . $conn->error);
}

if ($action === 'get') {
    // Get all non-deleted comments for a coin by name and return a nested tree
    $stmt = $conn->prepare("SELECT id, parent_id, user_name, comment_text, rating, is_deleted, created_at FROM coin_comments WHERE coin_name = ? ORDER BY created_at ASC");

    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param("s", $coinName);

    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Query error: ' . $stmt->error]);
        exit;
    }

    $result = $stmt->get_result();

    $flat = [];
    while ($row = $result->fetch_assoc()) {
        if ((int)$row['is_deleted'] === 1) {
            continue; // skip deleted comments for public view
        }
        $row['created_at'] = date('j M Y, g:i A', strtotime($row['created_at']));
        $row['children'] = [];
        $flat[$row['id']] = $row;
    }

    // Build nested tree
    $tree = [];
    foreach ($flat as $id => &$node) {
        if (!empty($node['parent_id']) && isset($flat[$node['parent_id']])) {
            $flat[$node['parent_id']]['children'][] = &$node;
        } else {
            $tree[] = &$node;
        }
    }

    echo json_encode(['success' => true, 'comments' => $tree]);
    $stmt->close();
    
} elseif ($action === 'post') {
    // Add a new comment
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($input === null) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
        exit;
    }
    
    $commentText = trim($input['comment'] ?? '');
    $rating = intval($input['rating'] ?? 0);
    $parentId = isset($input['parent_id']) && is_numeric($input['parent_id']) ? intval($input['parent_id']) : null;
    
    // Get user name from session or use Anonymous
    $userName = 'Anonymous';
    if (isset($_SESSION['first_name']) && !empty($_SESSION['first_name'])) {
        $userName = $_SESSION['first_name'];
    } elseif (isset($_SESSION['user']) && !empty($_SESSION['user'])) {
        $userName = $_SESSION['user'];
    }
    
    if (empty($commentText)) {
        echo json_encode(['success' => false, 'message' => 'Comment cannot be empty']);
        exit;
    }
    
    if (strlen($commentText) > 2000) {
        echo json_encode(['success' => false, 'message' => 'Comment too long (max 2000 characters)']);
        exit;
    }
    
    // Prepare for database (no need to htmlspecialchars here, let database handle it)
    // Use NULLIF for parent_id so we can pass 0 when no parent is provided
    $stmt = $conn->prepare("INSERT INTO coin_comments (coin_name, parent_id, user_name, comment_text, rating) VALUES (?, NULLIF(?,0), ?, ?, ?)");
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }
    
    $parentForBind = $parentId === null ? 0 : $parentId;
    $stmt->bind_param("sissi", $coinName, $parentForBind, $userName, $commentText, $rating);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Comment added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error adding comment: ' . $stmt->error]);
    }
    
    $stmt->close();

} elseif ($action === 'get_rating') {
    // Get average rating for a coin
    $stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings FROM coin_comments WHERE coin_name = ? AND rating > 0");
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("s", $coinName);
    
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Query error: ' . $stmt->error]);
        exit;
    }
    
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'avg_rating' => round($row['avg_rating'] ?? 0, 1),
        'total_ratings' => $row['total_ratings'] ?? 0
    ]);
    
    $stmt->close();
}

// Admin-only operations: edit, delete, get_all
if ($action === 'edit') {
    // Only admins can edit
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if ($input === null) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
        exit;
    }

    $id = intval($input['id'] ?? 0);
    $text = trim($input['comment'] ?? '');
    $rating = isset($input['rating']) ? intval($input['rating']) : null;

    if ($id <= 0 || $text === '') {
        echo json_encode(['success' => false, 'message' => 'Missing id or text']);
        exit;
    }

    if ($rating === null) {
        $stmt = $conn->prepare("UPDATE coin_comments SET comment_text = ? WHERE id = ?");
        $stmt->bind_param("si", $text, $id);
    } else {
        $stmt = $conn->prepare("UPDATE coin_comments SET comment_text = ?, rating = ? WHERE id = ?");
        $stmt->bind_param("sii", $text, $rating, $id);
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }

    $stmt->close();
    $conn->close();
    exit;
}

if ($action === 'delete') {
    // Only admins can delete (soft delete)
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid id']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE coin_comments SET is_deleted = 1 WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }

    $stmt->close();
    $conn->close();
    exit;
}

// Admin: get all comments across coins (for admin panel)
if ($action === 'get_all') {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $result = $conn->query("SELECT id, coin_name, parent_id, user_name, comment_text, rating, is_deleted, created_at FROM coin_comments ORDER BY created_at DESC");
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $row['created_at'] = date('j M Y, g:i A', strtotime($row['created_at']));
        $rows[] = $row;
    }
    echo json_encode(['success' => true, 'comments' => $rows]);
    $conn->close();
    exit;
}

$conn->close();
?>
