<?php
// ============================================================
// TechSolver - Core Helper Functions & Auth
// ============================================================

require_once __DIR__ . '/../config/database.php';

// Session management
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    session_start();
}

$db = Database::getInstance();

// ============================================================
// AUTHENTICATION FUNCTIONS
// ============================================================

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

function isModerator() {
    return isLoggedIn() && in_array($_SESSION['user_role'], ['admin', 'moderator']);
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    global $db;
    return $db->fetchOne("SELECT * FROM users WHERE id = ? AND is_active = 1", [$_SESSION['user_id']]);
}

function requireLogin($redirect = '/techsolver/login.php') {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: " . APP_URL . "/login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: " . APP_URL . "/index.php?error=unauthorized");
        exit;
    }
}

function loginUser($email, $password) {
    global $db;
    $user = $db->fetchOne("SELECT * FROM users WHERE (email = ? OR username = ?) AND is_active = 1", [$email, $email]);
    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email/username or password.'];
    }
    if (!$user['email_verified']) {
        return ['success' => false, 'message' => 'Please verify your email first.'];
    }
    $_SESSION['user_id']       = $user['id'];
    $_SESSION['user_name']     = $user['username'];
    $_SESSION['user_role']     = $user['role'];
    $_SESSION['user_email']    = $user['email'];
    $_SESSION['user_avatar']   = $user['avatar'];
    $_SESSION['user_fullname'] = $user['full_name'];
    $db->execute("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);
    logActivity($user['id'], 'login', 'user', $user['id']);
    return ['success' => true, 'user' => $user];
}

function registerUser($username, $email, $password, $full_name) {
    global $db;
    // Check duplicates
    $existing = $db->fetchOne("SELECT id FROM users WHERE email = ? OR username = ?", [$email, $username]);
    if ($existing) {
        return ['success' => false, 'message' => 'Email or username already exists.'];
    }
    $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $token = bin2hex(random_bytes(32));
    $id = $db->insert(
        "INSERT INTO users (username, email, password, full_name, verification_token, email_verified) VALUES (?, ?, ?, ?, ?, 1)",
        [$username, $email, $hashed, $full_name, $token]
    );
    // Auto-login after register (email_verified=1 for simplicity; set to 0 + send email in production)
    $_SESSION['user_id']       = $id;
    $_SESSION['user_name']     = $username;
    $_SESSION['user_role']     = 'user';
    $_SESSION['user_email']    = $email;
    $_SESSION['user_avatar']   = null;
    $_SESSION['user_fullname'] = $full_name;
    return ['success' => true, 'user_id' => $id];
}

function logoutUser() {
    if (isLoggedIn()) logActivity($_SESSION['user_id'], 'logout', 'user', $_SESSION['user_id']);
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

// ============================================================
// UTILITY FUNCTIONS
// ============================================================

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function slugify($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff/60) . 'm ago';
    if ($diff < 86400) return floor($diff/3600) . 'h ago';
    if ($diff < 604800) return floor($diff/86400) . 'd ago';
    return date('M j, Y', $time);
}

function formatNumber($num) {
    if ($num >= 1000000) return round($num/1000000, 1) . 'M';
    if ($num >= 1000) return round($num/1000, 1) . 'K';
    return $num;
}

function generateCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function logActivity($userId, $action, $targetType = null, $targetId = null, $details = null) {
    global $db;
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    try {
        $db->execute(
            "INSERT INTO activity_log (user_id, action, target_type, target_id, details, ip_address, user_agent) VALUES (?,?,?,?,?,?,?)",
            [$userId, $action, $targetType, $targetId, $details, $ip, $ua]
        );
    } catch (Exception $e) {}
}

function getSetting($key, $default = '') {
    global $db;
    $row = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", [$key]);
    return $row ? $row['setting_value'] : $default;
}

function getCategories() {
    global $db;
    return $db->fetchAll("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC");
}

function getUserTheme() {
    if (isset($_COOKIE['theme'])) return $_COOKIE['theme'];
    if (isLoggedIn()) {
        global $db;
        $u = $db->fetchOne("SELECT theme_preference FROM users WHERE id = ?", [$_SESSION['user_id']]);
        return $u['theme_preference'] ?? 'system';
    }
    return 'system';
}

function excerpt($text, $len = 150) {
    $text = strip_tags($text);
    return strlen($text) > $len ? substr($text, 0, $len) . '…' : $text;
}

function uploadFile($file, $folder = 'general') {
    $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
    if (!in_array($file['type'], $allowed)) return ['success'=>false,'message'=>'Invalid file type.'];
    if ($file['size'] > MAX_FILE_SIZE) return ['success'=>false,'message'=>'File too large (max 5MB).'];
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = uniqid('img_', true) . '.' . $ext;
    $path = UPLOAD_PATH . $folder . '/' . $name;
    if (!is_dir(UPLOAD_PATH . $folder)) mkdir(UPLOAD_PATH . $folder, 0755, true);
    if (move_uploaded_file($file['tmp_name'], $path)) {
        return ['success'=>true,'path'=>'uploads/'.$folder.'/'.$name];
    }
    return ['success'=>false,'message'=>'Upload failed.'];
}

function getUnreadNotifications($userId) {
    global $db;
    return $db->fetchAll("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 10", [$userId]);
}

function getDifficultyBadge($difficulty) {
    $map = ['beginner'=>'badge-success','intermediate'=>'badge-warning','advanced'=>'badge-danger'];
    return $map[$difficulty] ?? 'badge-secondary';
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
?>
