<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($page_title) ? htmlspecialchars($page_title) : 'Admin Panel' ?> | TechSolver</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
<style>
/* Admin Layout */
.admin-wrapper { display: flex; min-height: 100vh; }
.admin-sidebar { width: 240px; background: var(--bg-card); border-right: 1px solid var(--border); padding: 0; position: fixed; top: 0; left: 0; height: 100vh; overflow-y: auto; z-index: 100; }
.admin-sidebar-logo { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: .6rem; }
.admin-sidebar-logo .logo-icon { font-size: 1.4rem; }
.admin-sidebar-logo .logo-text { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1rem; color: var(--text); }
.admin-sidebar-logo .admin-badge { font-size: .65rem; background: #ef4444; color: #fff; padding: .1rem .4rem; border-radius: 4px; font-weight: 700; }
.admin-nav { padding: 1rem 0; }
.admin-nav-section { padding: .25rem 1.5rem; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--text-muted); margin: .75rem 0 .25rem; }
.admin-nav-link { display: flex; align-items: center; gap: .75rem; padding: .6rem 1.5rem; color: var(--text-muted); text-decoration: none; font-size: .9rem; font-weight: 500; transition: all .15s; }
.admin-nav-link:hover { background: var(--bg); color: var(--text); }
.admin-nav-link.active { background: var(--accent-light); color: var(--accent); border-right: 3px solid var(--accent); }
.admin-nav-link .nav-icon { font-size: 1rem; width: 20px; text-align: center; }
.admin-main { margin-left: 240px; flex: 1; min-width: 0; }
.admin-topbar { background: var(--bg-card); border-bottom: 1px solid var(--border); padding: 1rem 2rem; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
.admin-topbar-left { display: flex; align-items: center; gap: 1rem; }
.admin-topbar-title { font-weight: 700; color: var(--text); }
.admin-topbar-right { display: flex; align-items: center; gap: 1rem; }
.admin-content { padding: 2rem; }
.admin-page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; }
.admin-page-header h1 { font-size: 1.5rem; font-weight: 800; color: var(--text); margin: 0; }
/* Tables */
.table-wrap { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; overflow: auto; }
.admin-table { width: 100%; border-collapse: collapse; }
.admin-table th { background: var(--bg); padding: .75rem 1rem; text-align: left; font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--text-muted); border-bottom: 1px solid var(--border); white-space: nowrap; }
.admin-table td { padding: .75rem 1rem; border-bottom: 1px solid var(--border); font-size: .88rem; color: var(--text); vertical-align: middle; }
.admin-table tr:last-child td { border: none; }
.admin-table tr:hover td { background: var(--bg); }
.post-link { color: var(--text); text-decoration: none; font-weight: 500; }
.post-link:hover { color: var(--accent); }
.badge-verified { background: #10b98120; color: #10b981; padding: .1rem .4rem; border-radius: 4px; font-size: .7rem; font-weight: 700; margin-left: .25rem; }
.cat-pill { padding: .2rem .6rem; background: var(--bg); border: 1px solid var(--border); border-radius: 20px; font-size: .78rem; color: var(--text-muted); }
.status-badge { padding: .2rem .6rem; border-radius: 20px; font-size: .78rem; font-weight: 700; }
.status-published { background: #22c55e20; color: #22c55e; }
.status-pending { background: #f59e0b20; color: #f59e0b; }
.status-rejected { background: #ef444420; color: #ef4444; }
.stats-cell { font-size: .8rem; color: var(--text-muted); white-space: nowrap; }
.date-cell { font-size: .8rem; color: var(--text-muted); white-space: nowrap; }
.action-btns { display: flex; gap: .25rem; align-items: center; }
.btn-action { background: none; border: 1px solid var(--border); border-radius: 6px; padding: .3rem .4rem; cursor: pointer; font-size: .9rem; transition: all .15s; text-decoration: none; }
.btn-action:hover { background: var(--bg); }
.btn-action.delete:hover { border-color: #ef4444; background: #ef444420; }
.btn-action.approve:hover { border-color: #22c55e; background: #22c55e20; }
.btn-action.edit:hover { border-color: var(--accent); background: var(--accent-light); }
.btn-action.verify:hover { border-color: #10b981; background: #10b98120; }
/* Filters */
.admin-filters { margin-bottom: 1.25rem; }
.filter-form { display: flex; gap: .75rem; flex-wrap: wrap; }
.filter-form input, .filter-form select { padding: .5rem .75rem; background: var(--bg-card); border: 1px solid var(--border); border-radius: 8px; color: var(--text); font-size: .88rem; }
.filter-form input:focus, .filter-form select:focus { outline: none; border-color: var(--accent); }
/* Bulk */
.bulk-actions { display: flex; align-items: center; gap: .75rem; margin-bottom: 1rem; }
.bulk-actions label { display: flex; align-items: center; gap: .4rem; font-size: .88rem; color: var(--text-muted); cursor: pointer; }
.bulk-actions select { padding: .4rem .6rem; border: 1px solid var(--border); border-radius: 8px; background: var(--bg-card); color: var(--text); font-size: .88rem; }
/* Pagination */
.admin-pagination { display: flex; gap: .4rem; margin-top: 1.5rem; flex-wrap: wrap; }
/* Stat Cards */
.stat-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1.25rem; margin-bottom: 2rem; }
.stat-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 1.5rem; }
.stat-card-icon { font-size: 2rem; margin-bottom: .75rem; }
.stat-card-value { font-size: 2rem; font-weight: 800; color: var(--text); }
.stat-card-label { font-size: .85rem; color: var(--text-muted); margin-top: .25rem; }
.stat-card-change { font-size: .8rem; margin-top: .5rem; }
.stat-card-change.up { color: #22c55e; }
.stat-card-change.down { color: #ef4444; }
/* Alert */
.alert { padding: .75rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: .9rem; }
.alert-success { background: #22c55e20; border: 1px solid #22c55e40; color: #22c55e; }
.alert-error { background: #ef444420; border: 1px solid #ef444440; color: #ef4444; }
/* Responsive */
@media(max-width:900px) {
  .admin-sidebar { transform: translateX(-100%); transition: transform .3s; }
  .admin-sidebar.open { transform: none; }
  .admin-main { margin-left: 0; }
}
</style>
</head>
<body>
<div class="admin-wrapper">
  <!-- Sidebar -->
  <aside class="admin-sidebar" id="admin-sidebar">
    <div class="admin-sidebar-logo">
      <span class="logo-icon">⚡</span>
      <span class="logo-text">TechSolver</span>
      <span class="admin-badge">ADMIN</span>
    </div>
    <nav class="admin-nav">
      <?php $current = basename($_SERVER['PHP_SELF']); ?>
      <div class="admin-nav-section">Overview</div>
      <a href="/admin/" class="admin-nav-link <?= $current==='index.php'?'active':'' ?>">
        <span class="nav-icon">📊</span> Dashboard
      </a>
      <div class="admin-nav-section">Content</div>
      <a href="/admin/posts.php" class="admin-nav-link <?= $current==='posts.php'?'active':'' ?>">
        <span class="nav-icon">📝</span> Posts
      </a>
      <a href="/admin/comments.php" class="admin-nav-link <?= $current==='comments.php'?'active':'' ?>">
        <span class="nav-icon">💬</span> Comments
      </a>
      <a href="/admin/categories.php" class="admin-nav-link <?= $current==='categories.php'?'active':'' ?>">
        <span class="nav-icon">📁</span> Categories
      </a>
      <a href="/admin/tags.php" class="admin-nav-link <?= $current==='tags.php'?'active':'' ?>">
        <span class="nav-icon">🏷️</span> Tags
      </a>
      <div class="admin-nav-section">Users</div>
      <a href="/admin/users.php" class="admin-nav-link <?= $current==='users.php'?'active':'' ?>">
        <span class="nav-icon">👥</span> Users
      </a>
      <a href="/admin/roles.php" class="admin-nav-link <?= $current==='roles.php'?'active':'' ?>">
        <span class="nav-icon">🛡️</span> Roles
      </a>
      <div class="admin-nav-section">Analytics</div>
      <a href="/admin/analytics.php" class="admin-nav-link <?= $current==='analytics.php'?'active':'' ?>">
        <span class="nav-icon">📈</span> Analytics
      </a>
      <a href="/admin/activity-log.php" class="admin-nav-link <?= $current==='activity-log.php'?'active':'' ?>">
        <span class="nav-icon">📋</span> Activity Log
      </a>
      <div class="admin-nav-section">System</div>
      <a href="/admin/settings.php" class="admin-nav-link <?= $current==='settings.php'?'active':'' ?>">
        <span class="nav-icon">⚙️</span> Settings
      </a>
      <a href="/" class="admin-nav-link" target="_blank">
        <span class="nav-icon">🌐</span> View Site
      </a>
      <a href="/logout.php" class="admin-nav-link" style="color:#ef4444">
        <span class="nav-icon">🚪</span> Logout
      </a>
    </nav>
  </aside>

  <!-- Main -->
  <main class="admin-main">
    <div class="admin-topbar">
      <div class="admin-topbar-left">
        <button onclick="document.getElementById('admin-sidebar').classList.toggle('open')" class="btn-icon" style="display:none" id="menu-toggle">☰</button>
        <span class="admin-topbar-title">Admin Panel</span>
      </div>
      <div class="admin-topbar-right">
        <a href="/post-problem.php" class="btn btn-primary btn-sm">+ New Post</a>
        <span style="font-size:.85rem;color:var(--text-muted)">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      </div>
    </div>
    <div class="admin-content">
