<?php
// set-theme.php API
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/functions.php';

$data = json_decode(file_get_contents('php://input'), true);
$theme = in_array($data['theme'] ?? '', ['light','dark','system']) ? $data['theme'] : 'system';

setcookie('theme', $theme, time() + 31536000, '/');

if (isLoggedIn()) {
    $db->execute("UPDATE users SET theme_preference=? WHERE id=?", [$theme, $_SESSION['user_id']]);
}
echo json_encode(['success' => true, 'theme' => $theme]);
