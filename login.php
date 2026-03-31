<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (empty($email) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            $result = loginUser($email, $password);
            if ($result['success']) {
                $redirect = $_SESSION['redirect_after_login'] ?? APP_URL . '/index.php';
                unset($_SESSION['redirect_after_login']);
                header('Location: ' . $redirect);
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}

$csrf = generateCSRF();
$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= getUserTheme() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <a href="<?= APP_URL ?>/index.php">
        <div class="logo-icon"><i class="fas fa-bolt"></i></div>
        <div>Tech<strong>Solver</strong></div>
      </a>
    </div>

    <h2 class="auth-title">Welcome back</h2>
    <p class="auth-subtitle">Login to your account to share and discover solutions.</p>

    <?php if ($error): ?>
      <div class="alert" style="background:rgba(239,68,68,.1);color:var(--danger);border:1px solid rgba(239,68,68,.3);border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:.875rem;display:flex;gap:8px;align-items:center">
        <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert" style="background:rgba(16,185,129,.1);color:var(--success);border:1px solid rgba(16,185,129,.3);border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:.875rem;display:flex;gap:8px;align-items:center">
        <i class="fas fa-check-circle"></i> <?= sanitize($success) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

      <div class="form-group">
        <label class="form-label" for="email">Email or Username</label>
        <div class="input-icon-wrap">
          <span class="input-icon"><i class="fas fa-user"></i></span>
          <input type="text" id="email" name="email" class="form-control"
                 placeholder="you@email.com or username"
                 value="<?= sanitize($_POST['email'] ?? '') ?>"
                 autocomplete="username" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">
          Password
          <a href="<?= APP_URL ?>/forgot-password.php" style="float:right;font-size:.8rem;color:var(--accent)">Forgot password?</a>
        </label>
        <div class="input-icon-wrap pass-wrap">
          <span class="input-icon"><i class="fas fa-lock"></i></span>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="••••••••" autocomplete="current-password" required>
          <button type="button" class="pass-toggle"><i class="far fa-eye"></i></button>
        </div>
      </div>

      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:.85rem">
          <input type="checkbox" name="remember" style="width:16px;height:16px;border-radius:4px;accent-color:var(--accent)">
          Remember me for 30 days
        </label>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px">
        <i class="fas fa-sign-in-alt"></i> Login
      </button>
    </form>

    <div class="auth-footer">
      Don't have an account? <a href="<?= APP_URL ?>/register.php">Sign up free</a>
    </div>

    <div style="text-align:center;margin-top:20px">
      <a href="<?= APP_URL ?>/index.php" style="font-size:.82rem;color:var(--text-muted)">
        <i class="fas fa-arrow-left"></i> Back to home
      </a>
    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
