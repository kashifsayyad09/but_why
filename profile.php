<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$username = sanitize($_GET['username'] ?? '');
if (!$username) { header('Location: /'); exit; }

$db = Database::getInstance();
$user = $db->fetchOne(
    "SELECT id, username, email, avatar, bio, website, github, twitter, linkedin, location,
            reputation, role, created_at,
            (SELECT COUNT(*) FROM posts WHERE user_id=users.id AND status='published') as post_count,
            (SELECT COUNT(*) FROM comments WHERE user_id=users.id AND status='approved') as comment_count,
            (SELECT COALESCE(SUM(v.upvote_count),0) FROM (SELECT COUNT(*) as upvote_count FROM votes WHERE vote_type='up' AND post_id IN (SELECT id FROM posts WHERE user_id=users.id)) v) as total_upvotes
     FROM users WHERE username=? AND is_active=1",
    [$username]
);

if (!$user) { header('HTTP/1.0 404 Not Found'); echo '<h2>User not found</h2>'; exit; }

$tab = in_array($_GET['tab'] ?? '', ['posts','comments','bookmarks']) ? $_GET['tab'] : 'posts';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$is_own_profile = isLoggedIn() && $_SESSION['user_id'] == $user['id'];

if ($tab === 'posts') {
    $items = $db->fetchAll(
        "SELECT p.*, c.name as cat_name, c.icon as cat_icon, c.color as cat_color, c.slug as cat_slug,
                (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='up') as upvotes,
                (SELECT COUNT(*) FROM comments WHERE post_id=p.id AND status='approved') as comment_count
         FROM posts p JOIN categories c ON p.category_id=c.id
         WHERE p.user_id=? AND p.status='published'
         ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset",
        [$user['id']]
    );
} elseif ($tab === 'comments') {
    $items = $db->fetchAll(
        "SELECT c.*, p.title as post_title, p.slug as post_slug
         FROM comments c JOIN posts p ON c.post_id=p.id
         WHERE c.user_id=? AND c.status='approved' AND p.status='published'
         ORDER BY c.created_at DESC LIMIT $limit OFFSET $offset",
        [$user['id']]
    );
} elseif ($tab === 'bookmarks' && $is_own_profile) {
    $items = $db->fetchAll(
        "SELECT p.*, c.name as cat_name, c.icon as cat_icon, c.color as cat_color, c.slug as cat_slug,
                (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='up') as upvotes
         FROM bookmarks bm JOIN posts p ON bm.post_id=p.id JOIN categories c ON p.category_id=c.id
         WHERE bm.user_id=? AND p.status='published'
         ORDER BY bm.created_at DESC LIMIT $limit OFFSET $offset",
        [$user['id']]
    );
} else { $items = []; }

$page_title = '@' . htmlspecialchars($user['username']) . ' | TechSolver';
include 'includes/header.php';
?>

<div class="profile-page">
  <div class="container">

    <!-- Profile Header -->
    <div class="profile-header">
      <div class="profile-avatar-wrap">
        <img src="<?= $user['avatar'] ? '/uploads/avatars/'.htmlspecialchars($user['avatar']) : '/assets/images/default-avatar.svg' ?>"
             alt="<?= htmlspecialchars($user['username']) ?>" class="profile-avatar">
        <?php if ($user['role'] === 'admin'): ?>
        <span class="role-badge role-admin">Admin</span>
        <?php elseif ($user['role'] === 'moderator'): ?>
        <span class="role-badge role-mod">Mod</span>
        <?php endif; ?>
      </div>
      <div class="profile-info">
        <h1>@<?= htmlspecialchars($user['username']) ?></h1>
        <?php if ($user['bio']): ?>
        <p class="profile-bio"><?= htmlspecialchars($user['bio']) ?></p>
        <?php endif; ?>
        <div class="profile-meta">
          <?php if ($user['location']): ?>
          <span>📍 <?= htmlspecialchars($user['location']) ?></span>
          <?php endif; ?>
          <span>📅 Joined <?= date('M Y', strtotime($user['created_at'])) ?></span>
          <?php if ($user['website']): ?>
          <a href="<?= htmlspecialchars($user['website']) ?>" target="_blank" rel="noopener">🌐 Website</a>
          <?php endif; ?>
          <?php if ($user['github']): ?>
          <a href="https://github.com/<?= htmlspecialchars($user['github']) ?>" target="_blank" rel="noopener">⌨️ GitHub</a>
          <?php endif; ?>
        </div>
        <div class="profile-stats">
          <div class="pstat"><strong><?= $user['post_count'] ?></strong><span>Solutions</span></div>
          <div class="pstat"><strong><?= $user['comment_count'] ?></strong><span>Comments</span></div>
          <div class="pstat"><strong><?= $user['total_upvotes'] ?></strong><span>Helpful Votes</span></div>
          <div class="pstat reputation"><strong>⭐ <?= number_format($user['reputation']) ?></strong><span>Reputation</span></div>
        </div>
      </div>
      <?php if ($is_own_profile): ?>
      <div class="profile-actions">
        <a href="/settings.php" class="btn btn-outline">⚙️ Edit Profile</a>
        <a href="/post-problem.php" class="btn btn-primary">+ Share Solution</a>
      </div>
      <?php endif; ?>
    </div>

    <!-- Tabs -->
    <div class="profile-tabs">
      <a href="?username=<?= urlencode($username) ?>&tab=posts" class="tab <?= $tab==='posts'?'active':'' ?>">
        📝 Solutions <span class="tab-count"><?= $user['post_count'] ?></span>
      </a>
      <a href="?username=<?= urlencode($username) ?>&tab=comments" class="tab <?= $tab==='comments'?'active':'' ?>">
        💬 Comments <span class="tab-count"><?= $user['comment_count'] ?></span>
      </a>
      <?php if ($is_own_profile): ?>
      <a href="?username=<?= urlencode($username) ?>&tab=bookmarks" class="tab <?= $tab==='bookmarks'?'active':'' ?>">
        🔖 Bookmarks
      </a>
      <?php endif; ?>
    </div>

    <!-- Tab Content -->
    <div class="profile-content">
      <?php if (empty($items)): ?>
      <div class="empty-state">
        <p>No <?= $tab ?> yet.</p>
        <?php if ($tab === 'posts' && $is_own_profile): ?>
        <a href="/post-problem.php" class="btn btn-primary">Share Your First Solution</a>
        <?php endif; ?>
      </div>
      <?php elseif ($tab === 'posts' || $tab === 'bookmarks'): ?>
      <div class="post-list">
        <?php foreach ($items as $post): ?>
        <article class="list-item">
          <div class="list-item-meta">
            <span class="result-cat" style="color:<?= htmlspecialchars($post['cat_color']) ?>">
              <?= htmlspecialchars($post['cat_icon']) ?> <?= htmlspecialchars($post['cat_name']) ?>
            </span>
            <span class="difficulty-badge difficulty-<?= $post['difficulty'] ?>"><?= ucfirst($post['difficulty']) ?></span>
          </div>
          <h3><a href="/post/<?= htmlspecialchars($post['slug']) ?>"><?= htmlspecialchars($post['title']) ?></a></h3>
          <p><?= htmlspecialchars(substr(strip_tags($post['problem_description']), 0, 150)) ?>...</p>
          <div class="list-item-footer">
            <span><?= timeAgo($post['created_at']) ?></span>
            <span>👍 <?= $post['upvotes'] ?></span>
            <span>👁 <?= number_format($post['views']) ?></span>
            <?php if (isset($post['comment_count'])): ?>
            <span>💬 <?= $post['comment_count'] ?></span>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php elseif ($tab === 'comments'): ?>
      <div class="comment-list-profile">
        <?php foreach ($items as $comment): ?>
        <div class="comment-list-item">
          <p class="comment-text"><?= htmlspecialchars(substr($comment['content'], 0, 200)) ?>...</p>
          <div class="comment-list-meta">
            <span>On: <a href="/post/<?= htmlspecialchars($comment['post_slug']) ?>"><?= htmlspecialchars($comment['post_title']) ?></a></span>
            <span><?= timeAgo($comment['created_at']) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<style>
.profile-page { padding: 2rem 0 4rem; }
.profile-header { background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px; padding: 2rem; display: flex; gap: 2rem; flex-wrap: wrap; margin-bottom: 2rem; }
.profile-avatar-wrap { position: relative; flex-shrink: 0; }
.profile-avatar { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 4px solid var(--accent); }
.role-badge { position: absolute; bottom: 0; right: 0; padding: .15rem .5rem; border-radius: 10px; font-size: .7rem; font-weight: 700; }
.role-admin { background: #ef4444; color: #fff; }
.role-mod { background: #f59e0b; color: #fff; }
.profile-info { flex: 1; min-width: 200px; }
.profile-info h1 { font-size: 1.8rem; font-weight: 800; color: var(--text); margin: 0 0 .5rem; }
.profile-bio { color: var(--text-muted); margin: 0 0 .75rem; }
.profile-meta { display: flex; gap: 1rem; flex-wrap: wrap; font-size: .85rem; color: var(--text-muted); margin-bottom: 1rem; }
.profile-meta a { color: var(--accent); text-decoration: none; }
.profile-stats { display: flex; gap: 1.5rem; flex-wrap: wrap; }
.pstat { display: flex; flex-direction: column; align-items: center; }
.pstat strong { font-size: 1.4rem; font-weight: 800; color: var(--text); }
.pstat span { font-size: .75rem; color: var(--text-muted); }
.pstat.reputation strong { color: var(--accent); }
.profile-actions { display: flex; flex-direction: column; gap: .75rem; flex-shrink: 0; }
.profile-tabs { display: flex; gap: 0; border-bottom: 2px solid var(--border); margin-bottom: 1.5rem; }
.tab { padding: .75rem 1.5rem; font-size: .95rem; font-weight: 600; color: var(--text-muted); text-decoration: none; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all .2s; display: flex; align-items: center; gap: .4rem; }
.tab:hover { color: var(--text); }
.tab.active { color: var(--accent); border-bottom-color: var(--accent); }
.tab-count { background: var(--bg); border: 1px solid var(--border); border-radius: 20px; padding: .1rem .5rem; font-size: .75rem; font-weight: 700; }
.post-list, .comment-list-profile { display: flex; flex-direction: column; gap: 1rem; }
.list-item { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem; transition: border-color .2s; }
.list-item:hover { border-color: var(--accent); }
.list-item-meta { display: flex; gap: .5rem; margin-bottom: .5rem; }
.list-item h3 { margin: 0 0 .5rem; font-size: 1rem; }
.list-item h3 a { color: var(--text); text-decoration: none; }
.list-item h3 a:hover { color: var(--accent); }
.list-item p { font-size: .88rem; color: var(--text-muted); margin: 0 0 .75rem; }
.list-item-footer { display: flex; gap: 1rem; font-size: .8rem; color: var(--text-muted); }
.comment-list-item { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem; }
.comment-text { color: var(--text); margin: 0 0 .75rem; }
.comment-list-meta { display: flex; gap: 1rem; font-size: .82rem; color: var(--text-muted); }
.comment-list-meta a { color: var(--accent); text-decoration: none; }
.empty-state { text-align: center; padding: 3rem; color: var(--text-muted); }
</style>

<?php include 'includes/footer.php'; ?>
