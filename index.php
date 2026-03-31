<?php
$pageTitle = 'Home - Share & Solve Tech Problems';
$pageDesc  = 'TechSolver: A community platform where tech professionals share problems they\'ve solved.';
require_once __DIR__ . '/includes/header.php';

// Fetch stats
$totalPosts = $db->fetchOne("SELECT COUNT(*) as c FROM posts WHERE status='published'")['c'] ?? 0;
$totalUsers = $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE is_active=1")['c'] ?? 0;
$totalViews = $db->fetchOne("SELECT SUM(views) as c FROM posts")['c'] ?? 0;

// Filters
$sortParam = $_GET['sort'] ?? null;
$sort      = in_array($sortParam, ['latest','popular','trending','unanswered'])
             ? $sortParam
             : 'latest';

$catSlug   = $_GET['cat'] ?? null;

$diffParam = $_GET['diff'] ?? null;
$diff      = in_array($diffParam, ['beginner','intermediate','advanced'])
             ? $diffParam
             : null;

$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 12;
$offset    = ($page - 1) * $perPage;

// Build query
$where = ["p.status = 'published'"];
$params = [];
if ($catSlug) {
    $where[] = "c.slug = ?";
    $params[] = $catSlug;
}
if ($diff) {
    $where[] = "p.difficulty = ?";
    $params[] = $diff;
}
$orderBy = match($sort) {
    'popular'    => 'p.upvotes DESC, p.views DESC',
    'trending'   => 'p.views DESC, p.created_at DESC',
    'unanswered' => 'p.comment_count ASC, p.created_at DESC',
    default      => 'p.created_at DESC',
};
$whereSql = 'WHERE ' . implode(' AND ', $where);

$totalFiltered = $db->fetchOne("SELECT COUNT(*) as c FROM posts p JOIN categories c ON p.category_id = c.id $whereSql", $params)['c'] ?? 0;
$totalPages = ceil($totalFiltered / $perPage);

$posts = $db->fetchAll("
    SELECT p.*, c.name as cat_name, c.slug as cat_slug, c.icon as cat_icon, c.color as cat_color,
           u.username, u.full_name, u.avatar
    FROM posts p
    JOIN categories c ON p.category_id = c.id
    JOIN users u ON p.user_id = u.id
    $whereSql
    ORDER BY p.is_featured DESC, $orderBy
    LIMIT ? OFFSET ?
", array_merge($params, [$perPage, $offset]));

// Sidebar data
$trendingPosts = $db->fetchAll("SELECT p.title, p.slug, p.views, c.icon, c.color FROM posts p JOIN categories c ON p.category_id=c.id WHERE p.status='published' ORDER BY p.views DESC LIMIT 6");
$popularTags   = $db->fetchAll("SELECT name, slug, post_count FROM tags ORDER BY post_count DESC LIMIT 20");
$topContributors = $db->fetchAll("SELECT u.username, u.avatar, u.reputation, COUNT(p.id) as post_count FROM users u LEFT JOIN posts p ON u.id=p.user_id AND p.status='published' GROUP BY u.id ORDER BY post_count DESC, u.reputation DESC LIMIT 5");
?>

<!-- HERO -->
<section class="hero">
  <div class="hero-content">
    <div class="hero-badge">
      <i class="fas fa-bolt"></i>
      Community-powered tech solutions
    </div>
    <h1>Share Problems.<br><span>Share Solutions.</span><br>Build Together.</h1>
    <p>Find solutions from real engineers who've faced and fixed the exact same issue — across DevOps, security, data, and more.</p>
    <div class="hero-actions">
      <a href="<?= APP_URL ?>/search.php" class="btn btn-primary btn-lg">
        <i class="fas fa-search"></i> Find a Solution
      </a>
      <?php if (!isLoggedIn()): ?>
        <a href="<?= APP_URL ?>/register.php" class="btn btn-ghost btn-lg">
          <i class="fas fa-plus"></i> Share Your Solution
        </a>
      <?php else: ?>
        <a href="<?= APP_URL ?>/post-problem.php" class="btn btn-ghost btn-lg">
          <i class="fas fa-plus"></i> Share a Solution
        </a>
      <?php endif; ?>
    </div>
    <div class="hero-stats">
      <div class="hero-stat">
        <div class="hero-stat-num"><?= formatNumber($totalPosts) ?>+</div>
        <div class="hero-stat-label">Solutions Shared</div>
      </div>
      <div class="hero-stat">
        <div class="hero-stat-num"><?= formatNumber($totalUsers) ?>+</div>
        <div class="hero-stat-label">Contributors</div>
      </div>
      <div class="hero-stat">
        <div class="hero-stat-num"><?= formatNumber($totalViews) ?>+</div>
        <div class="hero-stat-label">Problems Solved</div>
      </div>
    </div>
  </div>
</section>

<!-- MAIN CONTENT -->
<div class="container">
  <div class="page-layout" style="grid-template-columns: 1fr 300px;">

    <!-- POSTS FEED -->
    <div>
      <!-- Filters -->
      <div class="filters-bar">
        <div class="filter-group">
          <span class="filter-label">Sort:</span>
          <a href="?sort=latest<?= $catSlug ? '&cat='.$catSlug : '' ?>" class="filter-btn <?= $sort === 'latest' ? 'active' : '' ?>">Latest</a>
          <a href="?sort=popular<?= $catSlug ? '&cat='.$catSlug : '' ?>" class="filter-btn <?= $sort === 'popular' ? 'active' : '' ?>">Popular</a>
          <a href="?sort=trending<?= $catSlug ? '&cat='.$catSlug : '' ?>" class="filter-btn <?= $sort === 'trending' ? 'active' : '' ?>">Trending</a>
        </div>
        <div class="filter-group">
          <span class="filter-label">Level:</span>
          <a href="?sort=<?= $sort ?><?= $catSlug ? '&cat='.$catSlug : '' ?>" class="filter-btn <?= !$diff ? 'active' : '' ?>">All</a>
          <a href="?sort=<?= $sort ?>&diff=beginner<?= $catSlug ? '&cat='.$catSlug : '' ?>" class="filter-btn <?= $diff === 'beginner' ? 'active' : '' ?>">Beginner</a>
          <a href="?sort=<?= $sort ?>&diff=intermediate<?= $catSlug ? '&cat='.$catSlug : '' ?>" class="filter-btn <?= $diff === 'intermediate' ? 'active' : '' ?>">Intermediate</a>
          <a href="?sort=<?= $sort ?>&diff=advanced<?= $catSlug ? '&cat='.$catSlug : '' ?>" class="filter-btn <?= $diff === 'advanced' ? 'active' : '' ?>">Advanced</a>
        </div>
        <div class="ml-auto text-muted" style="font-size:.82rem"><?= number_format($totalFiltered) ?> solutions</div>
      </div>

      <!-- Posts Grid -->
      <?php if (empty($posts)): ?>
        <div class="no-results">
          <i class="fas fa-inbox"></i>
          <h3>No solutions yet</h3>
          <p>Be the first to share a problem you've solved!</p>
          <a href="<?= APP_URL ?>/post-problem.php" class="btn btn-primary mt-4">Share a Solution</a>
        </div>
      <?php else: ?>
        <div class="posts-grid">
          <?php foreach ($posts as $post): ?>
            <article class="card post-card" style="position:relative">
              <?php if ($post['is_featured']): ?>
                <div class="featured-ribbon"><i class="fas fa-star"></i> Featured</div>
              <?php endif; ?>
              <div class="card-body">
                <div class="post-card-badge" style="--cat-c:<?= $post['cat_color'] ?>;background:<?= $post['cat_color'] ?>18;color:<?= $post['cat_color'] ?>;border-color:<?= $post['cat_color'] ?>40">
                  <i class="fas fa-<?= $post['cat_icon'] ?>"></i>
                  <?= sanitize($post['cat_name']) ?>
                </div>
                <a href="<?= APP_URL ?>/post.php?slug=<?= $post['slug'] ?>" class="post-card-title" style="display:block">
                  <?= sanitize($post['title']) ?>
                </a>
                <p class="post-card-excerpt"><?= excerpt($post['problem_description'], 120) ?></p>
                <div class="post-card-meta">
                  <div class="post-card-author">
                    <div class="post-card-author-avatar"><?= strtoupper(substr($post['username'],0,1)) ?></div>
                    <span><?= sanitize($post['username']) ?></span>
                  </div>
                  <span><i class="far fa-clock"></i> <?= timeAgo($post['created_at']) ?></span>
                  <span><i class="fas fa-eye"></i> <?= formatNumber($post['views']) ?></span>
                  <span><i class="fas fa-arrow-up"></i> <?= $post['upvotes'] ?></span>
                  <span><i class="fas fa-comment"></i> <?= $post['comment_count'] ?></span>
                  <span class="badge <?= getDifficultyBadge($post['difficulty']) ?>"><?= ucfirst($post['difficulty']) ?></span>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Pagination -->
      <?php if ($totalPages > 1): ?>
        <div class="pagination">
          <?php if ($page > 1): ?>
            <a href="?sort=<?= $sort ?>&page=<?= $page-1 ?><?= $catSlug ? '&cat='.$catSlug : '' ?>" class="page-link"><i class="fas fa-chevron-left"></i></a>
          <?php endif; ?>
          <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
            <a href="?sort=<?= $sort ?>&page=<?= $i ?><?= $catSlug ? '&cat='.$catSlug : '' ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($page < $totalPages): ?>
            <a href="?sort=<?= $sort ?>&page=<?= $page+1 ?><?= $catSlug ? '&cat='.$catSlug : '' ?>" class="page-link"><i class="fas fa-chevron-right"></i></a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- SIDEBAR -->
    <aside class="sidebar">
      <!-- Trending -->
      <div class="sidebar-card">
        <div class="sidebar-card-header"><i class="fas fa-fire"></i> Trending This Week</div>
        <div class="sidebar-card-body">
          <?php foreach ($trendingPosts as $i => $t): ?>
            <div class="sidebar-list-item">
              <div class="sidebar-rank" style="background:<?= $t['color'] ?>20;color:<?= $t['color'] ?>"><?= $i+1 ?></div>
              <a href="<?= APP_URL ?>/post.php?slug=<?= $t['slug'] ?>"><?= sanitize($t['title']) ?></a>
              <small class="text-muted" style="white-space:nowrap"><?= formatNumber($t['views']) ?></small>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Categories -->
      <div class="sidebar-card">
        <div class="sidebar-card-header"><i class="fas fa-layer-group"></i> Browse Categories</div>
        <div class="sidebar-card-body">
          <?php foreach ($categories as $cat): ?>
            <a href="<?= APP_URL ?>/category.php?slug=<?= $cat['slug'] ?>" class="sidebar-list-item" style="text-decoration:none;color:inherit">
              <div style="width:28px;height:28px;border-radius:7px;background:<?= $cat['color'] ?>18;color:<?= $cat['color'] ?>;display:flex;align-items:center;justify-content:center;font-size:.75rem;flex-shrink:0">
                <i class="fas fa-<?= $cat['icon'] ?>"></i>
              </div>
              <span style="flex:1;font-size:.84rem"><?= sanitize($cat['name']) ?></span>
              <span class="badge badge-secondary"><?= $cat['post_count'] ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Top Contributors -->
      <div class="sidebar-card">
        <div class="sidebar-card-header"><i class="fas fa-trophy"></i> Top Contributors</div>
        <div class="sidebar-card-body">
          <?php foreach ($topContributors as $i => $u): ?>
            <div class="sidebar-list-item">
              <div class="sidebar-rank" style="background:<?= ['#f59e0b','#94a3b8','#b45309'][$i] ?? 'var(--bg-secondary)' ?>20;color:<?= ['#f59e0b','#94a3b8','#b45309'][$i] ?? 'var(--text-muted)' ?>"><?= $i+1 ?></div>
              <a href="<?= APP_URL ?>/profile.php?u=<?= $u['username'] ?>" style="flex:1"><?= sanitize($u['username']) ?></a>
              <small class="text-muted"><?= $u['post_count'] ?> posts</small>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Tags Cloud -->
      <?php if (!empty($popularTags)): ?>
        <div class="sidebar-card">
          <div class="sidebar-card-header"><i class="fas fa-tags"></i> Popular Tags</div>
          <div class="tags-cloud">
            <?php foreach ($popularTags as $tag): ?>
              <a href="<?= APP_URL ?>/search.php?tag=<?= $tag['slug'] ?>" class="tag-pill"><?= sanitize($tag['name']) ?> <sup><?= $tag['post_count'] ?></sup></a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- CTA -->
      <?php if (!isLoggedIn()): ?>
        <div class="sidebar-card" style="background:linear-gradient(135deg,var(--accent-light),var(--bg-card));border-color:var(--accent)">
          <div class="sidebar-card-body" style="text-align:center;padding:20px">
            <i class="fas fa-bolt" style="font-size:2rem;color:var(--accent);display:block;margin-bottom:10px"></i>
            <h4 style="font-size:1rem;margin-bottom:6px">Join TechSolver</h4>
            <p class="text-muted" style="font-size:.82rem;margin-bottom:14px">Share solutions, earn reputation, help the community.</p>
            <a href="<?= APP_URL ?>/register.php" class="btn btn-primary" style="width:100%;justify-content:center">Get Started Free</a>
          </div>
        </div>
      <?php endif; ?>
    </aside>

  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
