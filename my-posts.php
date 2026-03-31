<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$db = Database::getInstance();
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;
$status_filter = in_array($_GET['status'] ?? '', ['published','pending','rejected']) ? $_GET['status'] : '';

$where = "p.user_id=?";
$params = [$_SESSION['user_id']];
if ($status_filter) { $where .= " AND p.status=?"; $params[] = $status_filter; }

$total = $db->fetchOne("SELECT COUNT(*) as c FROM posts p WHERE $where", $params)['c'];
$total_pages = ceil($total / $limit);

$posts = $db->fetchAll(
    "SELECT p.*, c.name as cat_name, c.icon as cat_icon, c.color as cat_color,
            (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='up') as upvotes,
            (SELECT COUNT(*) FROM comments WHERE post_id=p.id AND status='approved') as comment_count
     FROM posts p JOIN categories c ON p.category_id=c.id
     WHERE $where ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset",
    $params
);

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf($_POST['csrf_token'] ?? '')) {
    $del_id = intval($_POST['delete_id'] ?? 0);
    if ($del_id) {
        $db->execute("DELETE FROM posts WHERE id=? AND user_id=?", [$del_id, $_SESSION['user_id']]);
        header('Location: /my-posts.php');
        exit;
    }
}

$csrf_token = generateCsrf();
$page_title = 'My Solutions | TechSolver';
include 'includes/header.php';
?>

<div class="my-posts-page">
  <div class="container">
    <div class="page-header-row">
      <h1>📝 My Solutions</h1>
      <a href="/post-problem.php" class="btn btn-primary">+ Share New Solution</a>
    </div>

    <div class="filter-tabs">
      <a href="?status=" class="filter-pill <?= !$status_filter?'active':'' ?>">All (<?= $total ?>)</a>
      <?php
      $counts = [];
      foreach (['published','pending','rejected'] as $s) {
          $counts[$s] = $db->fetchOne("SELECT COUNT(*) as c FROM posts WHERE user_id=? AND status=?", [$_SESSION['user_id'], $s])['c'];
      }
      ?>
      <a href="?status=published" class="filter-pill <?= $status_filter==='published'?'active':'' ?>">Published (<?= $counts['published'] ?>)</a>
      <a href="?status=pending" class="filter-pill <?= $status_filter==='pending'?'active':'' ?>">Pending (<?= $counts['pending'] ?>)</a>
      <a href="?status=rejected" class="filter-pill <?= $status_filter==='rejected'?'active':'' ?>">Rejected (<?= $counts['rejected'] ?>)</a>
    </div>

    <?php if ($posts): ?>
    <div class="my-posts-list">
      <?php foreach ($posts as $post): ?>
      <div class="my-post-item">
        <div class="mpi-left">
          <?php if ($post['thumbnail']): ?>
          <a href="/post/<?= htmlspecialchars($post['slug']) ?>">
            <img src="/uploads/thumbnails/<?= htmlspecialchars($post['thumbnail']) ?>" alt="" class="mpi-thumb">
          </a>
          <?php endif; ?>
          <div class="mpi-info">
            <div class="mpi-meta">
              <span style="color:<?= htmlspecialchars($post['cat_color']) ?>"><?= htmlspecialchars($post['cat_icon']) ?> <?= htmlspecialchars($post['cat_name']) ?></span>
              <span class="status-badge status-<?= $post['status'] === 'published' ? 'published' : ($post['status'] === 'pending' ? 'pending' : 'rejected') ?>">
                <?= ucfirst($post['status']) ?>
              </span>
              <span class="difficulty-badge difficulty-<?= $post['difficulty'] ?>"><?= ucfirst($post['difficulty']) ?></span>
            </div>
            <h3><a href="/post/<?= htmlspecialchars($post['slug']) ?>"><?= htmlspecialchars($post['title']) ?></a></h3>
            <div class="mpi-stats">
              <span>👁 <?= number_format($post['views']) ?></span>
              <span>👍 <?= $post['upvotes'] ?></span>
              <span>💬 <?= $post['comment_count'] ?></span>
              <span>📅 <?= timeAgo($post['created_at']) ?></span>
            </div>
          </div>
        </div>
        <div class="mpi-actions">
          <a href="/admin/edit-post.php?id=<?= $post['id'] ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
          <form method="POST" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="delete_id" value="<?= $post['id'] ?>">
            <button type="submit" class="btn btn-sm" style="background:#ef444420;color:#ef4444;border:1px solid #ef444440" onclick="return confirm('Delete this post?')">🗑️</button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if ($total_pages > 1): ?>
    <div class="pagination">
      <?php for ($i=1;$i<=$total_pages;$i++): ?>
      <a href="?status=<?= $status_filter ?>&page=<?= $i ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <div class="empty-state">
      <div style="font-size:3rem;margin-bottom:1rem">📝</div>
      <h3>No solutions yet</h3>
      <p>Share your first solved problem with the community!</p>
      <a href="/post-problem.php" class="btn btn-primary">Share Your First Solution</a>
    </div>
    <?php endif; ?>
  </div>
</div>

<style>
.my-posts-page { padding: 2rem 0 4rem; }
.page-header-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
.page-header-row h1 { font-size: 1.8rem; font-weight: 800; color: var(--text); margin: 0; }
.filter-tabs { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
.my-posts-list { display: flex; flex-direction: column; gap: 1rem; }
.my-post-item { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; transition: border-color .2s; }
.my-post-item:hover { border-color: var(--accent); }
.mpi-left { display: flex; gap: 1rem; align-items: center; flex: 1; min-width: 0; }
.mpi-thumb { width: 80px; height: 60px; border-radius: 8px; object-fit: cover; flex-shrink: 0; }
.mpi-info { min-width: 0; }
.mpi-meta { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: .4rem; font-size: .82rem; align-items: center; }
.mpi-info h3 { font-size: 1rem; font-weight: 700; margin: 0 0 .4rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.mpi-info h3 a { color: var(--text); text-decoration: none; }
.mpi-info h3 a:hover { color: var(--accent); }
.mpi-stats { display: flex; gap: .75rem; font-size: .82rem; color: var(--text-muted); flex-wrap: wrap; }
.mpi-actions { display: flex; gap: .5rem; flex-shrink: 0; }
.pagination { display: flex; gap: .5rem; justify-content: center; margin-top: 2rem; }
.page-btn { padding: .5rem 1rem; border-radius: 8px; background: var(--bg-card); border: 1px solid var(--border); color: var(--text); text-decoration: none; font-size: .9rem; transition: all .2s; }
.page-btn:hover, .page-btn.active { background: var(--accent); color: #fff; border-color: var(--accent); }
.empty-state { text-align: center; padding: 4rem 2rem; color: var(--text-muted); }
.empty-state h3 { color: var(--text); margin-bottom: .5rem; }
</style>

<?php include 'includes/footer.php'; ?>
