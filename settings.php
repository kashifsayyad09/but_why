<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$db = Database::getInstance();
$user = $db->fetchOne("SELECT * FROM users WHERE id=?", [$_SESSION['user_id']]);
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf($_POST['csrf_token'] ?? '')) { $err = 'Invalid request.'; }
    else {
        $tab = $_POST['tab'] ?? 'profile';

        if ($tab === 'profile') {
            $bio      = sanitize($_POST['bio'] ?? '');
            $location = sanitize($_POST['location'] ?? '');
            $website  = sanitize($_POST['website'] ?? '');
            $github   = sanitize($_POST['github'] ?? '');
            $twitter  = sanitize($_POST['twitter'] ?? '');

            // Handle avatar upload
            $avatar = $user['avatar'];
            if (!empty($_FILES['avatar']['name'])) {
                $result = uploadFile($_FILES['avatar'], 'avatars', ['jpg','jpeg','png','gif','webp'], 2);
                if ($result['success']) { $avatar = $result['filename']; }
                else { $err = $result['error']; }
            }

            if (!$err) {
                $db->execute(
                    "UPDATE users SET bio=?,location=?,website=?,github=?,twitter=?,avatar=? WHERE id=?",
                    [$bio, $location, $website, $github, $twitter, $avatar, $_SESSION['user_id']]
                );
                $_SESSION['user_avatar'] = $avatar;
                $user = $db->fetchOne("SELECT * FROM users WHERE id=?", [$_SESSION['user_id']]);
                $msg = 'Profile updated successfully!';
            }
        } elseif ($tab === 'password') {
            $current = $_POST['current_password'] ?? '';
            $new     = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if (!password_verify($current, $user['password'])) {
                $err = 'Current password is incorrect.';
            } elseif (strlen($new) < 8) {
                $err = 'New password must be at least 8 characters.';
            } elseif ($new !== $confirm) {
                $err = 'New passwords do not match.';
            } else {
                $db->execute("UPDATE users SET password=? WHERE id=?",
                    [password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]), $_SESSION['user_id']]);
                $msg = 'Password changed successfully!';
            }
        } elseif ($tab === 'account') {
            $email = sanitize($_POST['email'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $err = 'Invalid email address.';
            } elseif ($email !== $user['email']) {
                $exists = $db->fetchOne("SELECT id FROM users WHERE email=? AND id!=?", [$email, $_SESSION['user_id']]);
                if ($exists) { $err = 'Email already in use.'; }
                else {
                    $db->execute("UPDATE users SET email=? WHERE id=?", [$email, $_SESSION['user_id']]);
                    $user['email'] = $email;
                    $msg = 'Email updated!';
                }
            }
        }
    }
}

$active_tab = $_GET['tab'] ?? 'profile';
$csrf_token = generateCsrf();
$page_title = 'Settings | TechSolver';
include 'includes/header.php';
?>

<div class="settings-page">
  <div class="container">
    <h1 class="page-h1">⚙️ Account Settings</h1>

    <div class="settings-layout">
      <!-- Tabs -->
      <nav class="settings-nav">
        <a href="?tab=profile" class="snav-link <?= $active_tab==='profile'?'active':'' ?>">👤 Profile</a>
        <a href="?tab=password" class="snav-link <?= $active_tab==='password'?'active':'' ?>">🔒 Password</a>
        <a href="?tab=account" class="snav-link <?= $active_tab==='account'?'active':'' ?>">📧 Account</a>
      </nav>

      <div class="settings-content">
        <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

        <!-- Profile Tab -->
        <?php if ($active_tab === 'profile'): ?>
        <form method="POST" enctype="multipart/form-data" class="settings-form">
          <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
          <input type="hidden" name="tab" value="profile">

          <div class="avatar-upload-section">
            <img src="<?= $user['avatar'] ? '/uploads/avatars/'.htmlspecialchars($user['avatar']) : '/assets/images/default-avatar.svg' ?>"
                 alt="Avatar" class="avatar-preview" id="avatar-preview">
            <div class="avatar-upload-info">
              <label class="btn btn-outline btn-sm" for="avatar">📷 Change Avatar</label>
              <input type="file" name="avatar" id="avatar" accept="image/*" style="display:none" onchange="previewAvatar(this)">
              <p>Max 2MB · JPG, PNG, GIF, WebP</p>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Username (cannot change)</label>
              <input type="text" value="<?= htmlspecialchars($user['username']) ?>" disabled>
            </div>
          </div>
          <div class="form-group">
            <label>Bio</label>
            <textarea name="bio" rows="3" placeholder="Tell the community about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Location</label>
              <input type="text" name="location" value="<?= htmlspecialchars($user['location'] ?? '') ?>" placeholder="City, Country">
            </div>
            <div class="form-group">
              <label>Website</label>
              <input type="url" name="website" value="<?= htmlspecialchars($user['website'] ?? '') ?>" placeholder="https://yoursite.com">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>GitHub Username</label>
              <input type="text" name="github" value="<?= htmlspecialchars($user['github'] ?? '') ?>" placeholder="yourusername">
            </div>
            <div class="form-group">
              <label>Twitter Handle</label>
              <input type="text" name="twitter" value="<?= htmlspecialchars($user['twitter'] ?? '') ?>" placeholder="@handle">
            </div>
          </div>
          <button type="submit" class="btn btn-primary">💾 Save Profile</button>
        </form>

        <!-- Password Tab -->
        <?php elseif ($active_tab === 'password'): ?>
        <form method="POST" class="settings-form">
          <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
          <input type="hidden" name="tab" value="password">
          <div class="form-group">
            <label>Current Password *</label>
            <input type="password" name="current_password" required>
          </div>
          <div class="form-group">
            <label>New Password *</label>
            <input type="password" name="new_password" required minlength="8">
          </div>
          <div class="form-group">
            <label>Confirm New Password *</label>
            <input type="password" name="confirm_password" required minlength="8">
          </div>
          <button type="submit" class="btn btn-primary">🔒 Change Password</button>
        </form>

        <!-- Account Tab -->
        <?php elseif ($active_tab === 'account'): ?>
        <form method="POST" class="settings-form">
          <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
          <input type="hidden" name="tab" value="account">
          <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
          </div>
          <button type="submit" class="btn btn-primary">📧 Update Email</button>
        </form>
        <hr style="margin:2rem 0;border-color:var(--border)">
        <div class="danger-zone">
          <h3>⚠️ Danger Zone</h3>
          <p>Deleting your account is permanent and cannot be undone. All your posts and comments will be removed.</p>
          <button class="btn" style="background:#ef444420;color:#ef4444;border:1px solid #ef444440" onclick="return confirm('Are you absolutely sure? This cannot be undone.')">Delete My Account</button>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<style>
.settings-page { padding: 2rem 0 4rem; }
.page-h1 { font-size: 1.8rem; font-weight: 800; color: var(--text); margin-bottom: 2rem; }
.settings-layout { display: grid; grid-template-columns: 200px 1fr; gap: 2rem; }
.settings-nav { display: flex; flex-direction: column; gap: .25rem; }
.snav-link { padding: .7rem 1rem; border-radius: 10px; color: var(--text-muted); text-decoration: none; font-weight: 500; font-size: .9rem; transition: all .2s; }
.snav-link:hover { background: var(--bg-card); color: var(--text); }
.snav-link.active { background: var(--accent-light); color: var(--accent); font-weight: 600; }
.settings-content { background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px; padding: 2rem; }
.settings-form { max-width: 560px; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.form-group { margin-bottom: 1.25rem; }
.form-group label { display: block; font-size: .88rem; font-weight: 600; color: var(--text-muted); margin-bottom: .35rem; }
.form-group input, .form-group textarea { width: 100%; padding: .65rem .9rem; background: var(--bg); border: 1px solid var(--border); border-radius: 10px; color: var(--text); font-size: .9rem; transition: border .2s; }
.form-group input:focus, .form-group textarea:focus { outline: none; border-color: var(--accent); }
.form-group input:disabled { opacity: .5; cursor: not-allowed; }
.avatar-upload-section { display: flex; align-items: center; gap: 1.5rem; margin-bottom: 1.5rem; padding: 1.25rem; background: var(--bg); border-radius: 12px; border: 1px solid var(--border); }
.avatar-preview { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid var(--accent); }
.avatar-upload-info p { font-size: .8rem; color: var(--text-muted); margin: .5rem 0 0; }
.alert { padding: .75rem 1rem; border-radius: 8px; margin-bottom: 1.25rem; font-size: .9rem; }
.alert-success { background: #22c55e20; border: 1px solid #22c55e40; color: #22c55e; }
.alert-error { background: #ef444420; border: 1px solid #ef444440; color: #ef4444; }
.danger-zone h3 { color: #ef4444; margin-bottom: .5rem; }
.danger-zone p { color: var(--text-muted); font-size: .9rem; margin-bottom: 1rem; }
@media(max-width:700px) {
  .settings-layout { grid-template-columns: 1fr; }
  .settings-nav { flex-direction: row; overflow-x: auto; }
  .form-row { grid-template-columns: 1fr; }
}
</style>
<script>
function previewAvatar(input) {
    if (input.files?.[0]) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById('avatar-preview').src = e.target.result;
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
<?php include 'includes/footer.php'; ?>
