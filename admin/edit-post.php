<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireLogin();

$db = Database::getInstance();
$post_id = intval($_GET['id'] ?? 0);
$post = $db->fetchOne("SELECT * FROM posts WHERE id=?", [$post_id]);

if (!$post || ($post['user_id'] !== $_SESSION['user_id'] && !isAdmin())) {
    header('Location: /');
    exit;
}

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf($_POST['csrf_token'] ?? '')) {
    $title       = sanitize($_POST['title'] ?? '');
    $cat_id      = intval($_POST['category_id'] ?? 0);
    $difficulty  = in_array($_POST['difficulty'] ?? '', ['beginner','intermediate','advanced']) ? $_POST['difficulty'] : 'beginner';
    $problem     = sanitize($_POST['problem_description'] ?? '');
    $solution    = sanitize($_POST['solution'] ?? '');
    $environment = sanitize($_POST['environment'] ?? '');
    $time_solve  = sanitize($_POST['time_to_solve'] ?? '');
    $tags_raw    = sanitize($_POST['tags'] ?? '');
    $status      = isAdmin() && in_array($_POST['status'] ?? '', ['published','pending','rejected']) ? $_POST['status'] : $post['status'];

    if (!$title || !$problem || !$solution || !$cat_id) {
        $err = 'Title, category, problem, and solution are required.';
    } else {
        $new_slug = slugify($title);
        // Handle thumbnail
        $thumbnail = $post['thumbnail'];
        if (!empty($_FILES['thumbnail']['name'])) {
            $result = uploadFile($_FILES['thumbnail'], 'thumbnails', ['jpg','jpeg','png','gif','webp'], 5);
            if ($result['success']) $thumbnail = $result['filename'];
            else $err = $result['error'];
        }

        if (!$err) {
            $db->execute(
                "UPDATE posts SET title=?,slug=?,category_id=?,difficulty=?,problem_description=?,solution=?,environment=?,time_to_solve=?,tags=?,thumbnail=?,status=? WHERE id=?",
                [$title, $new_slug, $cat_id, $difficulty, $problem, $solution, $environment, $time_solve, $tags_raw, $thumbnail, $status, $post_id]
            );
            // Update tags
            $db->execute("DELETE FROM post_tags WHERE post_id=?", [$post_id]);
            foreach (array_slice(array_filter(array_map('trim', explode(',', $tags_raw))), 0, 5) as $tag_name) {
                $tag = $db->fetchOne("SELECT id FROM tags WHERE slug=?", [slugify($tag_name)]);
                if (!$tag) $tag_id = $db->insert('tags', ['name' => $tag_name, 'slug' => slugify($tag_name)]);
                else $tag_id = $tag['id'];
                $db->insert('post_tags', ['post_id' => $post_id, 'tag_id' => $tag_id]);
            }
            $post = $db->fetchOne("SELECT * FROM posts WHERE id=?", [$post_id]);
            $msg = 'Post updated!';
        }
    }
}

$categories = $db->fetchAll("SELECT * FROM categories WHERE is_active=1 ORDER BY name");
$csrf_token = generateCsrf();
$page_title = 'Edit Post | TechSolver Admin';
include 'header-admin.php';
?>

<div class="admin-page-header">
  <h1>✏️ Edit Post</h1>
  <a href="/post/<?= htmlspecialchars($post['slug']) ?>" target="_blank" class="btn btn-outline btn-sm">View Live →</a>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="edit-form">
  <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

  <div class="form-group">
    <label>Title *</label>
    <input type="text" name="title" value="<?= htmlspecialchars($post['title']) ?>" required>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label>Category *</label>
      <select name="category_id" required>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>" <?= $post['category_id']==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['icon'].' '.$cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Difficulty</label>
      <select name="difficulty">
        <?php foreach (['beginner','intermediate','advanced'] as $d): ?>
        <option value="<?= $d ?>" <?= $post['difficulty']===$d?'selected':'' ?>><?= ucfirst($d) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if (isAdmin()): ?>
    <div class="form-group">
      <label>Status</label>
      <select name="status">
        <?php foreach (['published','pending','rejected'] as $s): ?>
        <option value="<?= $s ?>" <?= $post['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
  </div>

  <div class="form-group">
    <label>Problem Description *</label>
    <textarea name="problem_description" rows="6" required><?= htmlspecialchars($post['problem_description']) ?></textarea>
  </div>

  <div class="form-group">
    <label>Solution *</label>
    <textarea name="solution" rows="8" required><?= htmlspecialchars($post['solution']) ?></textarea>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label>Environment</label>
      <input type="text" name="environment" value="<?= htmlspecialchars($post['environment'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label>Time to Solve</label>
      <input type="text" name="time_to_solve" value="<?= htmlspecialchars($post['time_to_solve'] ?? '') ?>">
    </div>
  </div>

  <div class="form-group">
    <label>Tags (comma-separated, max 5)</label>
    <input type="text" name="tags" value="<?= htmlspecialchars($post['tags'] ?? '') ?>">
  </div>

  <div class="form-group">
    <label>Thumbnail</label>
    <?php if ($post['thumbnail']): ?>
    <div style="margin-bottom:.75rem"><img src="/uploads/thumbnails/<?= htmlspecialchars($post['thumbnail']) ?>" style="max-height:120px;border-radius:8px"></div>
    <?php endif; ?>
    <input type="file" name="thumbnail" accept="image/*">
  </div>

  <div style="display:flex;gap:1rem;flex-wrap:wrap">
    <button type="submit" class="btn btn-primary">💾 Save Changes</button>
    <a href="<?= isAdmin() ? '/admin/posts.php' : '/my-posts.php' ?>" class="btn btn-outline">Cancel</a>
  </div>
</form>

<style>
.edit-form { max-width: 800px; background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px; padding: 2rem; }
.form-row { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; }
.form-group { margin-bottom: 1.25rem; }
.form-group label { display: block; font-size: .88rem; font-weight: 600; color: var(--text-muted); margin-bottom: .35rem; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: .65rem .9rem; background: var(--bg); border: 1px solid var(--border); border-radius: 10px; color: var(--text); font-size: .9rem; }
.form-group textarea { font-family: inherit; resize: vertical; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--accent); }
</style>

<?php include 'footer-admin.php'; ?>
