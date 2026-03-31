<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Admin Dashboard';

// Stats
$stats = [
    'users'    => $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE is_active=1")['c'],
    'posts'    => $db->fetchOne("SELECT COUNT(*) as c FROM posts WHERE status='published'")['c'],
    'comments' => $db->fetchOne("SELECT COUNT(*) as c FROM comments")['c'],
    'views'    => $db->fetchOne("SELECT SUM(views) as c FROM posts")['c'] ?? 0,
    'today_users' => $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE DATE(created_at)=CURDATE()")['c'],
    'today_posts' => $db->fetchOne("SELECT COUNT(*) as c FROM posts WHERE DATE(created_at)=CURDATE()")['c'],
    'flagged'  => $db->fetchOne("SELECT COUNT(*) as c FROM posts WHERE status='flagged'")['c'],
    'pending'  => $db->fetchOne("SELECT COUNT(*) as c FROM posts WHERE status='draft'")['c'],
];

// Recent posts
$recentPosts = $db->fetchAll("SELECT p.*, u.username, c.name as cat_name FROM posts p JOIN users u ON p.user_id=u.id JOIN categories c ON p.category_id=c.id ORDER BY p.created_at DESC LIMIT 8");

// Recent users
$recentUsers = $db->fetchAll("SELECT * FROM users ORDER BY created_at DESC LIMIT 6");

// Activity log
$recentActivity = $db->fetchAll("SELECT a.*, u.username FROM activity_log a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.created_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= getUserTheme() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?> | TechSolver Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
</head>
<body>
<div class="admin-layout">

  <!-- Admin Sidebar -->
  <aside class="admin-sidebar">
    <div class="admin-sidebar-header">
      <div class="logo-icon" style="width:30px;height:30px;font-size:.8rem"><i class="fas fa-shield-alt"></i></div>
      <span>Admin Panel</span>
    </div>
    <nav class="admin-sidebar-nav">
      <div class="admin-nav-section">Overview</div>
      <a href="<?= APP_URL ?>/admin/index.php" class="admin-nav-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
      <a href="<?= APP_URL ?>/admin/analytics.php" class="admin-nav-link"><i class="fas fa-chart-bar"></i> Analytics</a>
      
      <div class="admin-nav-section">Content</div>
      <a href="<?= APP_URL ?>/admin/posts.php" class="admin-nav-link"><i class="fas fa-file-alt"></i> Posts <span class="admin-badge"><?= $stats['flagged'] ?></span></a>
      <a href="<?= APP_URL ?>/admin/categories.php" class="admin-nav-link"><i class="fas fa-layer-group"></i> Categories</a>
      <a href="<?= APP_URL ?>/admin/comments.php" class="admin-nav-link"><i class="fas fa-comments"></i> Comments</a>
      <a href="<?= APP_URL ?>/admin/tags.php" class="admin-nav-link"><i class="fas fa-tags"></i> Tags</a>
      
      <div class="admin-nav-section">Users</div>
      <a href="<?= APP_URL ?>/admin/users.php" class="admin-nav-link"><i class="fas fa-users"></i> Users</a>
      <a href="<?= APP_URL ?>/admin/roles.php" class="admin-nav-link"><i class="fas fa-user-shield"></i> Roles</a>
      
      <div class="admin-nav-section">System</div>
      <a href="<?= APP_URL ?>/admin/settings.php" class="admin-nav-link"><i class="fas fa-cog"></i> Settings</a>
      <a href="<?= APP_URL ?>/admin/activity-log.php" class="admin-nav-link"><i class="fas fa-history"></i> Activity Log</a>
      <a href="<?= APP_URL ?>/admin/database.php" class="admin-nav-link"><i class="fas fa-database"></i> Database</a>
      
      <div class="admin-nav-section">Account</div>
      <a href="<?= APP_URL ?>/index.php" class="admin-nav-link"><i class="fas fa-home"></i> View Site</a>
      <a href="<?= APP_URL ?>/logout.php" class="admin-nav-link" style="color:var(--danger)"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
  </aside>

  <!-- Admin Main -->
  <main class="admin-main">
    <!-- Header -->
    <div class="admin-header">
      <div>
        <h1 class="admin-title">Dashboard</h1>
        <p class="text-muted" style="font-size:.85rem">Welcome back, <?= sanitize($_SESSION['user_name']) ?>. Here's what's happening.</p>
      </div>
      <div style="display:flex;gap:10px;align-items:center">
        <button class="theme-toggle" id="themeToggle">
          <i class="fas fa-sun" id="themeIconLight"></i>
          <i class="fas fa-moon" id="themeIconDark"></i>
        </button>
        <a href="<?= APP_URL ?>/post-problem.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Post</a>
      </div>
    </div>

    <!-- Stat Cards -->
    <div class="stat-cards">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(99,102,241,.12);color:var(--accent)"><i class="fas fa-file-alt"></i></div>
        <div>
          <div class="stat-num"><?= number_format($stats['posts']) ?></div>
          <div class="stat-label">Total Posts</div>
          <div class="stat-trend up"><i class="fas fa-arrow-up"></i> +<?= $stats['today_posts'] ?> today</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(16,185,129,.12);color:var(--success)"><i class="fas fa-users"></i></div>
        <div>
          <div class="stat-num"><?= number_format($stats['users']) ?></div>
          <div class="stat-label">Active Users</div>
          <div class="stat-trend up"><i class="fas fa-arrow-up"></i> +<?= $stats['today_users'] ?> today</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(245,158,11,.12);color:var(--warning)"><i class="fas fa-comments"></i></div>
        <div>
          <div class="stat-num"><?= number_format($stats['comments']) ?></div>
          <div class="stat-label">Total Comments</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(239,68,68,.12);color:var(--danger)"><i class="fas fa-eye"></i></div>
        <div>
          <div class="stat-num"><?= formatNumber($stats['views']) ?></div>
          <div class="stat-label">Total Views</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(239,68,68,.12);color:var(--danger)"><i class="fas fa-flag"></i></div>
        <div>
          <div class="stat-num"><?= $stats['flagged'] ?></div>
          <div class="stat-label">Flagged Posts</div>
          <?php if ($stats['flagged'] > 0): ?>
            <div class="stat-trend down"><i class="fas fa-exclamation"></i> Needs review</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:20px">
      <!-- Recent Posts Table -->
      <div>
        <div class="admin-table-wrap">
          <div class="admin-table-header">
            <h3 style="font-size:1rem;font-weight:600">Recent Posts</h3>
            <a href="<?= APP_URL ?>/admin/posts.php" class="btn btn-ghost btn-sm">View All</a>
          </div>
          <div style="overflow-x:auto">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Title</th>
                  <th>Author</th>
                  <th>Category</th>
                  <th>Status</th>
                  <th>Views</th>
                  <th>Date</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentPosts as $post): ?>
                  <tr>
                    <td style="max-width:200px">
                      <a href="<?= APP_URL ?>/post.php?slug=<?= $post['slug'] ?>" class="text-accent" style="font-size:.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;max-width:200px">
                        <?= sanitize($post['title']) ?>
                      </a>
                    </td>
                    <td style="font-size:.82rem"><?= sanitize($post['username']) ?></td>
                    <td style="font-size:.78rem"><span class="badge badge-secondary"><?= sanitize($post['cat_name']) ?></span></td>
                    <td>
                      <span class="badge <?= $post['status']==='published' ? 'badge-success' : ($post['status']==='flagged' ? 'badge-danger' : 'badge-warning') ?>">
                        <?= ucfirst($post['status']) ?>
                      </span>
                    </td>
                    <td style="font-size:.82rem"><?= formatNumber($post['views']) ?></td>
                    <td style="font-size:.78rem;white-space:nowrap;color:var(--text-muted)"><?= timeAgo($post['created_at']) ?></td>
                    <td>
                      <div class="action-btns">
                        <a href="<?= APP_URL ?>/post.php?slug=<?= $post['slug'] ?>" class="action-btn" title="View"><i class="fas fa-eye"></i></a>
                        <a href="<?= APP_URL ?>/admin/edit-post.php?id=<?= $post['id'] ?>" class="action-btn" title="Edit"><i class="fas fa-edit"></i></a>
                        <button class="action-btn danger" onclick="confirmDelete(<?= $post['id'] ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Right Column -->
      <div style="display:flex;flex-direction:column;gap:16px">
        <!-- Recent Users -->
        <div class="admin-table-wrap">
          <div class="admin-table-header">
            <h3 style="font-size:.95rem;font-weight:600">Recent Signups</h3>
            <a href="<?= APP_URL ?>/admin/users.php" class="btn btn-ghost btn-sm">View All</a>
          </div>
          <div style="padding:8px">
            <?php foreach ($recentUsers as $u): ?>
              <div style="display:flex;align-items:center;gap:10px;padding:8px;border-radius:8px;transition:var(--transition)" onmouseover="this.style.background='var(--bg-secondary)'" onmouseout="this.style.background='transparent'">
                <div class="user-avatar-placeholder" style="width:32px;height:32px;font-size:.8rem"><?= strtoupper(substr($u['username'],0,1)) ?></div>
                <div style="flex:1;min-width:0">
                  <div style="font-size:.85rem;font-weight:600"><?= sanitize($u['username']) ?></div>
                  <div style="font-size:.75rem;color:var(--text-muted)"><?= timeAgo($u['created_at']) ?></div>
                </div>
                <span class="badge <?= $u['role']==='admin' ? 'badge-danger' : ($u['role']==='moderator' ? 'badge-warning' : 'badge-secondary') ?>"><?= $u['role'] ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="admin-table-wrap">
          <div class="admin-table-header">
            <h3 style="font-size:.95rem;font-weight:600">Quick Actions</h3>
          </div>
          <div style="padding:12px;display:flex;flex-direction:column;gap:8px">
            <a href="<?= APP_URL ?>/admin/posts.php?status=flagged" class="btn btn-danger btn-sm" style="justify-content:center">
              <i class="fas fa-flag"></i> Review <?= $stats['flagged'] ?> Flagged Posts
            </a>
            <a href="<?= APP_URL ?>/admin/categories.php" class="btn btn-ghost btn-sm" style="justify-content:center">
              <i class="fas fa-plus"></i> Add Category
            </a>
            <a href="<?= APP_URL ?>/admin/settings.php" class="btn btn-ghost btn-sm" style="justify-content:center">
              <i class="fas fa-cog"></i> Site Settings
            </a>
            <a href="<?= APP_URL ?>/admin/activity-log.php" class="btn btn-ghost btn-sm" style="justify-content:center">
              <i class="fas fa-history"></i> Activity Log
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Activity Log -->
    <div class="admin-table-wrap" style="margin-top:20px">
      <div class="admin-table-header">
        <h3 style="font-size:1rem;font-weight:600">Recent Activity</h3>
        <a href="<?= APP_URL ?>/admin/activity-log.php" class="btn btn-ghost btn-sm">View Full Log</a>
      </div>
      <table class="admin-table">
        <thead><tr><th>User</th><th>Action</th><th>Target</th><th>IP</th><th>Time</th></tr></thead>
        <tbody>
          <?php foreach ($recentActivity as $log): ?>
            <tr>
              <td style="font-size:.82rem"><?= sanitize($log['username'] ?? 'System') ?></td>
              <td><span class="badge badge-primary" style="font-size:.72rem"><?= sanitize($log['action']) ?></span></td>
              <td style="font-size:.78rem;color:var(--text-muted)"><?= sanitize($log['target_type'] ?? '-') ?> <?= $log['target_id'] ?></td>
              <td style="font-size:.75rem;font-family:var(--font-mono);color:var(--text-muted)"><?= sanitize($log['ip_address'] ?? '') ?></td>
              <td style="font-size:.78rem;white-space:nowrap;color:var(--text-muted)"><?= timeAgo($log['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<div class="toast-container" id="toastContainer"></div>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script>
function confirmDelete(id) {
  if (confirm('Delete this post permanently? This cannot be undone.')) {
    fetch(`<?= APP_URL ?>/api/admin-action.php`, {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({action:'delete_post', id})
    }).then(r => r.json()).then(d => {
      if (d.success) { location.reload(); }
      else alert(d.message || 'Error');
    });
  }
}
</script>

<style>
.admin-badge {
  background: var(--danger);
  color: #fff;
  font-size: .65rem;
  padding: 1px 5px;
  border-radius: 50px;
  margin-left: auto;
  font-weight: 700;
}
</style>
</body>
</html>
