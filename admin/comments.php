<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf($_POST['csrf_token'] ?? '')) {
    $action     = $_POST['action'] ?? '';
    $comment_id = intval($_POST['comment_id'] ?? 0);
    if ($action === 'approve' && $comment_id) {
        $db->execute("UPDATE comments SET status='approved' WHERE id=?", [$comment_id]);
        $msg = 'Comment approved.';
    } elseif ($action === 'reject' && $comment_id) {
        $db->execute("UPDATE comments SET status='rejected' WHERE id=?", [$comment_id]);
        $msg = 'Comment rejected.';
    } elseif ($action === 'delete' && $comment_id) {
        $db->execute("DELETE FROM comments WHERE id=?", [$comment_id]);
        $msg = 'Comment deleted.';
    }
}

$status_filter = in_array($_GET['status'] ?? '', ['approved','pending','rejected']) ? $_GET['status'] : '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

$where = '1=1';
$params = [];
if ($status_filter) { $where .= " AND c.status=?"; $params[] = $status_filter; }

$total = $db->fetchOne("SELECT COUNT(*) as cnt FROM comments c WHERE $where", $params)['cnt'];
$total_pages = ceil($total / $limit);

$comments = $db->fetchAll(
    "SELECT c.*, u.username, p.title as post_title, p.slug as post_slug
     FROM comments c JOIN users u ON c.user_id=u.id JOIN posts p ON c.post_id=p.id
     WHERE $where ORDER BY c.created_at DESC LIMIT $limit OFFSET $offset",
    $params
);

$csrf_token = generateCsrf();
include 'header-admin.php';
?>

<div class="admin-page-header">
  <h1>💬 Comments</h1>
  <div><?= number_format($total) ?> total</div>
</div>

<?php if (isset($msg)): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div class="admin-filters">
  <div class="filter-form">
    <a href="?status=" class="filter-pill <?= !$status_filter?'active':'' ?>">All</a>
    <a href="?status=pending" class="filter-pill <?= $status_filter==='pending'?'active':'' ?>">Pending</a>
    <a href="?status=approved" class="filter-pill <?= $status_filter==='approved'?'active':'' ?>">Approved</a>
    <a href="?status=rejected" class="filter-pill <?= $status_filter==='rejected'?'active':'' ?>">Rejected</a>
  </div>
</div>

<div class="comments-admin-list">
  <?php foreach ($comments as $c): ?>
  <div class="comment-admin-item">
    <div class="comment-admin-header">
      <strong><?= htmlspecialchars($c['username']) ?></strong>
      <span>on <a href="/post/<?= htmlspecialchars($c['post_slug']) ?>" target="_blank"><?= htmlspecialchars(substr($c['post_title'], 0, 60)) ?></a></span>
      <span class="status-badge status-<?= $c['status'] === 'approved' ? 'published' : ($c['status'] === 'pending' ? 'pending' : 'rejected') ?>"><?= ucfirst($c['status']) ?></span>
      <time><?= timeAgo($c['created_at']) ?></time>
    </div>
    <p class="comment-admin-text"><?= htmlspecialchars($c['content']) ?></p>
    <div class="comment-admin-actions">
      <?php if ($c['status'] !== 'approved'): ?>
      <form method="POST" style="display:inline">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        <input type="hidden" name="action" value="approve">
        <input type="hidden" name="comment_id" value="<?= $c['id'] ?>">
        <button type="submit" class="btn btn-sm" style="background:#22c55e20;color:#22c55e;border:1px solid #22c55e40">✅ Approve</button>
      </form>
      <?php endif; ?>
      <?php if ($c['status'] !== 'rejected'): ?>
      <form method="POST" style="display:inline">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        <input type="hidden" name="action" value="reject">
        <input type="hidden" name="comment_id" value="<?= $c['id'] ?>">
        <button type="submit" class="btn btn-sm" style="background:#f59e0b20;color:#f59e0b;border:1px solid #f59e0b40">⚠️ Reject</button>
      </form>
      <?php endif; ?>
      <form method="POST" style="display:inline">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="comment_id" value="<?= $c['id'] ?>">
        <button type="submit" class="btn btn-sm" style="background:#ef444420;color:#ef4444;border:1px solid #ef444440" onclick="return confirm('Delete?')">🗑️ Delete</button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($comments)): ?><p style="text-align:center;padding:2rem;color:var(--text-muted)">No comments found.</p><?php endif; ?>
</div>

<?php if ($total_pages > 1): ?>
<div class="admin-pagination">
  <?php for ($i=1;$i<=$total_pages;$i++): ?>
  <a href="?status=<?= $status_filter ?>&page=<?= $i ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<style>
.comments-admin-list { display: flex; flex-direction: column; gap: .75rem; }
.comment-admin-item { background: var(--bg-card); border: 1px solid var(--border); border-radius: 10px; padding: 1rem 1.25rem; }
.comment-admin-header { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; margin-bottom: .5rem; font-size: .88rem; color: var(--text-muted); }
.comment-admin-header strong { color: var(--text); }
.comment-admin-header a { color: var(--accent); text-decoration: none; }
.comment-admin-text { color: var(--text); margin: 0 0 .75rem; font-size: .9rem; line-height: 1.6; }
.comment-admin-actions { display: flex; gap: .5rem; flex-wrap: wrap; }
</style>

<?php include 'footer-admin.php'; ?>
