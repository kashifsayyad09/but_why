<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

$db = Database::getInstance();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    $post_id = intval($_POST['post_id'] ?? 0);

    if ($action === 'approve' && $post_id) {
        $db->execute("UPDATE posts SET status='published' WHERE id=?", [$post_id]);
        $msg = 'Post approved.';
    } elseif ($action === 'reject' && $post_id) {
        $db->execute("UPDATE posts SET status='rejected' WHERE id=?", [$post_id]);
        $msg = 'Post rejected.';
    } elseif ($action === 'verify' && $post_id) {
        $db->execute("UPDATE posts SET is_verified=1 WHERE id=?", [$post_id]);
        $msg = 'Post verified.';
    } elseif ($action === 'unverify' && $post_id) {
        $db->execute("UPDATE posts SET is_verified=0 WHERE id=?", [$post_id]);
        $msg = 'Verification removed.';
    } elseif ($action === 'delete' && $post_id) {
        $db->execute("DELETE FROM posts WHERE id=?", [$post_id]);
        $msg = 'Post deleted.';
    } elseif ($action === 'bulk' && !empty($_POST['post_ids'])) {
        $ids = array_map('intval', (array)$_POST['post_ids']);
        $bulk_action = $_POST['bulk_action'] ?? '';
        if ($bulk_action === 'delete') {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $db->execute("DELETE FROM posts WHERE id IN ($placeholders)", $ids);
            $msg = count($ids) . ' posts deleted.';
        } elseif ($bulk_action === 'approve') {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $db->execute("UPDATE posts SET status='published' WHERE id IN ($placeholders)", $ids);
            $msg = count($ids) . ' posts approved.';
        }
    }
}

$search = sanitize($_GET['s'] ?? '');
$status_filter = in_array($_GET['status'] ?? '', ['published','pending','rejected']) ? $_GET['status'] : '';
$cat_filter = intval($_GET['cat'] ?? 0);
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where = '1=1';
$params = [];
if ($search) { $where .= " AND (p.title LIKE ? OR u.username LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($status_filter) { $where .= " AND p.status=?"; $params[] = $status_filter; }
if ($cat_filter) { $where .= " AND p.category_id=?"; $params[] = $cat_filter; }

$total = $db->fetchOne("SELECT COUNT(*) as cnt FROM posts p JOIN users u ON p.user_id=u.id WHERE $where", $params)['cnt'];
$total_pages = ceil($total / $limit);

$posts = $db->fetchAll(
    "SELECT p.*, u.username, c.name as cat_name,
            (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='up') as upvotes,
            (SELECT COUNT(*) FROM comments WHERE post_id=p.id) as comment_count
     FROM posts p JOIN users u ON p.user_id=u.id JOIN categories c ON p.category_id=c.id
     WHERE $where ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset",
    $params
);

$categories = $db->fetchAll("SELECT id, name FROM categories ORDER BY name");
$csrf_token = generateCsrf();
include 'header-admin.php';
?>

<div class="admin-page-header">
  <h1>📝 Manage Posts</h1>
  <div><?= number_format($total) ?> total posts</div>
</div>

<?php if (isset($msg)): ?>
<div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Filters -->
<div class="admin-filters">
  <form method="GET" class="filter-form">
    <input type="text" name="s" value="<?= htmlspecialchars($search) ?>" placeholder="Search posts or authors...">
    <select name="status">
      <option value="">All Status</option>
      <option value="published" <?= $status_filter==='published'?'selected':'' ?>>Published</option>
      <option value="pending" <?= $status_filter==='pending'?'selected':'' ?>>Pending</option>
      <option value="rejected" <?= $status_filter==='rejected'?'selected':'' ?>>Rejected</option>
    </select>
    <select name="cat">
      <option value="">All Categories</option>
      <?php foreach ($categories as $cat): ?>
      <option value="<?= $cat['id'] ?>" <?= $cat_filter==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="/admin/posts.php" class="btn btn-outline btn-sm">Reset</a>
  </form>
</div>

<!-- Bulk Actions -->
<form method="POST" id="bulk-form">
  <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
  <input type="hidden" name="action" value="bulk">
  <div class="bulk-actions">
    <label><input type="checkbox" id="select-all"> Select All</label>
    <select name="bulk_action">
      <option value="">Bulk Action</option>
      <option value="approve">Approve</option>
      <option value="delete">Delete</option>
    </select>
    <button type="submit" class="btn btn-outline btn-sm" onclick="return confirm('Apply bulk action?')">Apply</button>
  </div>

  <!-- Posts Table -->
  <div class="table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th><input type="checkbox" id="select-all-head"></th>
          <th>Title</th>
          <th>Author</th>
          <th>Category</th>
          <th>Status</th>
          <th>Stats</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($posts as $post): ?>
        <tr>
          <td><input type="checkbox" name="post_ids[]" value="<?= $post['id'] ?>" class="row-check"></td>
          <td>
            <a href="/post/<?= htmlspecialchars($post['slug']) ?>" target="_blank" class="post-link">
              <?= htmlspecialchars(substr($post['title'], 0, 60)) ?>
            </a>
            <?php if ($post['is_verified']): ?><span class="badge-verified">✓</span><?php endif; ?>
          </td>
          <td><a href="/profile/<?= htmlspecialchars($post['username']) ?>" target="_blank"><?= htmlspecialchars($post['username']) ?></a></td>
          <td><span class="cat-pill"><?= htmlspecialchars($post['cat_name']) ?></span></td>
          <td>
            <span class="status-badge status-<?= $post['status'] ?>">
              <?= ucfirst($post['status']) ?>
            </span>
          </td>
          <td class="stats-cell">
            👍<?= $post['upvotes'] ?> · 💬<?= $post['comment_count'] ?> · 👁<?= number_format($post['views']) ?>
          </td>
          <td class="date-cell"><?= date('M j, Y', strtotime($post['created_at'])) ?></td>
          <td>
            <div class="action-btns">
              <a href="/admin/edit-post.php?id=<?= $post['id'] ?>" class="btn-action edit" title="Edit">✏️</a>
              <?php if ($post['status'] !== 'published'): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                <button type="submit" class="btn-action approve" title="Approve">✅</button>
              </form>
              <?php endif; ?>
              <?php if (!$post['is_verified']): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="verify">
                <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                <button type="submit" class="btn-action verify" title="Verify">🏅</button>
              </form>
              <?php else: ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="unverify">
                <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                <button type="submit" class="btn-action" title="Unverify">🚫</button>
              </form>
              <?php endif; ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                <button type="submit" class="btn-action delete" title="Delete" onclick="return confirm('Delete this post?')">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($posts)): ?>
        <tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--text-muted)">No posts found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</form>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="admin-pagination">
  <?php for ($i = 1; $i <= $total_pages; $i++): ?>
  <a href="?page=<?= $i ?><?= $search?'&s='.$search:'' ?><?= $status_filter?'&status='.$status_filter:'' ?>"
     class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<script>
document.getElementById('select-all')?.addEventListener('change', function() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked);
});
document.getElementById('select-all-head')?.addEventListener('change', function() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked);
});
</script>

<?php include 'footer-admin.php'; ?>
