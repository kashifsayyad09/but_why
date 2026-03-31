<?php
$pageTitle = 'Share a Solution';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$error = $success = '';
$cats = $categories; // Already fetched in header

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $title       = trim($_POST['title'] ?? '');
        $catId       = (int)($_POST['category_id'] ?? 0);
        $problem     = trim($_POST['problem_description'] ?? '');
        $solution    = trim($_POST['solution'] ?? '');
        $environment = trim($_POST['environment'] ?? '');
        $tags        = trim($_POST['tags'] ?? '');
        $difficulty  = in_array($_POST['difficulty'] ?? '', ['beginner','intermediate','advanced']) ? $_POST['difficulty'] : 'intermediate';
        $timeToSolve = trim($_POST['time_to_solve'] ?? '');

        if (empty($title) || empty($problem) || empty($solution) || !$catId) {
            $error = 'Please fill in all required fields.';
        } elseif (strlen($title) < 10) {
            $error = 'Title must be at least 10 characters.';
        } elseif (strlen($problem) < 50) {
            $error = 'Problem description must be at least 50 characters.';
        } elseif (strlen($solution) < 50) {
            $error = 'Solution must be at least 50 characters.';
        } else {
            // Generate unique slug
            $slug = slugify($title);
            $baseSlug = $slug;
            $i = 1;
            while ($db->fetchOne("SELECT id FROM posts WHERE slug=?", [$slug])) {
                $slug = $baseSlug . '-' . $i++;
            }

            // Handle thumbnail
            $thumbnail = null;
            if (!empty($_FILES['thumbnail']['name'])) {
                $upload = uploadFile($_FILES['thumbnail'], 'thumbnails');
                if ($upload['success']) $thumbnail = $upload['path'];
            }

            $postId = $db->insert(
                "INSERT INTO posts (user_id, category_id, title, slug, problem_description, solution, environment, tags, difficulty, time_to_solve, thumbnail, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,'published')",
                [$_SESSION['user_id'], $catId, $title, $slug, $problem, $solution, $environment, $tags, $difficulty, $timeToSolve, $thumbnail]
            );

            // Update category post count
            $db->execute("UPDATE categories SET post_count=post_count+1 WHERE id=?", [$catId]);

            // Process tags
            if ($tags) {
                foreach (array_slice(explode(',', $tags), 0, 5) as $tag) {
                    $tag = trim(strtolower($tag));
                    if (!$tag) continue;
                    $tagSlug = slugify($tag);
                    $existing = $db->fetchOne("SELECT id FROM tags WHERE slug=?", [$tagSlug]);
                    if ($existing) {
                        $tagId = $existing['id'];
                        $db->execute("UPDATE tags SET post_count=post_count+1 WHERE id=?", [$tagId]);
                    } else {
                        $tagId = $db->insert("INSERT INTO tags (name, slug, post_count) VALUES (?,?,1)", [$tag, $tagSlug]);
                    }
                    $db->execute("INSERT IGNORE INTO post_tags (post_id, tag_id) VALUES (?,?)", [$postId, $tagId]);
                }
            }

            logActivity($_SESSION['user_id'], 'create_post', 'post', $postId);
            header("Location: " . APP_URL . "/post.php?slug=$slug&success=" . urlencode('Solution shared! 🎉'));
            exit;
        }
    }
}
?>

<div class="container" style="max-width:800px">
  <div class="page-layout-full">
    <div style="margin-bottom:24px">
      <a href="<?= APP_URL ?>/index.php" style="color:var(--text-muted);font-size:.875rem"><i class="fas fa-arrow-left"></i> Back</a>
      <h1 style="font-size:1.6rem;font-weight:700;margin-top:12px">Share Your Solution</h1>
      <p class="text-muted">Help others by documenting a problem you've solved.</p>
    </div>

    <?php if ($error): ?>
      <div style="background:rgba(239,68,68,.1);color:var(--danger);border:1px solid rgba(239,68,68,.3);border-radius:10px;padding:14px 16px;margin-bottom:20px;display:flex;gap:8px;align-items:center">
        <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="card">
      <div class="card-body" style="padding:28px">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

        <!-- Title -->
        <div class="form-group">
          <label class="form-label" for="title">Problem Title <span class="required">*</span></label>
          <input type="text" id="title" name="title" class="form-control" data-maxlength="200"
                 placeholder="e.g. 'Docker container can't connect to host network on Ubuntu 22.04'"
                 value="<?= sanitize($_POST['title'] ?? '') ?>" required>
          <div class="form-hint">Be specific. A good title gets more views.</div>
        </div>

        <!-- Category + Difficulty -->
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="category_id">Category <span class="required">*</span></label>
            <select id="category_id" name="category_id" class="form-control" required>
              <option value="">Select a category...</option>
              <?php foreach ($cats as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= (($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                  <?= sanitize($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="difficulty">Difficulty Level</label>
            <select id="difficulty" name="difficulty" class="form-control">
              <option value="beginner" <?= ($_POST['difficulty'] ?? '') === 'beginner' ? 'selected' : '' ?>>🟢 Beginner</option>
              <option value="intermediate" <?= ($_POST['difficulty'] ?? 'intermediate') === 'intermediate' ? 'selected' : '' ?>>🟡 Intermediate</option>
              <option value="advanced" <?= ($_POST['difficulty'] ?? '') === 'advanced' ? 'selected' : '' ?>>🔴 Advanced</option>
            </select>
          </div>
        </div>

        <!-- Problem Description -->
        <div class="form-group">
          <label class="form-label" for="problem_description">
            <i class="fas fa-exclamation-circle" style="color:var(--danger)"></i>
            Problem Description <span class="required">*</span>
          </label>
          <textarea id="problem_description" name="problem_description" class="form-control" rows="6"
                    placeholder="Describe the problem in detail. Include:&#10;- What you were trying to do&#10;- What error/issue you encountered&#10;- What you had already tried&#10;- Environment details (OS, versions, etc.)"
                    required><?= sanitize($_POST['problem_description'] ?? '') ?></textarea>
          <div class="form-hint">Minimum 50 characters. You can use plain text or markdown.</div>
        </div>

        <!-- Solution -->
        <div class="form-group">
          <label class="form-label" for="solution">
            <i class="fas fa-check-circle" style="color:var(--success)"></i>
            Solution / Fix <span class="required">*</span>
          </label>
          <textarea id="solution" name="solution" class="form-control" rows="8"
                    placeholder="Explain your solution step by step:&#10;1. First do this...&#10;2. Then...&#10;&#10;Include commands, configs, or code snippets wrapped in backticks (```)."
                    required><?= sanitize($_POST['solution'] ?? '') ?></textarea>
        </div>

        <!-- Environment -->
        <div class="form-group">
          <label class="form-label" for="environment">Environment / Context</label>
          <input type="text" id="environment" name="environment" class="form-control"
                 placeholder="e.g. Ubuntu 22.04, Docker 24.0, Python 3.11, AWS EC2 t3.medium"
                 value="<?= sanitize($_POST['environment'] ?? '') ?>">
        </div>

        <!-- Tags + Time -->
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="tagInput">Tags</label>
            <div id="tagsContainer" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;padding:8px;background:var(--bg-input);border:1.5px solid var(--border);border-radius:10px;min-height:42px">
              <input type="text" id="tagInput" placeholder="Type tag, press Enter or comma..." style="border:none;outline:none;background:transparent;color:var(--text);font-size:.9rem;flex:1;min-width:120px">
            </div>
            <input type="hidden" id="tagsHidden" name="tags">
            <div class="form-hint">Up to 5 tags (e.g. docker, kubernetes, nginx)</div>
          </div>
          <div class="form-group">
            <label class="form-label" for="time_to_solve">Time to Solve</label>
            <input type="text" id="time_to_solve" name="time_to_solve" class="form-control"
                   placeholder="e.g. 2 hours, 3 days"
                   value="<?= sanitize($_POST['time_to_solve'] ?? '') ?>">
          </div>
        </div>

        <!-- Thumbnail -->
        <div class="form-group">
          <label class="form-label" for="thumbnail">Thumbnail Image (optional)</label>
          <input type="file" id="thumbnail" name="thumbnail" accept="image/*" class="form-control">
          <div class="form-hint">JPEG/PNG/WebP, max 5MB</div>
        </div>

        <div style="display:flex;gap:12px;justify-content:flex-end;border-top:1px solid var(--border);padding-top:20px;margin-top:8px">
          <a href="<?= APP_URL ?>/index.php" class="btn btn-ghost">Cancel</a>
          <button type="submit" class="btn btn-primary btn-lg">
            <i class="fas fa-paper-plane"></i> Publish Solution
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
