<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    $user_id = intval($_POST['user_id'] ?? 0);
    if ($user_id === $_SESSION['user_id'] && in_array($action, ['ban','delete'])) {
        $err = "You cannot ban or delete yourself.";
    } elseif ($action === 'ban' && $user_id) {
        $db->execute("UPDATE users SET is_active=0 WHERE id=?", [$user_id]);
        $msg = 'User banned.';
    } elseif ($action === 'unban' && $user_id) {
        $db->execute("UPDATE users SET is_active=1 WHERE id=?", [$user_id]);
        $msg = 'User unbanned.';
    } elseif ($action === 'setrole' && $user_id) {
        $role = in_array($_POST['role'] ?? '', ['user','moderator','admin']) ? $_POST['role'] : 'user';
        $db->execute("UPDATE users SET role=? WHERE id=?", [$role, $user_id]);
        $msg = "User role updated to $role.";
    } elseif ($action === 'delete' && $user_id) {
        $db->execute("DELETE FROM users WHERE id=?", [$user_id]);
        $msg = 'User deleted.';
    }
}

$search = sanitize($_GET['s'] ?? '');
$role_filter = in_array($_GET['role'] ?? '', ['user','moderator','admin']) ? $_GET['role'] : '';
$status_filter = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where = '1=1';
$params = [];
if ($search) { $where .= " AND (username LIKE ? OR email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($role_filter) { $where .= " AND role=?"; $params[] = $role_filter; }
if ($status_filter === 'banned') { $where .= " AND is_active=0"; }
elseif ($status_filter === 'active') { $where .= " AND is_active=1"; }

$total = $db->fetchOne("SELECT COUNT(*) as cnt FROM users WHERE $where", $params)['cnt'];
$total_pages = ceil($total / $limit);

$users = $db->fetchAll(
    "SELECT u.*, 
            (SELECT COUNT(*) FROM posts WHERE user_id=u.id AND status='published') as post_count,
            (SELECT COUNT(*) FROM comments WHERE user_id=u.id) as comment_count
     FROM users u WHERE $where ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset",
    $params
);

$csrf_token = generateCsrf();
include 'header-admin.php';
?>

<div class="admin-page-header">
  <h1>👥 Manage Users</h1>
  <div><?= number_format($total) ?> users</div>
</div>

<?php if (isset($msg)): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if (isset($err)): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- Filters -->
<div class="admin-filters">
  <form method="GET" class="filter-form">
    <input type="text" name="s" value="<?= htmlspecialchars($search) ?>" placeholder="Search username or email...">
    <select name="role">
      <option value="">All Roles</option>
      <option value="user" <?= $role_filter==='user'?'selected':'' ?>>User</option>
      <option value="moderator" <?= $role_filter==='moderator'?'selected':'' ?>>Moderator</option>
      <option value="admin" <?= $role_filter==='admin'?'selected':'' ?>>Admin</option>
    </select>
    <select name="status">
      <option value="">All Status</option>
      <option value="active" <?= $status_filter==='active'?'selected':'' ?>>Active</option>
      <option value="banned" <?= $status_filter==='banned'?'selected':'' ?>>Banned</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="/admin/users.php" class="btn btn-outline btn-sm">Reset</a>
  </form>
</div>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr>
        <th>#</th>
        <th>User</th>
        <th>Email</th>
        <th>Role</th>
        <th>Status</th>
        <th>Activity</th>
        <th>Joined</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <tr class="<?= !$u['is_active'] ? 'row-banned' : '' ?>">
        <td><?= $u['id'] ?></td>
        <td>
          <div class="user-cell">
            <img src="<?= $u['avatar'] ? '/uploads/avatars/'.htmlspecialchars($u['avatar']) : '/assets/images/default-avatar.svg' ?>"
                 alt="" class="avatar-xs">
            <a href="/profile/<?= htmlspecialchars($u['username']) ?>" target="_blank"><?= htmlspecialchars($u['username']) ?></a>
          </div>
        </td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td>
          <!-- Change Role Form -->
          <form method="POST" style="display:inline-flex;gap:.25rem">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="action" value="setrole">
            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
            <select name="role" class="role-select" onchange="this.form.submit()">
              <option value="user" <?= $u['role']==='user'?'selected':'' ?>>User</option>
              <option value="moderator" <?= $u['role']==='moderator'?'selected':'' ?>>Mod</option>
              <option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>Admin</option>
            </select>
          </form>
        </td>
        <td>
          <span class="status-badge <?= $u['is_active'] ? 'status-published' : 'status-rejected' ?>">
            <?= $u['is_active'] ? 'Active' : 'Banned' ?>
          </span>
        </td>
        <td class="stats-cell">
          ⭐<?= number_format($u['reputation']) ?> · 📝<?= $u['post_count'] ?> · 💬<?= $u['comment_count'] ?>
        </td>
        <td class="date-cell"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
        <td>
          <div class="action-btns">
            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
            <form method="POST" style="display:inline">
              <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
              <input type="hidden" name="action" value="<?= $u['is_active'] ? 'ban' : 'unban' ?>">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <button type="submit" class="btn-action <?= $u['is_active'] ? 'delete' : 'approve' ?>"
                      title="<?= $u['is_active'] ? 'Ban' : 'Unban' ?>"
                      onclick="return confirm('<?= $u['is_active'] ? 'Ban' : 'Unban' ?> this user?')">
                <?= $u['is_active'] ? '🚫' : '✅' ?>
              </button>
            </form>
            <form method="POST" style="display:inline">
              <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <button type="submit" class="btn-action delete" title="Delete" onclick="return confirm('Permanently delete this user and all their content?')">🗑️</button>
            </form>
            <?php else: ?>
            <span style="font-size:.8rem;color:var(--text-muted)">You</span>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($users)): ?>
      <tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--text-muted)">No users found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($total_pages > 1): ?>
<div class="admin-pagination">
  <?php for ($i = 1; $i <= $total_pages; $i++): ?>
  <a href="?page=<?= $i ?><?= $search?'&s='.$search:'' ?>"
     class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<style>
.row-banned { opacity: .6; background: #ef444408; }
.user-cell { display: flex; align-items: center; gap: .5rem; }
.role-select { padding: .25rem .4rem; border-radius: 6px; border: 1px solid var(--border); background: var(--bg); color: var(--text); font-size: .8rem; cursor: pointer; }
</style>

<?php include 'footer-admin.php'; ?>
