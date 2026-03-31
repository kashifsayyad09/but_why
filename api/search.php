<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: same-origin');
require_once __DIR__ . '/../includes/functions.php';

$q = trim($_GET['q'] ?? '');
$limit = min(10, max(1, (int)($_GET['limit'] ?? 6)));
$tag = trim($_GET['tag'] ?? '');

if (strlen($q) < 2 && !$tag) {
    jsonResponse(['results' => [], 'total' => 0]);
}

try {
    if ($tag) {
        $results = $db->fetchAll("
            SELECT p.title, p.slug, p.views, p.upvotes, p.comment_count,
                   c.name as category, c.icon, c.color
            FROM posts p
            JOIN categories c ON p.category_id = c.id
            JOIN post_tags pt ON p.id = pt.post_id
            JOIN tags t ON pt.tag_id = t.id
            WHERE t.slug = ? AND p.status = 'published'
            ORDER BY p.views DESC
            LIMIT ?
        ", [$tag, $limit]);
    } else {
        $results = $db->fetchAll("
            SELECT p.title, p.slug, p.views, p.upvotes, p.comment_count,
                   c.name as category, c.icon, c.color,
                   MATCH(p.title, p.problem_description, p.solution, p.tags) AGAINST(? IN BOOLEAN MODE) as relevance
            FROM posts p
            JOIN categories c ON p.category_id = c.id
            WHERE MATCH(p.title, p.problem_description, p.solution, p.tags) AGAINST(? IN BOOLEAN MODE)
              AND p.status = 'published'
            ORDER BY relevance DESC, p.views DESC
            LIMIT ?
        ", [$q, $q, $limit]);

        // Fallback LIKE search if no results
        if (empty($results)) {
            $like = "%$q%";
            $results = $db->fetchAll("
                SELECT p.title, p.slug, p.views, p.upvotes, p.comment_count,
                       c.name as category, c.icon, c.color
                FROM posts p
                JOIN categories c ON p.category_id = c.id
                WHERE (p.title LIKE ? OR p.tags LIKE ?)
                  AND p.status = 'published'
                ORDER BY p.views DESC
                LIMIT ?
            ", [$like, $like, $limit]);
        }
    }
    jsonResponse(['results' => $results, 'total' => count($results), 'query' => $q]);
} catch (Exception $e) {
    jsonResponse(['results' => [], 'total' => 0, 'error' => 'Search failed'], 500);
}
