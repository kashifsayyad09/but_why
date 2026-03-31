<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$q = sanitize($_GET['q'] ?? '');
$category_filter = sanitize($_GET['cat'] ?? '');
$difficulty = in_array($_GET['difficulty'] ?? '', ['beginner','intermediate','advanced']) ? $_GET['difficulty'] : '';
$sort = in_array($_GET['sort'] ?? '', ['relevance','latest','popular']) ? $_GET['sort'] : 'relevance';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$db = Database::getInstance();
$categories = $db->fetchAll("SELECT * FROM categories WHERE is_active=1 ORDER BY name");

$posts = [];
$total = 0;

if (strlen($q) >= 2) {
    $where_parts = ["p.status='published'"];
    $params = [];

    // Search condition
    $where_parts[] = "(MATCH(p.title, p.problem_description, p.solution, p.tags) AGAINST(? IN BOOLEAN MODE) OR p.title LIKE ? OR p.problem_description LIKE ?)";
    $search_param = '+' . implode(' +', array_filter(explode(' ', $q)));
    $like_param = '%' . $q . '%';
    $params = array_merge($params, [$search_param, $like_param, $like_param]);

    if ($category_filter) {
        $where_parts[] = "c.slug=?";
        $params[] = $category_filter;
    }
    if ($difficulty) {
        $where_parts[] = "p.difficulty=?";
        $params[] = $difficulty;
    }

    $where = implode(' AND ', $where_parts);

    $order = match($sort) {
        'latest'  => 'p.created_at DESC',
        'popular' => 'p.views DESC',
        default   => 'MATCH(p.title, p.problem_description, p.solution, p.tags) AGAINST(? IN BOOLEAN MODE) DESC',
    };

    $count_params = $params;
    $total = $db->fetchOne(
        "SELECT COUNT(*) as cnt FROM posts p JOIN categories c ON p.category_id=c.id JOIN users u ON p.user_id=u.id WHERE $where",
        $count_params
    )['cnt'];
    $total_pages = ceil($total / $limit);

    $query_params = $sort === 'relevance' ? array_merge([$search_param], $params) : $params;

    $posts = $db->fetchAll(
        "SELECT p.*, u.username, u.avatar, c.name as category_name, c.slug as category_slug, c.icon as cat_icon, c.color as cat_color,
                (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='up') as upvotes,
                (SELECT COUNT(*) FROM comments WHERE post_id=p.id AND status='approved') as comment_count
         FROM posts p JOIN categories c ON p.category_id=c.id JOIN users u ON p.user_id=u.id
         WHERE $where ORDER BY $order LIMIT $limit OFFSET $offset",
        array_merge($query_params, [$offset > 0 ? $limit : $limit])
    ) ?: [];
    // Fallback simpler query
    if (!$posts && $q) {
        $posts = $db->fetchAll(
            "SELECT p.*, u.username, u.avatar, c.name as category_name, c.slug as category_slug, c.icon as cat_icon, c.color as cat_color,
                    (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='up') as upvotes,
                    (SELECT COUNT(*) FROM comments WHERE post_id=p.id AND status='approved') as comment_count
             FROM posts p JOIN categories c ON p.category_id=c.id JOIN users u ON p.user_id=u.id
             WHERE p.status='published' AND (p.title LIKE ? OR p.problem_description LIKE ? OR p.solution LIKE ?)
             ORDER BY p.views DESC LIMIT $limit OFFSET $offset",
            [$like_param, $like_param, $like_param]
        ) ?: [];
    }
}

function highlight($text, $q) {
    if (!$q) return htmlspecialchars($text);
    $words = array_filter(explode(' ', $q));
    $text = htmlspecialchars($text);
    foreach ($words as $word) {
        if (strlen($word) > 2)
            $text = preg_replace('/(' . preg_quote(htmlspecialchars($word), '/') . ')/i', '<mark>$1</mark>', $text);
    }
    return $text;
}

$page_title = $q ? "Search: " . htmlspecialchars($q) . " | TechSolver" : "Search | TechSolver";
include 'includes/header.php';
?>

<div class="search-page">
  <div class="container">

    <!-- Search Hero -->
    <div class="search-hero">
      <h1>🔍 Search Solutions</h1>
      <p>Find how others solved the same problem you're facing</p>
      <form class="search-form-lg" method="GET" action="/search">
        <div class="search-input-wrap">
          <span class="search-icon-lg">🔍</span>
          <input type="text" name="q" value="<?= htmlspecialchars($q) ?>"
                 placeholder="e.g. Docker permission denied, Python ImportError, AWS timeout..." autofocus>
          <button type="submit">Search</button>
        </div>
      </form>
    </div>

    <?php if ($q): ?>
    <div class="search-layout">

      <!-- Filters Sidebar -->
      <aside class="search-filters">
        <div class="filter-section">
          <h4>Category</h4>
          <a href="?q=<?= urlencode($q) ?>&sort=<?= $sort ?>"
             class="filter-opt <?= !$category_filter ? 'active' : '' ?>">All Categories</a>
          <?php foreach ($categories as $cat): ?>
          <a href="?q=<?= urlencode($q) ?>&cat=<?= urlencode($cat['slug']) ?>&sort=<?= $sort ?>"
             class="filter-opt <?= $category_filter===$cat['slug'] ? 'active' : '' ?>">
            <?= htmlspecialchars($cat['icon']) ?> <?= htmlspecialchars($cat['name']) ?>
          </a>
          <?php endforeach; ?>
        </div>
        <div class="filter-section">
          <h4>Difficulty</h4>
          <a href="?q=<?= urlencode($q) ?><?= $category_filter ? '&cat='.$category_filter : '' ?>&sort=<?= $sort ?>"
             class="filter-opt <?= !$difficulty ? 'active' : '' ?>">All Levels</a>
          <?php foreach (['beginner','intermediate','advanced'] as $diff): ?>
          <a href="?q=<?= urlencode($q) ?><?= $category_filter ? '&cat='.$category_filter : '' ?>&difficulty=<?= $diff ?>&sort=<?= $sort ?>"
             class="filter-opt <?= $difficulty===$diff ? 'active' : '' ?>"><?= ucfirst($diff) ?></a>
          <?php endforeach; ?>
        </div>
        <div class="filter-section">
          <h4>Sort By</h4>
          <?php foreach (['relevance'=>'Most Relevant','latest'=>'Latest','popular'=>'Most Viewed'] as $val=>$label): ?>
          <a href="?q=<?= urlencode($q) ?><?= $category_filter ? '&cat='.$category_filter : '' ?><?= $difficulty ? '&difficulty='.$difficulty : '' ?>&sort=<?= $val ?>"
             class="filter-opt <?= $sort===$val ? 'active' : '' ?>"><?= $label ?></a>
          <?php endforeach; ?>
        </div>
      </aside>

      <!-- Results -->
      <div class="search-results">
        <div class="results-header">
          <h2>
            <?php if ($total > 0): ?>
            <?= number_format($total) ?> result<?= $total !== 1 ? 's' : '' ?> for "<strong><?= htmlspecialchars($q) ?></strong>"
            <?php else: ?>
            No results for "<strong><?= htmlspecialchars($q) ?></strong>"
            <?php endif; ?>
          </h2>
        </div>

        <?php if ($posts): ?>
        <div class="result-list">
          <?php foreach ($posts as $post): ?>
          <article class="result-item">
            <div class="result-meta">
              <span class="result-cat" style="color:<?= htmlspecialchars($post['cat_color']) ?>">
                <?= htmlspecialchars($post['cat_icon']) ?> <?= htmlspecialchars($post['category_name']) ?>
              </span>
              <span class="difficulty-badge difficulty-<?= $post['difficulty'] ?>"><?= ucfirst($post['difficulty']) ?></span>
              <?php if ($post['is_verified']): ?>
              <span class="verified-mini">✓ Verified</span>
              <?php endif; ?>
            </div>
            <h3 class="result-title">
              <a href="/post/<?= htmlspecialchars($post['slug']) ?>">
                <?= highlight($post['title'], $q) ?>
              </a>
            </h3>
            <p class="result-excerpt">
              <?= highlight(substr(strip_tags($post['problem_description']), 0, 200), $q) ?>...
            </p>
            <div class="result-footer">
              <div class="result-author">
                <img src="<?= $post['avatar'] ? '/uploads/avatars/'.htmlspecialchars($post['avatar']) : '/assets/images/default-avatar.svg' ?>"
                     alt="" class="avatar-xs">
                <a href="/profile/<?= htmlspecialchars($post['username']) ?>"><?= htmlspecialchars($post['username']) ?></a>
                <span class="dot">·</span>
                <span><?= timeAgo($post['created_at']) ?></span>
              </div>
              <div class="result-stats">
                <span>👍 <?= $post['upvotes'] ?></span>
                <span>💬 <?= $post['comment_count'] ?></span>
                <span>👁 <?= number_format($post['views']) ?></span>
              </div>
            </div>
          </article>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if (($total_pages ?? 1) > 1): ?>
        <div class="pagination">
          <?php if ($page > 1): ?>
          <a href="?q=<?= urlencode($q) ?>&page=<?= $page-1 ?><?= $category_filter?'&cat='.$category_filter:'' ?><?= $difficulty?'&difficulty='.$difficulty:'' ?>&sort=<?= $sort ?>" class="page-btn">← Prev</a>
          <?php endif; ?>
          <?php for ($i = max(1,$page-2); $i <= min($total_pages ?? 1, $page+2); $i++): ?>
          <a href="?q=<?= urlencode($q) ?>&page=<?= $i ?><?= $category_filter?'&cat='.$category_filter:'' ?><?= $difficulty?'&difficulty='.$difficulty:'' ?>&sort=<?= $sort ?>"
             class="page-btn <?= $i===$page ? 'active' : '' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($page < ($total_pages ?? 1)): ?>
          <a href="?q=<?= urlencode($q) ?>&page=<?= $page+1 ?><?= $category_filter?'&cat='.$category_filter:'' ?><?= $difficulty?'&difficulty='.$difficulty:'' ?>&sort=<?= $sort ?>" class="page-btn">Next →</a>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="no-results">
          <div class="no-results-icon">🔍</div>
          <h3>No solutions found</h3>
          <p>Try different keywords, or be the first to share a solution!</p>
          <div class="no-results-tips">
            <strong>Tips:</strong>
            <ul>
              <li>Try shorter or more general terms</li>
              <li>Check for spelling mistakes</li>
              <li>Search by error message or technology name</li>
            </ul>
          </div>
          <?php if (isLoggedIn()): ?>
          <a href="/post-problem.php" class="btn btn-primary">Share This Solution</a>
          <?php else: ?>
          <a href="/register.php" class="btn btn-primary">Join & Share</a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <?php else: ?>
    <!-- Popular searches when no query -->
    <div class="popular-searches">
      <h3>Popular Searches</h3>
      <div class="popular-tags">
        <?php
        $popular = $db->fetchAll("SELECT DISTINCT tags FROM posts WHERE status='published' AND tags != '' LIMIT 20");
        $all_tags = [];
        foreach ($popular as $row) {
            $tags = array_map('trim', explode(',', $row['tags']));
            $all_tags = array_merge($all_tags, $tags);
        }
        $all_tags = array_unique(array_filter($all_tags));
        foreach (array_slice($all_tags, 0, 20) as $tag):
        ?>
        <a href="/search?q=<?= urlencode($tag) ?>" class="pop-tag"><?= htmlspecialchars($tag) ?></a>
        <?php endforeach; ?>
      </div>
      <h3 style="margin-top:2rem">Browse by Category</h3>
      <div class="cat-grid">
        <?php foreach ($categories as $cat): ?>
        <a href="/category/<?= htmlspecialchars($cat['slug']) ?>" class="cat-search-card" style="--cc:<?= htmlspecialchars($cat['color']) ?>">
          <span class="cat-ico"><?= htmlspecialchars($cat['icon']) ?></span>
          <span class="cat-name"><?= htmlspecialchars($cat['name']) ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>

<style>
.search-page { padding: 2rem 0 4rem; }
.search-hero { text-align: center; padding: 2.5rem 1rem; margin-bottom: 2rem; }
.search-hero h1 { font-size: 2rem; font-weight: 800; color: var(--text); margin-bottom: .5rem; }
.search-hero p { color: var(--text-muted); margin-bottom: 1.5rem; }
.search-form-lg .search-input-wrap { display: flex; max-width: 700px; margin: 0 auto; background: var(--bg-card); border: 2px solid var(--border); border-radius: 50px; overflow: hidden; transition: border .2s; padding: .25rem .25rem .25rem 1.25rem; gap: .5rem; align-items: center; }
.search-form-lg .search-input-wrap:focus-within { border-color: var(--accent); }
.search-icon-lg { font-size: 1.2rem; }
.search-form-lg input { flex: 1; border: none; background: none; font-size: 1rem; color: var(--text); outline: none; padding: .5rem 0; }
.search-form-lg button { padding: .6rem 1.5rem; background: var(--accent); color: #fff; border: none; border-radius: 50px; font-size: .95rem; font-weight: 600; cursor: pointer; white-space: nowrap; }
.search-layout { display: grid; grid-template-columns: 220px 1fr; gap: 2rem; }
.search-filters { position: sticky; top: 80px; align-self: start; }
.filter-section { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 1rem; margin-bottom: 1rem; }
.filter-section h4 { font-size: .85rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--text-muted); margin: 0 0 .75rem; }
.filter-opt { display: flex; align-items: center; gap: .4rem; padding: .4rem .6rem; border-radius: 8px; font-size: .88rem; color: var(--text-muted); text-decoration: none; transition: all .2s; }
.filter-opt:hover { background: var(--bg); color: var(--text); }
.filter-opt.active { background: var(--accent-light); color: var(--accent); font-weight: 600; }
.results-header { margin-bottom: 1.5rem; }
.results-header h2 { font-size: 1.1rem; color: var(--text-muted); font-weight: 400; }
.results-header strong { color: var(--text); }
.result-list { display: flex; flex-direction: column; gap: 1px; }
.result-item { padding: 1.25rem; background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; margin-bottom: .75rem; transition: border-color .2s; }
.result-item:hover { border-color: var(--accent); }
.result-meta { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: .5rem; align-items: center; }
.result-cat { font-size: .82rem; font-weight: 600; }
.result-title { margin: 0 0 .5rem; font-size: 1.1rem; }
.result-title a { color: var(--text); text-decoration: none; }
.result-title a:hover { color: var(--accent); }
.result-title mark { background: var(--accent-light); color: var(--accent); border-radius: 3px; padding: 0 2px; }
.result-excerpt { font-size: .88rem; color: var(--text-muted); line-height: 1.6; margin: 0 0 .75rem; }
.result-excerpt mark { background: var(--accent-light); color: var(--accent); border-radius: 3px; padding: 0 2px; }
.result-footer { display: flex; justify-content: space-between; flex-wrap: wrap; gap: .5rem; }
.result-author { display: flex; align-items: center; gap: .4rem; font-size: .8rem; color: var(--text-muted); }
.result-author a { color: var(--accent); text-decoration: none; }
.result-stats { display: flex; gap: .75rem; font-size: .8rem; color: var(--text-muted); }
.no-results { text-align: center; padding: 3rem 1rem; }
.no-results-icon { font-size: 3rem; margin-bottom: 1rem; }
.no-results h3 { font-size: 1.3rem; color: var(--text); margin-bottom: .5rem; }
.no-results p { color: var(--text-muted); margin-bottom: 1.5rem; }
.no-results-tips { text-align: left; display: inline-block; background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 1rem 1.5rem; margin-bottom: 1.5rem; font-size: .9rem; }
.no-results-tips ul { margin: .5rem 0 0; padding-left: 1.25rem; color: var(--text-muted); }
.popular-searches { max-width: 900px; margin: 0 auto; }
.popular-searches h3 { font-size: 1.2rem; font-weight: 700; color: var(--text); margin-bottom: 1rem; }
.popular-tags { display: flex; flex-wrap: wrap; gap: .5rem; }
.pop-tag { padding: .4rem .9rem; background: var(--bg-card); border: 1px solid var(--border); border-radius: 20px; font-size: .88rem; color: var(--text-muted); text-decoration: none; transition: all .2s; }
.pop-tag:hover { background: var(--accent); color: #fff; border-color: var(--accent); }
.cat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem; }
.cat-search-card { display: flex; flex-direction: column; align-items: center; gap: .5rem; padding: 1.5rem 1rem; background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; text-decoration: none; color: var(--text); transition: all .2s; border-bottom: 3px solid var(--cc); }
.cat-search-card:hover { transform: translateY(-3px); border-color: var(--cc); }
.cat-ico { font-size: 2rem; }
.cat-name { font-size: .85rem; font-weight: 600; text-align: center; }
.pagination { display: flex; gap: .5rem; justify-content: center; margin-top: 2rem; }
.page-btn { padding: .5rem 1rem; border-radius: 8px; background: var(--bg-card); border: 1px solid var(--border); color: var(--text); text-decoration: none; font-size: .9rem; transition: all .2s; }
.page-btn:hover, .page-btn.active { background: var(--accent); color: #fff; border-color: var(--accent); }
@media (max-width: 768px) {
  .search-layout { grid-template-columns: 1fr; }
  .search-filters { position: static; display: flex; gap: .75rem; overflow-x: auto; padding-bottom: .5rem; }
  .filter-section { min-width: 180px; margin: 0; }
}
</style>

<?php include 'includes/footer.php'; ?>
