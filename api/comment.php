<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Login required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = $data['action'] ?? 'add';

if (!validateCsrf($data['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid token']);
    exit;
}

$db = Database::getInstance();

if ($action === 'add') {
    $post_id   = intval($data['post_id'] ?? 0);
    $content   = sanitize($data['content'] ?? '');
    $parent_id = intval($data['parent_id'] ?? 0) ?: null;

    if (!$post_id || strlen($content) < 10) {
        echo json_encode(['success' => false, 'message' => 'Comment must be at least 10 characters.']);
        exit;
    }

    $id = $db->insert('comments', [
        'post_id'   => $post_id,
        'user_id'   => $_SESSION['user_id'],
        'parent_id' => $parent_id,
        'content'   => $content,
        'status'    => 'approved'
    ]);

    echo json_encode([
        'success'  => true,
        'id'       => $id,
        'username' => $_SESSION['user_name'],
        'content'  => htmlspecialchars($content),
        'message'  => 'Comment posted!'
    ]);

} elseif ($action === 'delete') {
    $comment_id = intval($data['comment_id'] ?? 0);
    $comment = $db->fetchOne("SELECT user_id FROM comments WHERE id=?", [$comment_id]);

    if (!$comment || ($comment['user_id'] !== $_SESSION['user_id'] && !isAdmin())) {
        echo json_encode(['success' => false, 'message' => 'Not authorized']);
        exit;
    }

    $db->execute("DELETE FROM comments WHERE id=?", [$comment_id]);
    echo json_encode(['success' => true, 'message' => 'Comment deleted']);
} else {
    echo json_encode(['success' => false, 'message' => 'Unknown action']);
}
