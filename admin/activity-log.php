<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

$db = Database::getInstance();

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

$total = $db->fetchOne("SELECT COUNT(*) as c FROM activity_log")['c'];
$total_pages = ceil($total / $limit);

$logs = $db->fetchAll(
    "SELECT a.*, u.username FROM activity_log a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.created_at DESC LIMIT $limit OFFSET $offset"
);

include 'header-admin.php';
?>
<div class="admin-page-header">
  <h1>📋 Activity Log</h1>
  <div><?= number_format($total) ?> entries</div>
</div>
<div class="table-wrap">
  <table class="admin-table">
    <thead><tr><th>Time</th><th>User</th><th>Action</th><th>IP</th></tr></thead>
    <tbody>
      <?php foreach ($logs as $log): ?>
      <tr>
        <td class="date-cell"><?= date('M j, H:i', strtotime($log['created_at'])) ?></td>
        <td><?= $log['username'] ? '<a href="/profile/'.htmlspecialchars($log['username']).'">'.htmlspecialchars($log['username']).'</a>' : '<span style="color:var(--text-muted)">Guest</span>' ?></td>
        <td><?= htmlspecialchars($log['action']) ?></td>
        <td style="font-family:monospace;font-size:.8rem"><?= htmlspecialchars($log['ip_address'] ?? '') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php if ($total_pages > 1): ?>
<div class="admin-pagination">
  <?php for ($i=1;$i<=$total_pages;$i++): ?>
  <a href="?page=<?= $i ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>
<?php include 'footer-admin.php'; ?>
