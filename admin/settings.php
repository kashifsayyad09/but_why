<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf($_POST['csrf_token'] ?? '')) {
    foreach ($_POST as $key => $value) {
        if ($key === 'csrf_token') continue;
        $existing = $db->fetchOne("SELECT id FROM settings WHERE `key`=?", [$key]);
        if ($existing) {
            $db->execute("UPDATE settings SET `value`=? WHERE `key`=?", [sanitize($value), $key]);
        } else {
            $db->insert('settings', ['key' => $key, 'value' => sanitize($value)]);
        }
    }
    $msg = 'Settings saved successfully.';
}

// Load all settings
$settings_raw = $db->fetchAll("SELECT `key`, `value` FROM settings");
$settings = [];
foreach ($settings_raw as $s) $settings[$s['key']] = $s['value'];
$get = fn($k, $d='') => $settings[$k] ?? $d;

$csrf_token = generateCsrf();
include 'header-admin.php';
?>

<div class="admin-page-header">
  <h1>⚙️ Site Settings</h1>
</div>

<?php if (isset($msg)): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<form method="POST">
  <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

  <div class="settings-grid">
    <!-- General -->
    <div class="settings-card">
      <h3>🌐 General</h3>
      <div class="form-group">
        <label>Site Name</label>
        <input type="text" name="site_name" value="<?= htmlspecialchars($get('site_name','TechSolver')) ?>">
      </div>
      <div class="form-group">
        <label>Tagline</label>
        <input type="text" name="site_tagline" value="<?= htmlspecialchars($get('site_tagline','Share & Solve Tech Problems')) ?>">
      </div>
      <div class="form-group">
        <label>Site URL</label>
        <input type="url" name="site_url" value="<?= htmlspecialchars($get('site_url','https://yourdomain.com')) ?>">
      </div>
      <div class="form-group">
        <label>Admin Email</label>
        <input type="email" name="admin_email" value="<?= htmlspecialchars($get('admin_email','admin@techsolver.com')) ?>">
      </div>
    </div>

    <!-- Posts -->
    <div class="settings-card">
      <h3>📝 Posts</h3>
      <div class="form-group">
        <label>Posts per page</label>
        <input type="number" name="posts_per_page" value="<?= htmlspecialchars($get('posts_per_page','12')) ?>" min="4" max="50">
      </div>
      <div class="form-group">
        <label>Post moderation</label>
        <select name="post_moderation">
          <option value="auto" <?= $get('post_moderation')==='auto'?'selected':'' ?>>Auto-publish</option>
          <option value="manual" <?= $get('post_moderation')==='manual'?'selected':'' ?>>Manual review</option>
        </select>
      </div>
      <div class="form-group">
        <label>Max tags per post</label>
        <input type="number" name="max_tags" value="<?= htmlspecialchars($get('max_tags','5')) ?>" min="1" max="20">
      </div>
      <div class="form-group">
        <label>Max file upload size (MB)</label>
        <input type="number" name="max_upload_mb" value="<?= htmlspecialchars($get('max_upload_mb','5')) ?>" min="1" max="50">
      </div>
    </div>

    <!-- Registration -->
    <div class="settings-card">
      <h3>👥 Registration</h3>
      <div class="form-group">
        <label>Allow registration</label>
        <select name="allow_registration">
          <option value="1" <?= $get('allow_registration','1')==='1'?'selected':'' ?>>Yes</option>
          <option value="0" <?= $get('allow_registration','1')==='0'?'selected':'' ?>>No</option>
        </select>
      </div>
      <div class="form-group">
        <label>Email verification</label>
        <select name="email_verification">
          <option value="0" <?= $get('email_verification','0')==='0'?'selected':'' ?>>Disabled</option>
          <option value="1" <?= $get('email_verification','0')==='1'?'selected':'' ?>>Required</option>
        </select>
      </div>
      <div class="form-group">
        <label>Default user role</label>
        <select name="default_role">
          <option value="user" <?= $get('default_role','user')==='user'?'selected':'' ?>>User</option>
          <option value="moderator" <?= $get('default_role','user')==='moderator'?'selected':'' ?>>Moderator</option>
        </select>
      </div>
    </div>

    <!-- SEO -->
    <div class="settings-card">
      <h3>🔍 SEO</h3>
      <div class="form-group">
        <label>Meta Description</label>
        <textarea name="meta_description" rows="3"><?= htmlspecialchars($get('meta_description','TechSolver - Share and discover solutions to tech problems')) ?></textarea>
      </div>
      <div class="form-group">
        <label>Meta Keywords</label>
        <input type="text" name="meta_keywords" value="<?= htmlspecialchars($get('meta_keywords','tech, devops, programming, solutions')) ?>">
      </div>
      <div class="form-group">
        <label>Google Analytics ID</label>
        <input type="text" name="ga_id" placeholder="G-XXXXXXXXXX" value="<?= htmlspecialchars($get('ga_id','')) ?>">
      </div>
    </div>

    <!-- Maintenance -->
    <div class="settings-card">
      <h3>🔧 Maintenance</h3>
      <div class="form-group">
        <label>Maintenance mode</label>
        <select name="maintenance_mode">
          <option value="0" <?= $get('maintenance_mode','0')==='0'?'selected':'' ?>>Off</option>
          <option value="1" <?= $get('maintenance_mode','0')==='1'?'selected':'' ?>>On</option>
        </select>
      </div>
      <div class="form-group">
        <label>Maintenance message</label>
        <textarea name="maintenance_msg" rows="2"><?= htmlspecialchars($get('maintenance_msg','We are currently under maintenance. Please check back soon.')) ?></textarea>
      </div>
    </div>
  </div>

  <div style="margin-top:2rem">
    <button type="submit" class="btn btn-primary">💾 Save All Settings</button>
  </div>
</form>

<style>
.settings-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 1.5rem; }
.settings-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 1.5rem; }
.settings-card h3 { font-size: 1rem; font-weight: 700; color: var(--text); margin: 0 0 1.25rem; padding-bottom: .75rem; border-bottom: 1px solid var(--border); }
.form-group { margin-bottom: 1rem; }
.form-group label { display: block; font-size: .85rem; font-weight: 600; color: var(--text-muted); margin-bottom: .35rem; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: .6rem .9rem; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--text); font-size: .9rem; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--accent); }
</style>

<?php include 'footer-admin.php'; ?>
