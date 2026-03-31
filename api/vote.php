<?php
// vote.php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) jsonResponse(['success' => false, 'message' => 'Please login to vote.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['success' => false], 405);

$data = json_decode(file_get_contents('php://input'), true);
$postId    = isset($data['post_id'])    ? (int)$data['post_id']    : null;
$commentId = isset($data['comment_id']) ? (int)$data['comment_id'] : null;
$voteType  = in_array($data['vote_type'] ?? '', ['up','down']) ? $data['vote_type'] : null;
$userId    = $_SESSION['user_id'];

if (!$voteType || (!$postId && !$commentId)) {
    jsonResponse(['success' => false, 'message' => 'Invalid vote data.'], 400);
}

try {
    if ($postId) {
        $existing = $db->fetchOne("SELECT id, vote_type FROM votes WHERE user_id=? AND post_id=?", [$userId, $postId]);
        if ($existing) {
            if ($existing['vote_type'] === $voteType) {
                // Remove vote
                $db->execute("DELETE FROM votes WHERE user_id=? AND post_id=?", [$userId, $postId]);
                $col = $voteType === 'up' ? 'upvotes' : 'downvotes';
                $db->execute("UPDATE posts SET $col = GREATEST(0, $col - 1) WHERE id=?", [$postId]);
                $count = $db->fetchOne("SELECT $col as c FROM posts WHERE id=?", [$postId])['c'];
                jsonResponse(['success' => true, 'action' => 'removed', 'count' => $count]);
            } else {
                // Switch vote
                $db->execute("UPDATE votes SET vote_type=? WHERE user_id=? AND post_id=?", [$voteType, $userId, $postId]);
                $prevCol = $voteType === 'up' ? 'downvotes' : 'upvotes';
                $newCol  = $voteType === 'up' ? 'upvotes'   : 'downvotes';
                $db->execute("UPDATE posts SET $prevCol=GREATEST(0,$prevCol-1), $newCol=$newCol+1 WHERE id=?", [$postId]);
            }
        } else {
            $db->execute("INSERT INTO votes (user_id, post_id, vote_type) VALUES (?,?,?)", [$userId, $postId, $voteType]);
            $col = $voteType === 'up' ? 'upvotes' : 'downvotes';
            $db->execute("UPDATE posts SET $col=$col+1 WHERE id=?", [$postId]);
        }
        $count = $db->fetchOne("SELECT upvotes FROM posts WHERE id=?", [$postId])['upvotes'];
        jsonResponse(['success' => true, 'action' => 'added', 'count' => $count]);
    }
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Vote failed.'], 500);
}
