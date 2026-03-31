<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

$db = Database::getInstance();

// Stats overview
$stats = [
    'total_posts'    => $db->fetchOne("SELECT COUNT(*) as c FROM posts WHERE status='published'")['c'],
    'total_users'    => $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE is_active=1")['c'],
    'total_comments' => $db->fetchOne("SELECT COUNT(*) as c FROM comments WHERE status='approved'")['c'],
    'total_views'    => $db->fetchOne("SELECT COALESCE(SUM(views),0) as c FROM posts")['c'],
    'posts_today'    => $db->fetchOne("SELECT COUNT(*) as c FROM posts WHERE DATE(created_at)=CURDATE()")['c'],
    'users_today'    => $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE DATE(created_at)=CURDATE()")['c'],
    'pending_posts'  => $db->fetchOne("SELECT COUNT(*) as c FROM posts WHERE status='pending'")['c'],
    'flagged'        => $db->fetchOne("SELECT COUNT(*) as c FROM posts WHERE is_flagged=1")['c'] ?? 0,
];

// Posts per day (last 30 days)
$daily_posts = $db->fetchAll(
    "SELECT DATE(created_at) as d, COUNT(*) as cnt FROM posts WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY DATE(created_at) ORDER BY d"
);

// Posts by category
$by_category = $db->fetchAll(
    "SELECT c.name, c.color, COUNT(p.id) as cnt FROM categories c LEFT JOIN posts p ON p.category_id=c.id AND p.status='published' GROUP BY c.id ORDER BY cnt DESC"
);

// New users per week (last 8 weeks)
$weekly_users = $db->fetchAll(
    "SELECT YEARWEEK(created_at, 1) as wk, COUNT(*) as cnt FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 8 WEEK) GROUP BY wk ORDER BY wk"
);

include 'header-admin.php';
?>

<div class="admin-page-header">
  <h1>📈 Analytics</h1>
  <span style="font-size:.85rem;color:var(--text-muted)">Last updated: <?= date('M j, Y H:i') ?></span>
</div>

<!-- Stat Cards -->
<div class="stat-cards">
  <div class="stat-card"><div class="stat-card-icon">📝</div><div class="stat-card-value"><?= number_format($stats['total_posts']) ?></div><div class="stat-card-label">Published Posts</div><div class="stat-card-change up">+<?= $stats['posts_today'] ?> today</div></div>
  <div class="stat-card"><div class="stat-card-icon">👥</div><div class="stat-card-value"><?= number_format($stats['total_users']) ?></div><div class="stat-card-label">Active Users</div><div class="stat-card-change up">+<?= $stats['users_today'] ?> today</div></div>
  <div class="stat-card"><div class="stat-card-icon">💬</div><div class="stat-card-value"><?= number_format($stats['total_comments']) ?></div><div class="stat-card-label">Comments</div></div>
  <div class="stat-card"><div class="stat-card-icon">👁</div><div class="stat-card-value"><?= number_format($stats['total_views']) ?></div><div class="stat-card-label">Total Views</div></div>
  <div class="stat-card"><div class="stat-card-icon">⏳</div><div class="stat-card-value"><?= $stats['pending_posts'] ?></div><div class="stat-card-label">Pending Review</div><?php if($stats['pending_posts']>0):?><div class="stat-card-change down"><a href="/admin/posts.php?status=pending">Review now →</a></div><?php endif;?></div>
</div>

<!-- Charts Row -->
<div class="charts-row">
  <!-- Posts over time -->
  <div class="chart-card">
    <h3>📊 Posts — Last 30 Days</h3>
    <canvas id="postsChart" height="200"></canvas>
  </div>
  <!-- By Category -->
  <div class="chart-card">
    <h3>📁 Posts by Category</h3>
    <canvas id="catChart" height="200"></canvas>
  </div>
</div>

<!-- Top Posts Table -->
<div class="analytics-section">
  <h3>🔥 Top Posts by Views</h3>
  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th>Title</th><th>Category</th><th>Author</th><th>Views</th><th>Votes</th></tr></thead>
      <tbody>
        <?php
        $top_posts = $db->fetchAll(
            "SELECT p.title, p.slug, p.views, c.name as cat, u.username,
                    (SELECT COUNT(*) FROM votes WHERE post_id=p.id AND vote_type='up') as upvotes
             FROM posts p JOIN categories c ON p.category_id=c.id JOIN users u ON p.user_id=u.id
             WHERE p.status='published' ORDER BY p.views DESC LIMIT 10"
        );
        foreach ($top_posts as $tp): ?>
        <tr>
          <td><a href="/post/<?= htmlspecialchars($tp['slug']) ?>" target="_blank" class="post-link"><?= htmlspecialchars(substr($tp['title'],0,55)) ?>...</a></td>
          <td><span class="cat-pill"><?= htmlspecialchars($tp['cat']) ?></span></td>
          <td><?= htmlspecialchars($tp['username']) ?></td>
          <td>👁 <?= number_format($tp['views']) ?></td>
          <td>👍 <?= $tp['upvotes'] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<style>
.charts-row { display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 2rem; }
.chart-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 1.5rem; }
.chart-card h3 { font-size: 1rem; font-weight: 700; color: var(--text); margin: 0 0 1.25rem; }
.analytics-section { margin-bottom: 2rem; }
.analytics-section h3 { font-size: 1rem; font-weight: 700; color: var(--text); margin-bottom: 1rem; }
@media(max-width:900px){ .charts-row { grid-template-columns: 1fr; } }
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const accent = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim() || '#6366f1';
const textMuted = getComputedStyle(document.documentElement).getPropertyValue('--text-muted').trim() || '#6b7280';

// Daily posts chart
const dailyData = <?= json_encode($daily_posts) ?>;
const labels30 = [], values30 = [];
// Fill all 30 days
for (let i = 29; i >= 0; i--) {
    const d = new Date(); d.setDate(d.getDate() - i);
    const key = d.toISOString().split('T')[0];
    labels30.push(d.toLocaleDateString('en', {month:'short', day:'numeric'}));
    const found = dailyData.find(r => r.d === key);
    values30.push(found ? parseInt(found.cnt) : 0);
}
new Chart(document.getElementById('postsChart'), {
    type: 'bar',
    data: { labels: labels30, datasets: [{ label: 'Posts', data: values30, backgroundColor: accent + '80', borderColor: accent, borderWidth: 1, borderRadius: 4 }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { ticks: { color: textMuted, maxTicksLimit: 10 }, grid: { display: false } }, y: { ticks: { color: textMuted, stepSize: 1 }, beginAtZero: true } } }
});

// Category pie chart
const catData = <?= json_encode($by_category) ?>;
new Chart(document.getElementById('catChart'), {
    type: 'doughnut',
    data: {
        labels: catData.map(c => c.name),
        datasets: [{ data: catData.map(c => parseInt(c.cnt)), backgroundColor: catData.map(c => c.color + 'cc'), borderColor: catData.map(c => c.color), borderWidth: 2 }]
    },
    options: { responsive: true, plugins: { legend: { labels: { color: textMuted, font: { size: 11 } } } } }
});
</script>

<?php include 'footer-admin.php'; ?>
