<?php
/**
 * PourToi — Activity History
 * dashboard/history.php
 */
require_once __DIR__ . '/../config/database.php';
requireLogin('../auth/login.php');

$userId   = (int) $_SESSION['user_id'];
$username = $_SESSION['username'];
$role     = $_SESSION['role'];

// Paginate try-on sessions
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;

$total = (int) db()->prepare('SELECT COUNT(*) FROM tryon_sessions WHERE user_id=?')
               ->execute([$userId]) ? db()->prepare('SELECT COUNT(*) FROM tryon_sessions WHERE user_id=?')
               ->execute([$userId]) || 0 : 0;

// Simpler total count
$totalStmt = db()->prepare('SELECT COUNT(*) FROM tryon_sessions WHERE user_id=?');
$totalStmt->execute([$userId]);
$total  = (int) $totalStmt->fetchColumn();
$pages  = max(1, ceil($total / $limit));

$stmt = db()->prepare(
    'SELECT t.*, p.name AS product_name, p.category, p.image_path
     FROM tryon_sessions t
     JOIN products p ON p.id = t.product_id
     WHERE t.user_id = ?
     ORDER BY t.created_at DESC
     LIMIT ? OFFSET ?'
);
$stmt->execute([$userId, $limit, $offset]);
$sessions = $stmt->fetchAll();

// Recent log activity
$logsStmt = db()->prepare(
    'SELECT action, detail, created_at FROM logs WHERE user_id=? ORDER BY created_at DESC LIMIT 10'
);
$logsStmt->execute([$userId]);
$logs = $logsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>History — PourToi</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <link rel="stylesheet" href="../assets/css/dashboard.css"/>
</head>
<body>
<button class="sidebar-toggle" onclick="document.querySelector('.sidebar').classList.toggle('open')">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
</button>

<div class="app-shell">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <header class="topbar">
      <div class="topbar__left">
        <span class="topbar__title">History</span>
      </div>
    </header>

    <main class="content">
      <div class="page-header fade-up">
        <h1>Activity History</h1>
        <p>Your try-on sessions and recent activity</p>
      </div>

      <div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

        <!-- Try-on sessions -->
        <div class="fade-up">
          <div class="section-hdr">
            <h2>Try-On Sessions</h2>
            <span class="badge badge--muted"><?= $total ?> total</span>
          </div>

          <?php if (empty($sessions)): ?>
            <div class="empty-state">
              <div class="empty-state__icon">🔍</div>
              <h3>No sessions yet</h3>
              <p>Try on some items to see your history here.</p>
            </div>
          <?php else: ?>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Item</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Date</th>
                    <th>Screenshot</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sessions as $s): ?>
                  <tr>
                    <td>
                      <img class="history-icon"
                           src="<?= $s['image_path'] ? '../' . htmlspecialchars($s['image_path']) : '../assets/images/placeholder.svg' ?>"
                           alt="" onerror="this.src='../assets/images/placeholder.svg'"/>
                    </td>
                    <td><?= htmlspecialchars($s['product_name']) ?></td>
                    <td><span class="badge badge--muted"><?= htmlspecialchars($s['category']) ?></span></td>
                    <td style="font-size:12.5px;color:var(--ink-muted);">
                      <?= date('M j, Y · g:ia', strtotime($s['created_at'])) ?>
                    </td>
                    <td>
                      <?php if ($s['screenshot']): ?>
                        <a href="../<?= htmlspecialchars($s['screenshot']) ?>"
                           target="_blank" class="badge badge--accent" style="cursor:pointer;">View</a>
                      <?php else: ?>
                        <span class="badge badge--muted">—</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <?php if ($pages > 1): ?>
              <div style="display:flex;gap:8px;margin-top:16px;justify-content:center;">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                  <a href="?page=<?= $i ?>"
                     class="btn btn--sm <?= $i === $page ? 'btn--primary' : 'btn--secondary' ?>"
                     style="width:36px;height:36px;padding:0;"><?= $i ?></a>
                <?php endfor; ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <!-- Recent activity log -->
        <div class="fade-up" style="animation-delay:.1s">
          <div class="section-hdr"><h2>Recent Activity</h2></div>
          <div style="background:var(--white);border-radius:var(--radius-md);
            padding:16px;box-shadow:var(--shadow-card);">
            <?php if (empty($logs)): ?>
              <p style="font-size:13.5px;color:var(--ink-muted);text-align:center;padding:20px 0;">
                No activity yet.
              </p>
            <?php else: ?>
              <?php foreach ($logs as $log): ?>
                <div style="display:flex;align-items:flex-start;gap:10px;
                  padding:10px 0;border-bottom:1px solid var(--cream);">
                  <div style="width:8px;height:8px;border-radius:50%;
                    background:var(--accent);flex-shrink:0;margin-top:5px;"></div>
                  <div>
                    <div style="font-size:13px;font-weight:500;color:var(--ink);">
                      <?= htmlspecialchars(ucwords(str_replace('_', ' ', $log['action']))) ?>
                    </div>
                    <?php if ($log['detail']): ?>
                      <div style="font-size:12px;color:var(--ink-muted);">
                        <?= htmlspecialchars($log['detail']) ?>
                      </div>
                    <?php endif; ?>
                    <div style="font-size:11px;color:var(--ink-muted);margin-top:2px;">
                      <?= date('M j, g:ia', strtotime($log['created_at'])) ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div><!-- /grid -->
    </main>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
</body>
</html>
