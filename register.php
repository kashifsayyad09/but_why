<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) { header('Location: ' . APP_URL . '/index.php'); exit; }

$error = $success = '';
$fields = ['username' => '', 'email' => '', 'full_name' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $error = 'Invalid security token.'; }
    else {
        $fields['username']  = trim($_POST['username'] ?? '');
        $fields['email']     = trim($_POST['email'] ?? '');
        $fields['full_name'] = trim($_POST['full_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (empty($fields['username']) || empty($fields['email']) || empty($password)) {
            $error = 'Please fill in all required fields.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $fields['username'])) {
            $error = 'Username: 3-20 chars, letters/numbers/underscore only.';
        } elseif (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (!isset($_POST['terms'])) {
            $error = 'Please agree to the Terms of Service.';
        } else {
            $result = registerUser($fields['username'], $fields['email'], $password, $fields['full_name']);
            if ($result['success']) {
                header('Location: ' . APP_URL . '/index.php?success=' . urlencode('Welcome to TechSolver! 🎉'));
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}
$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= getUserTheme() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card" style="max-width:480px">
    <div class="auth-logo">
      <a href="<?= APP_URL ?>/index.php">
        <div class="logo-icon"><i class="fas fa-bolt"></i></div>
        <div>Tech<strong>Solver</strong></div>
      </a>
    </div>
    <h2 class="auth-title">Create your account</h2>
    <p class="auth-subtitle">Join thousands of tech professionals sharing solutions.</p>

    <?php if ($error): ?>
      <div class="alert" style="background:rgba(239,68,68,.1);color:var(--danger);border:1px solid rgba(239,68,68,.3);border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:.875rem;display:flex;gap:8px;align-items:flex-start">
        <i class="fas fa-exclamation-circle" style="margin-top:2px"></i> <?= sanitize($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="username">Username <span class="required">*</span></label>
          <div class="input-icon-wrap">
            <span class="input-icon"><i class="fas fa-at"></i></span>
            <input type="text" id="username" name="username" class="form-control"
                   placeholder="cooldev42" value="<?= sanitize($fields['username']) ?>"
                   pattern="[a-zA-Z0-9_]{3,20}" required>
          </div>
          <div class="form-hint">3-20 chars, letters/numbers/_</div>
        </div>
        <div class="form-group">
          <label class="form-label" for="full_name">Full Name</label>
          <div class="input-icon-wrap">
            <span class="input-icon"><i class="fas fa-user"></i></span>
            <input type="text" id="full_name" name="full_name" class="form-control"
                   placeholder="John Doe" value="<?= sanitize($fields['full_name']) ?>">
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="email">Email Address <span class="required">*</span></label>
        <div class="input-icon-wrap">
          <span class="input-icon"><i class="fas fa-envelope"></i></span>
          <input type="email" id="email" name="email" class="form-control"
                 placeholder="you@email.com" value="<?= sanitize($fields['email']) ?>"
                 autocomplete="email" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password <span class="required">*</span></label>
        <div class="input-icon-wrap pass-wrap">
          <span class="input-icon"><i class="fas fa-lock"></i></span>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="Min. 8 characters" autocomplete="new-password" required>
          <button type="button" class="pass-toggle"><i class="far fa-eye"></i></button>
        </div>
        <!-- Password strength -->
        <div id="passStrength" style="margin-top:6px;height:4px;border-radius:2px;background:var(--border);overflow:hidden">
          <div id="passBar" style="height:100%;width:0;border-radius:2px;transition:all .3s"></div>
        </div>
        <div id="passLabel" class="form-hint"></div>
      </div>

      <div class="form-group">
        <label class="form-label" for="confirm_password">Confirm Password <span class="required">*</span></label>
        <div class="input-icon-wrap pass-wrap">
          <span class="input-icon"><i class="fas fa-lock"></i></span>
          <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                 placeholder="Repeat your password" required>
          <button type="button" class="pass-toggle"><i class="far fa-eye"></i></button>
        </div>
      </div>

      <div style="margin-bottom:18px">
        <label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;font-size:.85rem;line-height:1.5">
          <input type="checkbox" name="terms" style="width:16px;height:16px;border-radius:4px;accent-color:var(--accent);flex-shrink:0;margin-top:2px" required>
          I agree to the <a href="<?= APP_URL ?>/terms.php" target="_blank">Terms of Service</a> and <a href="<?= APP_URL ?>/privacy.php" target="_blank">Privacy Policy</a>
        </label>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px">
        <i class="fas fa-user-plus"></i> Create Account
      </button>
    </form>

    <div class="auth-footer">Already have an account? <a href="<?= APP_URL ?>/login.php">Login here</a></div>
    <div style="text-align:center;margin-top:12px">
      <a href="<?= APP_URL ?>/index.php" style="font-size:.82rem;color:var(--text-muted)">
        <i class="fas fa-arrow-left"></i> Back to home
      </a>
    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script>
// Password strength indicator
document.getElementById('password')?.addEventListener('input', function() {
  const v = this.value;
  let score = 0;
  if (v.length >= 8) score++;
  if (/[A-Z]/.test(v)) score++;
  if (/[0-9]/.test(v)) score++;
  if (/[^A-Za-z0-9]/.test(v)) score++;
  const colors = ['#ef4444','#f59e0b','#10b981','#059669'];
  const labels = ['Weak','Fair','Good','Strong'];
  const bar = document.getElementById('passBar');
  const label = document.getElementById('passLabel');
  bar.style.width = (score * 25) + '%';
  bar.style.background = colors[score-1] || 'var(--border)';
  label.textContent = score > 0 ? labels[score-1] : '';
  label.style.color = colors[score-1] || 'var(--text-muted)';
});
</script>
</body>
</html>
