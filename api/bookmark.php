<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Login required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if (!validateCsrf($data['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid token']);
    exit;
}

$post_id = intval($data['post_id'] ?? 0);
if (!$post_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid post']);
    exit;
}

$db = Database::getInstance();

$exists = $db->fetchOne(
    "SELECT id FROM bookmarks WHERE post_id=? AND user_id=?",
    [$post_id, $_SESSION['user_id']]
);

if ($exists) {
    $db->execute("DELETE FROM bookmarks WHERE post_id=? AND user_id=?", [$post_id, $_SESSION['user_id']]);
    echo json_encode(['success' => true, 'bookmarked' => false, 'message' => 'Bookmark removed']);
} else {
    $db->insert('bookmarks', ['post_id' => $post_id, 'user_id' => $_SESSION['user_id']]);
    echo json_encode(['success' => true, 'bookmarked' => true, 'message' => 'Bookmarked!']);
}
