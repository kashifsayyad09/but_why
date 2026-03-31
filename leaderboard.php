<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$db = Database::getInstance();

$top_contributors = $db->fetchAll(
    "SELECT u.id, u.username, u.avatar, u.reputation, u.location,
            (SELECT COUNT(*) FROM posts WHERE user_id=u.id AND status='published') as post_count,
            (SELECT COUNT(*) FROM comments WHERE user_id=u.id AND status='approved') as comment_count,
            (SELECT COALESCE(SUM(cnt),0) FROM (SELECT COUNT(*) as cnt FROM votes WHERE vote_type='up' AND post_id IN (SELECT id FROM posts WHERE user_id=u.id)) v) as total_upvotes
     FROM users u WHERE u.is_active=1
     ORDER BY u.reputation DESC LIMIT 50"
);

$page_title = 'Leaderboard | TechSolver';
include 'includes/header.php';
?>

<div class="leaderboard-page">
  <div class="container">
    <div class="leaderboard-hero">
      <h1>🏆 Community Leaderboard</h1>
      <p>Recognizing our most helpful community members</p>
    </div>

    <!-- Top 3 Podium -->
    <?php if (count($top_contributors) >= 3): ?>
    <div class="podium">
      <?php
      $podium = [$top_contributors[1], $top_contributors[0], $top_contributors[2]];
      $places = [2, 1, 3];
      $heights = ['80px', '110px', '60px'];
      $medals = ['🥈', '🥇', '🥉'];
      foreach ($podium as $i => $p):
      ?>
      <div class="podium-spot podium-<?= $places[$i] ?>">
        <div class="podium-user">
          <img src="<?= $p['avatar'] ? '/uploads/avatars/'.htmlspecialchars($p['avatar']) : '/assets/images/default-avatar.svg' ?>"
               alt="<?= htmlspecialchars($p['username']) ?>" class="podium-avatar">
          <div class="podium-medal"><?= $medals[$i] ?></div>
        </div>
        <div class="podium-name">@<?= htmlspecialchars($p['username']) ?></div>
        <div class="podium-rep">⭐ <?= number_format($p['reputation']) ?></div>
        <div class="podium-stand" style="height:<?= $heights[$i] ?>"></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Full Table -->
    <div class="leaderboard-table-wrap">
      <table class="leaderboard-table">
        <thead>
          <tr>
            <th>Rank</th>
            <th>Member</th>
            <th>Solutions</th>
            <th>Helpful Votes</th>
            <th>Comments</th>
            <th>Reputation</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($top_contributors as $i => $u): ?>
          <tr class="<?= $i < 3 ? 'top-row' : '' ?>">
            <td class="rank-cell">
              <?php if ($i === 0): ?>🥇<?php elseif ($i === 1): ?>🥈<?php elseif ($i === 2): ?>🥉<?php else: echo '#'.($i+1); endif; ?>
            </td>
            <td>
              <div class="lb-user">
                <img src="<?= $u['avatar'] ? '/uploads/avatars/'.htmlspecialchars($u['avatar']) : '/assets/images/default-avatar.svg' ?>"
                     alt="" class="avatar-sm">
                <div>
                  <a href="/profile/<?= htmlspecialchars($u['username']) ?>">@<?= htmlspecialchars($u['username']) ?></a>
                  <?php if ($u['location']): ?><div class="lb-location">📍 <?= htmlspecialchars($u['location']) ?></div><?php endif; ?>
                </div>
              </div>
            </td>
            <td><?= $u['post_count'] ?></td>
            <td>👍 <?= number_format($u['total_upvotes']) ?></td>
            <td>💬 <?= $u['comment_count'] ?></td>
            <td><strong style="color:var(--accent)">⭐ <?= number_format($u['reputation']) ?></strong></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<style>
.leaderboard-page { padding: 2rem 0 4rem; }
.leaderboard-hero { text-align: center; margin-bottom: 3rem; }
.leaderboard-hero h1 { font-size: 2.2rem; font-weight: 800; color: var(--text); margin-bottom: .5rem; }
.leaderboard-hero p { color: var(--text-muted); }
.podium { display: flex; align-items: flex-end; justify-content: center; gap: 1rem; margin-bottom: 3rem; }
.podium-spot { display: flex; flex-direction: column; align-items: center; flex: 1; max-width: 180px; }
.podium-user { position: relative; margin-bottom: .5rem; }
.podium-avatar { width: 70px; height: 70px; border-radius: 50%; object-fit: cover; border: 3px solid var(--accent); }
.podium-1 .podium-avatar { width: 90px; height: 90px; border-color: gold; }
.podium-medal { position: absolute; bottom: -5px; right: -5px; font-size: 1.4rem; }
.podium-name { font-weight: 700; font-size: .9rem; color: var(--text); margin: .25rem 0; }
.podium-rep { font-size: .8rem; color: var(--text-muted); margin-bottom: .5rem; }
.podium-stand { width: 100%; border-radius: 8px 8px 0 0; }
.podium-1 .podium-stand { background: linear-gradient(to bottom, #fbbf24, #f59e0b); }
.podium-2 .podium-stand { background: linear-gradient(to bottom, #9ca3af, #6b7280); }
.podium-3 .podium-stand { background: linear-gradient(to bottom, #d97706, #92400e); }
.leaderboard-table-wrap { background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; }
.leaderboard-table { width: 100%; border-collapse: collapse; }
.leaderboard-table th { background: var(--bg); padding: 1rem; text-align: left; font-size: .82rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: .04em; border-bottom: 1px solid var(--border); }
.leaderboard-table td { padding: .9rem 1rem; border-bottom: 1px solid var(--border); font-size: .9rem; color: var(--text); }
.leaderboard-table tr:last-child td { border: none; }
.leaderboard-table tr:hover td { background: var(--bg); }
.top-row td { background: var(--accent-light); }
.rank-cell { font-size: 1.2rem; text-align: center; width: 60px; }
.lb-user { display: flex; align-items: center; gap: .75rem; }
.lb-user a { color: var(--text); font-weight: 600; text-decoration: none; }
.lb-user a:hover { color: var(--accent); }
.lb-location { font-size: .78rem; color: var(--text-muted); margin-top: .1rem; }
.avatar-sm { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
@media(max-width:600px){ .podium { gap: .5rem; } .leaderboard-table th:nth-child(4),.leaderboard-table td:nth-child(4){ display:none; } }
</style>

<?php include 'includes/footer.php'; ?>
