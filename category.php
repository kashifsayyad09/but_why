<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$slug = sanitize($_GET['slug'] ?? '');
if (!$slug) { header('Location: /'); exit; }

$db = Database::getInstance();
$category = $db->fetchOne("SELECT * FROM categories WHERE slug=? AND is_active=1", [$slug]);
if (!$category) { header('HTTP/1.0 404 Not Found'); include '404.php'; exit; }

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;
$sort = in_array($_GET['sort'] ?? '', ['latest','popular','most-voted']) ? $_GET['sort'] : 'latest';
$difficulty = in_array($_GET['difficulty'] ?? '', ['beginner','intermediate','advanced']) ? $_GET['difficulty'] : '';

$order = match($sort) {
    'popular'    => 'p.views DESC',
    'most-voted' => 'upvotes DESC',
    default      => 'p.created_at DESC',
};

$where = "p.category_id=? AND p.status='published'";
$params = [$category['id']];
if ($difficulty) { $where .= " AND p.difficulty=?"; $params[] = $difficulty; }

$total = $db->fetchOne("SELECT COUNT(*) as cnt FROM posts p WHERE $where", $params)['cnt'];
$total_pages = ceil($total / $limit);

$posts = $db->fetchAll(
    "SELECT p.*, u.username, u.avatar,
            (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='up') as upvotes,
            (SELECT COUNT(*) FROM comments WHERE post_id=p.id AND status='approved') as comment_count
     FROM posts p JOIN users u ON p.user_id=u.id
     WHERE $where
     ORDER BY $order
     LIMIT $limit OFFSET $offset",
    $params
);

$page_title = htmlspecialchars($category['name']) . ' Issues | TechSolver';
include 'includes/header.php';
?>

<div class="category-page">
  <div class="container">

    <!-- Category Hero -->
    <div class="category-hero" style="--cat-color:<?= htmlspecialchars($category['color']) ?>">
      <div class="cat-hero-icon"><?= htmlspecialchars($category['icon']) ?></div>
      <div class="cat-hero-content">
        <h1><?= htmlspecialchars($category['name']) ?></h1>
        <p><?= htmlspecialchars($category['description'] ?? 'Browse all '.$category['name'].' issues and solutions shared by the community.') ?></p>
        <div class="cat-hero-stats">
          <span>📝 <?= number_format($total) ?> Solutions</span>
          <span>·</span>
          <span>🌐 Community Driven</span>
        </div>
      </div>
      <?php if (isLoggedIn()): ?>
      <a href="/post-problem.php?cat=<?= urlencode($category['slug']) ?>" class="btn btn-primary">+ Share Your Solution</a>
      <?php endif; ?>
    </div>

    <!-- Filters -->
    <div class="filter-bar">
      <div class="filter-group">
        <label>Sort by:</label>
        <?php foreach (['latest'=>'Latest','popular'=>'Most Viewed','most-voted'=>'Most Voted'] as $val=>$label): ?>
        <a href="?sort=<?= $val ?><?= $difficulty ? '&difficulty='.$difficulty : '' ?>"
           class="filter-pill <?= $sort===$val ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
      </div>
      <div class="filter-group">
        <label>Difficulty:</label>
        <a href="?sort=<?= $sort ?>" class="filter-pill <?= !$difficulty ? 'active' : '' ?>">All</a>
        <?php foreach (['beginner','intermediate','advanced'] as $diff): ?>
        <a href="?sort=<?= $sort ?>&difficulty=<?= $diff ?>"
           class="filter-pill <?= $difficulty===$diff ? 'active' : '' ?>"><?= ucfirst($diff) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="result-count"><?= number_format($total) ?> results</div>
    </div>

    <!-- Posts Grid -->
    <?php if ($posts): ?>
    <div class="posts-grid">
      <?php foreach ($posts as $post): ?>
      <article class="post-card">
        <?php if ($post['thumbnail']): ?>
        <a href="/post/<?= htmlspecialchars($post['slug']) ?>" class="card-thumb">
          <img src="/uploads/thumbnails/<?= htmlspecialchars($post['thumbnail']) ?>" alt="">
        </a>
        <?php endif; ?>
        <div class="card-body">
          <div class="card-meta">
            <span class="difficulty-badge difficulty-<?= $post['difficulty'] ?>"><?= ucfirst($post['difficulty']) ?></span>
            <?php if ($post['is_verified'] = $post['is_verified'] ?? false): ?><span class="verified-mini">✓</span><?php endif; ?>
          </div>
          <h3 class="card-title">
            <a href="/post/<?= htmlspecialchars($post['slug']) ?>"><?= htmlspecialchars($post['title']) ?></a>
          </h3>
          <p class="card-excerpt"><?= htmlspecialchars(substr(strip_tags($post['problem_description']), 0, 120)) ?>...</p>
          <div class="card-footer">
            <div class="card-author">
              <img src="<?= $post['avatar'] ? '/uploads/avatars/'.htmlspecialchars($post['avatar']) : '/assets/images/default-avatar.svg' ?>"
                   alt="" class="avatar-xs">
              <span><?= htmlspecialchars($post['username']) ?></span>
              <span class="dot">·</span>
              <span><?= timeAgo($post['created_at']) ?></span>
            </div>
            <div class="card-stats">
              <span>👍 <?= $post['upvotes'] ?></span>
              <span>💬 <?= $post['comment_count'] ?></span>
              <span>👁 <?= number_format($post['views']) ?></span>
            </div>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
      <a href="?sort=<?= $sort ?>&page=<?= $page-1 ?><?= $difficulty ? '&difficulty='.$difficulty : '' ?>" class="page-btn">← Prev</a>
      <?php endif; ?>
      <?php for ($i = max(1,$page-2); $i <= min($total_pages,$page+2); $i++): ?>
      <a href="?sort=<?= $sort ?>&page=<?= $i ?><?= $difficulty ? '&difficulty='.$difficulty : '' ?>"
         class="page-btn <?= $i===$page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
      <?php if ($page < $total_pages): ?>
      <a href="?sort=<?= $sort ?>&page=<?= $page+1 ?><?= $difficulty ? '&difficulty='.$difficulty : '' ?>" class="page-btn">Next →</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <div class="empty-state">
      <div class="empty-icon"><?= htmlspecialchars($category['icon']) ?></div>
      <h3>No solutions yet in <?= htmlspecialchars($category['name']) ?></h3>
      <p>Be the first to share a solved problem in this category!</p>
      <?php if (isLoggedIn()): ?>
      <a href="C:\wamp64\www\techsolver\post-problem.php?cat=<?= urlencode($slug) ?>" class="btn btn-primary">Share First Solution</a>
      <?php else: ?>
      <a href="/register.php" class="btn btn-primary">Join & Share</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

  </div>
</div>

<style>
.category-page { padding: 2rem 0 4rem; }
.category-hero { display: flex; align-items: center; gap: 1.5rem; padding: 2rem; background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border); border-left: 5px solid var(--cat-color); margin-bottom: 2rem; flex-wrap: wrap; }
.cat-hero-icon { font-size: 3.5rem; flex-shrink: 0; }
.cat-hero-content { flex: 1; min-width: 200px; }
.cat-hero-content h1 { font-size: 1.8rem; font-weight: 800; color: var(--text); margin: 0 0 .5rem; }
.cat-hero-content p { color: var(--text-muted); margin: 0 0 .75rem; }
.cat-hero-stats { display: flex; gap: .75rem; font-size: .9rem; color: var(--text-muted); }
.filter-bar { display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; margin-bottom: 1.5rem; padding: 1rem; background: var(--bg-card); border-radius: 12px; border: 1px solid var(--border); }
.filter-group { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
.filter-group label { font-size: .85rem; color: var(--text-muted); font-weight: 600; white-space: nowrap; }
.filter-pill { padding: .3rem .75rem; border-radius: 20px; font-size: .82rem; background: var(--bg); border: 1px solid var(--border); color: var(--text-muted); text-decoration: none; transition: all .2s; white-space: nowrap; }
.filter-pill:hover, .filter-pill.active { background: var(--accent); color: #fff; border-color: var(--accent); }
.result-count { margin-left: auto; font-size: .85rem; color: var(--text-muted); }
.posts-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem; }
.post-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; transition: transform .2s, border-color .2s; }
.post-card:hover { transform: translateY(-3px); border-color: var(--accent); }
.card-thumb { display: block; height: 160px; overflow: hidden; }
.card-thumb img { width: 100%; height: 100%; object-fit: cover; }
.card-body { padding: 1.25rem; }
.card-meta { display: flex; gap: .5rem; margin-bottom: .75rem; }
.verified-mini { background: #10b98120; color: #10b981; padding: .15rem .5rem; border-radius: 4px; font-size: .75rem; font-weight: 700; }
.card-title { margin: 0 0 .75rem; font-size: 1rem; font-weight: 700; line-height: 1.4; }
.card-title a { color: var(--text); text-decoration: none; }
.card-title a:hover { color: var(--accent); }
.card-excerpt { font-size: .85rem; color: var(--text-muted); line-height: 1.6; margin: 0 0 1rem; }
.card-footer { display: flex; justify-content: space-between; align-items: center; gap: .5rem; flex-wrap: wrap; }
.card-author { display: flex; align-items: center; gap: .4rem; font-size: .8rem; color: var(--text-muted); }
.avatar-xs { width: 24px; height: 24px; border-radius: 50%; object-fit: cover; }
.card-stats { display: flex; gap: .75rem; font-size: .8rem; color: var(--text-muted); }
.pagination { display: flex; gap: .5rem; justify-content: center; margin-top: 3rem; }
.page-btn { padding: .5rem 1rem; border-radius: 8px; background: var(--bg-card); border: 1px solid var(--border); color: var(--text); text-decoration: none; font-size: .9rem; transition: all .2s; }
.page-btn:hover, .page-btn.active { background: var(--accent); color: #fff; border-color: var(--accent); }
.empty-state { text-align: center; padding: 4rem 2rem; }
.empty-icon { font-size: 4rem; margin-bottom: 1rem; }
.empty-state h3 { font-size: 1.5rem; color: var(--text); margin-bottom: .5rem; }
.empty-state p { color: var(--text-muted); margin-bottom: 1.5rem; }
</style>

<?php include 'includes/footer.php'; ?>
