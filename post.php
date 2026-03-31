<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$slug = sanitize($_GET['slug'] ?? '');
if (!$slug) { header('Location: /'); exit; }

$db = Database::getInstance();

$post = $db->fetchOne(
    "SELECT p.*, u.username, u.avatar, u.reputation, u.role as user_role,
            c.name as category_name, c.slug as category_slug, c.icon as category_icon, c.color as category_color,
            (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='up') as upvotes,
            (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='down') as downvotes,
            (SELECT COUNT(*) FROM comments WHERE post_id=p.id AND status='approved') as comment_count,
            (SELECT COUNT(*) FROM bookmarks WHERE post_id=p.id) as bookmark_count
     FROM posts p
     JOIN users u ON p.user_id=u.id
     JOIN categories c ON p.category_id=c.id
     WHERE p.slug=? AND p.status='published'",
    [$slug]
);

if (!$post) { header('HTTP/1.0 404 Not Found'); include '404.php'; exit; }

// Increment view count
$db->execute("UPDATE posts SET views=views+1 WHERE id=?", [$post['id']]);

// Get tags
$tags = $db->fetchAll("SELECT t.name, t.slug FROM tags t JOIN post_tags pt ON t.id=pt.tag_id WHERE pt.post_id=?", [$post['id']]);

// Get comments
$comments = $db->fetchAll(
    "SELECT c.*, u.username, u.avatar, u.reputation, u.role as user_role
     FROM comments c JOIN users u ON c.user_id=u.id
     WHERE c.post_id=? AND c.status='approved' AND c.parent_id IS NULL
     ORDER BY c.created_at ASC",
    [$post['id']]
);

// Related posts
$related = $db->fetchAll(
    "SELECT p.title, p.slug, p.difficulty, p.views, c.icon as cat_icon, c.color as cat_color,
            (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='up') as upvotes
     FROM posts p JOIN categories c ON p.category_id=c.id
     WHERE p.category_id=? AND p.id!=? AND p.status='published'
     ORDER BY p.views DESC LIMIT 4",
    [$post['category_id'], $post['id']]
);

// User vote status
$user_vote = null;
$is_bookmarked = false;
if (isLoggedIn()) {
    $v = $db->fetchOne("SELECT vote_type FROM votes WHERE post_id=? AND user_id=?", [$post['id'], $_SESSION['user_id']]);
    $user_vote = $v ? $v['vote_type'] : null;
    $bm = $db->fetchOne("SELECT id FROM bookmarks WHERE post_id=? AND user_id=?", [$post['id'], $_SESSION['user_id']]);
    $is_bookmarked = (bool)$bm;
}

// Handle comment submission
$comment_error = '';
$comment_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    if (!isLoggedIn()) { $comment_error = 'Please login to comment.'; }
    elseif (!validateCsrf($_POST['csrf_token'] ?? '')) { $comment_error = 'Invalid request.'; }
    else {
        $content = sanitize($_POST['comment_content'] ?? '');
        $parent_id = intval($_POST['parent_id'] ?? 0) ?: null;
        if (strlen($content) < 10) { $comment_error = 'Comment must be at least 10 characters.'; }
        else {
            $db->insert('comments', [
                'post_id' => $post['id'],
                'user_id' => $_SESSION['user_id'],
                'parent_id' => $parent_id,
                'content' => $content,
                'status' => 'approved'
            ]);
            $comment_success = 'Comment posted successfully!';
            header("Location: /post/{$slug}#comments");
            exit;
        }
    }
}

$csrf_token = generateCsrf();
$page_title = htmlspecialchars($post['title']) . ' | TechSolver';
$page_description = substr(strip_tags($post['problem_description']), 0, 160);
include 'includes/header.php';
?>

<div class="post-page">
  <div class="container">
    <div class="post-layout">

      <!-- Main Content -->
      <article class="post-main">

        <!-- Breadcrumb -->
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="/">Home</a>
          <span>›</span>
          <a href="/category/<?= htmlspecialchars($post['category_slug']) ?>">
            <?= htmlspecialchars($post['category_icon']) ?> <?= htmlspecialchars($post['category_name']) ?>
          </a>
          <span>›</span>
          <span><?= htmlspecialchars(substr($post['title'], 0, 50)) ?>...</span>
        </nav>

        <!-- Post Header -->
        <header class="post-header">
          <div class="post-meta-top">
            <span class="category-badge" style="background:<?= htmlspecialchars($post['category_color']) ?>20;color:<?= htmlspecialchars($post['category_color']) ?>;border-color:<?= htmlspecialchars($post['category_color']) ?>40">
              <?= htmlspecialchars($post['category_icon']) ?> <?= htmlspecialchars($post['category_name']) ?>
            </span>
            <span class="difficulty-badge difficulty-<?= htmlspecialchars($post['difficulty']) ?>">
              <?= ucfirst(htmlspecialchars($post['difficulty'])) ?>
            </span>
            <?php if ($post['is_verified']): ?>
            <span class="verified-badge">✓ Verified Solution</span>
            <?php endif; ?>
          </div>

          <h1 class="post-title"><?= htmlspecialchars($post['title']) ?></h1>

          <div class="post-author-bar">
            <div class="author-info">
              <img src="<?= $post['avatar'] ? '/uploads/avatars/'.htmlspecialchars($post['avatar']) : '/assets/images/default-avatar.svg' ?>"
                   alt="<?= htmlspecialchars($post['username']) ?>" class="author-avatar-sm">
              <div>
                <a href="/profile/<?= htmlspecialchars($post['username']) ?>" class="author-name">
                  <?= htmlspecialchars($post['username']) ?>
                </a>
                <div class="author-meta">
                  <span class="reputation">⭐ <?= number_format($post['reputation']) ?> pts</span>
                  <span class="dot">·</span>
                  <time datetime="<?= $post['created_at'] ?>"><?= timeAgo($post['created_at']) ?></time>
                  <?php if ($post['time_to_solve']): ?>
                  <span class="dot">·</span>
                  <span>⏱ Solved in <?= htmlspecialchars($post['time_to_solve']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <div class="post-actions-bar">
              <button class="btn-icon bookmark-btn <?= $is_bookmarked ? 'active' : '' ?>"
                      data-post-id="<?= $post['id'] ?>" title="Bookmark">
                <?= $is_bookmarked ? '🔖' : '📌' ?>
              </button>
              <button class="btn-icon share-btn" onclick="sharePost()" title="Share">🔗</button>
              <?php if (isLoggedIn() && ($_SESSION['user_id'] == $post['user_id'] || isAdmin())): ?>
              <a href="/admin/edit-post.php?id=<?= $post['id'] ?>" class="btn-icon" title="Edit">✏️</a>
              <?php endif; ?>
            </div>
          </div>
        </header>

        <!-- Thumbnail -->
        <?php if ($post['thumbnail']): ?>
        <div class="post-thumbnail">
          <img src="/uploads/thumbnails/<?= htmlspecialchars($post['thumbnail']) ?>" alt="<?= htmlspecialchars($post['title']) ?>">
        </div>
        <?php endif; ?>

        <!-- Problem Section -->
        <section class="post-section problem-section">
          <div class="section-label">
            <span class="section-icon">🐛</span>
            <h2>The Problem</h2>
          </div>
          <div class="post-content prose">
            <?= nl2br(htmlspecialchars($post['problem_description'])) ?>
          </div>
          <?php if ($post['environment']): ?>
          <div class="environment-box">
            <strong>🖥️ Environment:</strong>
            <code><?= htmlspecialchars($post['environment']) ?></code>
          </div>
          <?php endif; ?>
        </section>

        <!-- Solution Section -->
        <section class="post-section solution-section">
          <div class="section-label solution-label">
            <span class="section-icon">✅</span>
            <h2>The Solution</h2>
          </div>
          <div class="post-content prose solution-content">
            <?= nl2br(htmlspecialchars($post['solution'])) ?>
          </div>
        </section>

        <!-- Tags -->
        <?php if ($tags): ?>
        <div class="post-tags">
          <?php foreach ($tags as $tag): ?>
          <a href="/search?q=<?= urlencode($tag['name']) ?>" class="tag-chip">#<?= htmlspecialchars($tag['name']) ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Vote Bar -->
        <div class="vote-section">
          <div class="vote-bar">
            <button class="vote-btn upvote-btn <?= $user_vote === 'up' ? 'voted' : '' ?>"
                    data-post-id="<?= $post['id'] ?>" data-type="up">
              <span class="vote-icon">👍</span>
              <span class="vote-count upvote-count"><?= $post['upvotes'] ?></span>
              <span class="vote-label">Helpful</span>
            </button>
            <div class="vote-separator"></div>
            <button class="vote-btn downvote-btn <?= $user_vote === 'down' ? 'voted' : '' ?>"
                    data-post-id="<?= $post['id'] ?>" data-type="down">
              <span class="vote-icon">👎</span>
              <span class="vote-count downvote-count"><?= $post['downvotes'] ?></span>
              <span class="vote-label">Not Helpful</span>
            </button>
          </div>
          <div class="post-stats-bar">
            <span>👁 <?= number_format($post['views'] + 1) ?> views</span>
            <span>💬 <?= $post['comment_count'] ?> comments</span>
            <span>🔖 <?= $post['bookmark_count'] ?> bookmarks</span>
          </div>
        </div>

        <!-- Comments Section -->
        <section class="comments-section" id="comments">
          <h3 class="comments-title">💬 Comments (<?= count($comments) ?>)</h3>

          <?php if ($comment_error): ?>
          <div class="alert alert-error"><?= htmlspecialchars($comment_error) ?></div>
          <?php endif; ?>

          <?php if (isLoggedIn()): ?>
          <form class="comment-form" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="parent_id" id="parent_id" value="">
            <div class="comment-input-wrap">
              <img src="<?= $_SESSION['user_avatar'] ?? '/assets/images/default-avatar.svg' ?>"
                   alt="You" class="comment-avatar">
              <div class="comment-input-inner">
                <textarea name="comment_content" id="comment_content" placeholder="Share your thoughts or additional tips..." rows="3" minlength="10" required></textarea>
                <div class="comment-actions">
                  <span id="reply-indicator" class="reply-indicator hidden"></span>
                  <button type="submit" name="comment" class="btn btn-primary btn-sm">Post Comment</button>
                </div>
              </div>
            </div>
          </form>
          <?php else: ?>
          <div class="login-to-comment">
            <a href="/login?redirect=/post/<?= urlencode($slug) ?>#comments" class="btn btn-primary">Login to Comment</a>
          </div>
          <?php endif; ?>

          <div class="comments-list">
            <?php foreach ($comments as $comment): ?>
            <div class="comment" id="comment-<?= $comment['id'] ?>">
              <img src="<?= $comment['avatar'] ? '/uploads/avatars/'.htmlspecialchars($comment['avatar']) : '/assets/images/default-avatar.svg' ?>"
                   alt="<?= htmlspecialchars($comment['username']) ?>" class="comment-avatar">
              <div class="comment-body">
                <div class="comment-header">
                  <a href="/profile/<?= htmlspecialchars($comment['username']) ?>" class="comment-author">
                    <?= htmlspecialchars($comment['username']) ?>
                  </a>
                  <?php if ($comment['user_role'] === 'admin'): ?>
                  <span class="badge-admin">Admin</span>
                  <?php elseif ($comment['user_role'] === 'moderator'): ?>
                  <span class="badge-mod">Mod</span>
                  <?php endif; ?>
                  <time class="comment-time"><?= timeAgo($comment['created_at']) ?></time>
                </div>
                <p class="comment-content"><?= nl2br(htmlspecialchars($comment['content'])) ?></p>
                <?php if (isLoggedIn()): ?>
                <button class="reply-btn" onclick="setReply(<?= $comment['id'] ?>, '<?= htmlspecialchars($comment['username']) ?>')">↩ Reply</button>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($comments)): ?>
            <div class="no-comments">
              <p>No comments yet. Be the first to share your thoughts!</p>
            </div>
            <?php endif; ?>
          </div>
        </section>

      </article>

      <!-- Sidebar -->
      <aside class="post-sidebar">

        <!-- Quick Stats -->
        <div class="sidebar-card">
          <h4>📊 Post Stats</h4>
          <ul class="stat-list">
            <li><span>Views</span><strong><?= number_format($post['views'] + 1) ?></strong></li>
            <li><span>Helpful votes</span><strong><?= $post['upvotes'] ?></strong></li>
            <li><span>Comments</span><strong><?= $post['comment_count'] ?></strong></li>
            <li><span>Bookmarks</span><strong><?= $post['bookmark_count'] ?></strong></li>
            <li><span>Difficulty</span><strong><?= ucfirst($post['difficulty']) ?></strong></li>
          </ul>
        </div>

        <!-- Related Posts -->
        <?php if ($related): ?>
        <div class="sidebar-card">
          <h4>🔗 Related Posts</h4>
          <div class="related-list">
            <?php foreach ($related as $r): ?>
            <a href="/post/<?= htmlspecialchars($r['slug']) ?>" class="related-item">
              <div class="related-cat" style="background:<?= htmlspecialchars($r['cat_color']) ?>20">
                <?= htmlspecialchars($r['cat_icon']) ?>
              </div>
              <div class="related-info">
                <span class="related-title"><?= htmlspecialchars(substr($r['title'], 0, 55)) ?>...</span>
                <span class="related-meta">👍 <?= $r['upvotes'] ?> · 👁 <?= number_format($r['views']) ?></span>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Author Card -->
        <div class="sidebar-card author-card">
          <h4>👤 About the Author</h4>
          <div class="author-profile">
            <img src="<?= $post['avatar'] ? '/uploads/avatars/'.htmlspecialchars($post['avatar']) : '/assets/images/default-avatar.svg' ?>"
                 alt="<?= htmlspecialchars($post['username']) ?>" class="author-avatar-lg">
            <a href="/profile/<?= htmlspecialchars($post['username']) ?>" class="author-username">
              @<?= htmlspecialchars($post['username']) ?>
            </a>
            <div class="author-rep">⭐ <?= number_format($post['reputation']) ?> reputation</div>
            <a href="/profile/<?= htmlspecialchars($post['username']) ?>" class="btn btn-outline btn-sm btn-full">View Profile</a>
          </div>
        </div>

        <!-- Share -->
        <div class="sidebar-card share-card">
          <h4>📤 Share This</h4>
          <div class="share-buttons">
            <a href="https://twitter.com/intent/tweet?url=<?= urlencode('https://yourdomain.com/post/'.$slug) ?>&text=<?= urlencode($post['title']) ?>" target="_blank" class="share-btn twitter">𝕏 Twitter</a>
            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode('https://yourdomain.com/post/'.$slug) ?>" target="_blank" class="share-btn linkedin">in LinkedIn</a>
            <button onclick="copyLink()" class="share-btn copylink">🔗 Copy Link</button>
          </div>
        </div>

      </aside>
    </div>
  </div>
</div>

<style>
.post-page { padding: 2rem 0 4rem; }
.post-layout { display: grid; grid-template-columns: 1fr 320px; gap: 2rem; align-items: start; }
.post-main { min-width: 0; }
.breadcrumb { display: flex; align-items: center; gap: .5rem; font-size: .85rem; color: var(--text-muted); margin-bottom: 1.5rem; flex-wrap: wrap; }
.breadcrumb a { color: var(--accent); text-decoration: none; }
.post-header { margin-bottom: 1.5rem; }
.post-meta-top { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1rem; }
.category-badge { display: inline-flex; align-items: center; gap: .3rem; padding: .3rem .8rem; border-radius: 20px; border: 1px solid; font-size: .8rem; font-weight: 600; }
.difficulty-badge { padding: .3rem .8rem; border-radius: 20px; font-size: .8rem; font-weight: 600; }
.difficulty-beginner { background: #22c55e20; color: #22c55e; }
.difficulty-intermediate { background: #f59e0b20; color: #f59e0b; }
.difficulty-advanced { background: #ef444420; color: #ef4444; }
.verified-badge { padding: .3rem .8rem; border-radius: 20px; background: #10b98120; color: #10b981; font-size: .8rem; font-weight: 600; }
.post-title { font-size: 2rem; font-weight: 800; line-height: 1.3; color: var(--text); margin: 0 0 1rem; }
.post-author-bar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
.author-info { display: flex; align-items: center; gap: .75rem; }
.author-avatar-sm { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
.author-name { font-weight: 600; color: var(--text); text-decoration: none; }
.author-name:hover { color: var(--accent); }
.author-meta { font-size: .8rem; color: var(--text-muted); display: flex; gap: .4rem; flex-wrap: wrap; }
.dot { opacity: .4; }
.post-actions-bar { display: flex; gap: .5rem; }
.btn-icon { background: var(--bg-card); border: 1px solid var(--border); border-radius: 8px; padding: .5rem .7rem; cursor: pointer; font-size: 1rem; transition: all .2s; text-decoration: none; }
.btn-icon:hover { border-color: var(--accent); }
.post-thumbnail { margin: 1.5rem 0; border-radius: 12px; overflow: hidden; }
.post-thumbnail img { width: 100%; max-height: 400px; object-fit: cover; }
.post-section { margin: 2rem 0; padding: 1.5rem; background: var(--bg-card); border-radius: 12px; border: 1px solid var(--border); }
.section-label { display: flex; align-items: center; gap: .75rem; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border); }
.section-label h2 { font-size: 1.2rem; font-weight: 700; margin: 0; color: var(--text); }
.section-icon { font-size: 1.4rem; }
.problem-section { border-left: 4px solid #ef4444; }
.solution-section { border-left: 4px solid #22c55e; }
.solution-label h2 { color: #22c55e; }
.post-content.prose { font-size: 1rem; line-height: 1.8; color: var(--text); white-space: pre-wrap; }
.environment-box { margin-top: 1rem; padding: .75rem 1rem; background: var(--bg); border-radius: 8px; font-size: .9rem; color: var(--text-muted); }
.environment-box code { font-family: monospace; color: var(--accent); }
.post-tags { display: flex; flex-wrap: wrap; gap: .5rem; margin: 1.5rem 0; }
.tag-chip { padding: .3rem .8rem; background: var(--bg-card); border: 1px solid var(--border); border-radius: 20px; font-size: .8rem; color: var(--text-muted); text-decoration: none; transition: all .2s; }
.tag-chip:hover { border-color: var(--accent); color: var(--accent); }
.vote-section { padding: 1.5rem; background: var(--bg-card); border-radius: 12px; border: 1px solid var(--border); margin: 1.5rem 0; }
.vote-bar { display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem; }
.vote-btn { display: flex; flex-direction: column; align-items: center; gap: .25rem; padding: 1rem 2rem; background: var(--bg); border: 2px solid var(--border); border-radius: 12px; cursor: pointer; transition: all .2s; flex: 1; }
.vote-btn:hover { border-color: var(--accent); }
.vote-btn.voted { background: var(--accent-light); border-color: var(--accent); }
.vote-icon { font-size: 1.5rem; }
.vote-count { font-size: 1.5rem; font-weight: 800; color: var(--text); }
.vote-label { font-size: .75rem; color: var(--text-muted); }
.vote-separator { width: 1px; height: 60px; background: var(--border); }
.post-stats-bar { display: flex; gap: 1.5rem; justify-content: center; font-size: .85rem; color: var(--text-muted); flex-wrap: wrap; }
.comments-section { margin-top: 2rem; }
.comments-title { font-size: 1.3rem; font-weight: 700; margin-bottom: 1.5rem; color: var(--text); }
.comment-form { margin-bottom: 2rem; }
.comment-input-wrap { display: flex; gap: 1rem; }
.comment-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; flex-shrink: 0; }
.comment-input-inner { flex: 1; }
.comment-input-inner textarea { width: 100%; padding: .75rem 1rem; background: var(--bg-card); border: 1px solid var(--border); border-radius: 10px; color: var(--text); font-family: inherit; font-size: .95rem; resize: vertical; transition: border .2s; }
.comment-input-inner textarea:focus { outline: none; border-color: var(--accent); }
.comment-actions { display: flex; justify-content: flex-end; margin-top: .5rem; gap: .5rem; align-items: center; }
.reply-indicator { font-size: .85rem; color: var(--accent); padding: .25rem .75rem; background: var(--accent-light); border-radius: 20px; }
.hidden { display: none; }
.login-to-comment { text-align: center; padding: 1.5rem; background: var(--bg-card); border-radius: 12px; margin-bottom: 1.5rem; }
.comments-list { display: flex; flex-direction: column; gap: 1rem; }
.comment { display: flex; gap: 1rem; }
.comment-body { flex: 1; background: var(--bg-card); border: 1px solid var(--border); border-radius: 10px; padding: 1rem; }
.comment-header { display: flex; align-items: center; gap: .5rem; margin-bottom: .5rem; flex-wrap: wrap; }
.comment-author { font-weight: 600; color: var(--accent); text-decoration: none; font-size: .9rem; }
.comment-time { font-size: .8rem; color: var(--text-muted); margin-left: auto; }
.badge-admin { padding: .1rem .5rem; background: #ef444420; color: #ef4444; border-radius: 4px; font-size: .7rem; font-weight: 700; }
.badge-mod { padding: .1rem .5rem; background: #f59e0b20; color: #f59e0b; border-radius: 4px; font-size: .7rem; font-weight: 700; }
.comment-content { font-size: .9rem; color: var(--text); line-height: 1.7; margin: 0; }
.reply-btn { background: none; border: none; color: var(--accent); font-size: .8rem; cursor: pointer; margin-top: .5rem; padding: 0; }
.reply-btn:hover { text-decoration: underline; }
.no-comments { text-align: center; padding: 2rem; color: var(--text-muted); }
/* Sidebar */
.post-sidebar { display: flex; flex-direction: column; gap: 1.5rem; position: sticky; top: 80px; }
.sidebar-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem; }
.sidebar-card h4 { font-size: 1rem; font-weight: 700; color: var(--text); margin: 0 0 1rem; }
.stat-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .6rem; }
.stat-list li { display: flex; justify-content: space-between; font-size: .9rem; color: var(--text-muted); border-bottom: 1px solid var(--border); padding-bottom: .6rem; }
.stat-list li:last-child { border: none; padding: 0; }
.stat-list strong { color: var(--text); }
.related-list { display: flex; flex-direction: column; gap: .75rem; }
.related-item { display: flex; gap: .75rem; text-decoration: none; padding: .5rem; border-radius: 8px; transition: background .2s; }
.related-item:hover { background: var(--bg); }
.related-cat { width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
.related-info { display: flex; flex-direction: column; gap: .25rem; }
.related-title { font-size: .85rem; color: var(--text); font-weight: 500; line-height: 1.3; }
.related-meta { font-size: .75rem; color: var(--text-muted); }
.author-card .author-profile { display: flex; flex-direction: column; align-items: center; gap: .75rem; text-align: center; }
.author-avatar-lg { width: 70px; height: 70px; border-radius: 50%; object-fit: cover; border: 3px solid var(--accent); }
.author-username { color: var(--text); font-weight: 700; text-decoration: none; }
.author-username:hover { color: var(--accent); }
.author-rep { font-size: .85rem; color: var(--text-muted); }
.btn-full { width: 100%; }
.share-buttons { display: flex; flex-direction: column; gap: .5rem; }
.share-btn { display: block; padding: .6rem; text-align: center; border-radius: 8px; font-size: .85rem; font-weight: 600; text-decoration: none; cursor: pointer; border: none; transition: opacity .2s; }
.share-btn:hover { opacity: .85; }
.share-btn.twitter { background: #000; color: #fff; }
.share-btn.linkedin { background: #0077b5; color: #fff; }
.share-btn.copylink { background: var(--bg); border: 1px solid var(--border); color: var(--text); }
@media (max-width: 900px) {
  .post-layout { grid-template-columns: 1fr; }
  .post-sidebar { position: static; }
  .post-title { font-size: 1.5rem; }
}
</style>

<script>
function setReply(commentId, username) {
    document.getElementById('parent_id').value = commentId;
    const indicator = document.getElementById('reply-indicator');
    indicator.textContent = `Replying to @${username}`;
    indicator.classList.remove('hidden');
    document.getElementById('comment_content').focus();
    document.getElementById('comment_content').scrollIntoView({behavior: 'smooth', block: 'center'});
}
function sharePost() {
    if (navigator.share) {
        navigator.share({ title: <?= json_encode($post['title']) ?>, url: window.location.href });
    } else { copyLink(); }
}
function copyLink() {
    navigator.clipboard.writeText(window.location.href).then(() => {
        window.showToast && window.showToast('Link copied to clipboard!', 'success');
    });
}
</script>

<?php include 'includes/footer.php'; ?>
