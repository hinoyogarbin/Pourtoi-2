<?php
/**
 * PourToi — Admin Dashboard
 * admin/index.php
 */
require_once __DIR__ . '/../config/database.php';
requireAdmin('../dashboard/index.php');

$username = $_SESSION['username'];
$role     = $_SESSION['role'];

// Stats
$db = db();
$userCount     = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$productCount  = (int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn();
$tryonCount    = (int) $db->query('SELECT COUNT(*) FROM tryon_sessions')->fetchColumn();
$feedbackCount = (int) $db->query('SELECT COUNT(*) FROM feedback')->fetchColumn();
$avgRating     = round((float) $db->query('SELECT AVG(rating) FROM feedback')->fetchColumn(), 1);

// Recent logs
$recentLogs = $db->query(
    'SELECT l.*, u.username FROM logs l
     LEFT JOIN users u ON u.id=l.user_id
     ORDER BY l.created_at DESC LIMIT 12'
)->fetchAll();

// Recent feedback
$recentFeedback = $db->query(
    'SELECT f.*, u.username FROM feedback f
     LEFT JOIN users u ON u.id=f.user_id
     ORDER BY f.created_at DESC LIMIT 5'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin — PourToi</title>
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
  <?php include __DIR__ . '/../dashboard/partials/sidebar.php'; ?>
  <div class="main-content">
    <header class="topbar">
      <div class="topbar__left">
        <span class="topbar__title">Admin Dashboard</span>
      </div>
      <div class="topbar__right">
        <span class="badge badge--accent">Admin</span>
      </div>
    </header>

    <main class="content">
      <div class="page-header fade-up">
        <h1>Overview</h1>
        <p>System-wide statistics and activity</p>
      </div>

      <!-- Stats -->
      <div class="stats-strip fade-up">
        <div class="stat-card admin-stat-card">
          <div class="stat-card__icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
              <circle cx="9" cy="7" r="4"/>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
          </div>
          <div class="stat-card__value"><?= $userCount ?></div>
          <div class="stat-card__label">Registered Users</div>
        </div>
        <div class="stat-card admin-stat-card">
          <div class="stat-card__icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
              <line x1="3" y1="6" x2="21" y2="6"/>
            </svg>
          </div>
          <div class="stat-card__value"><?= $productCount ?></div>
          <div class="stat-card__label">Products</div>
        </div>
        <div class="stat-card admin-stat-card">
          <div class="stat-card__icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <circle cx="12" cy="12" r="3"/><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/>
            </svg>
          </div>
          <div class="stat-card__value"><?= $tryonCount ?></div>
          <div class="stat-card__label">Try-On Sessions</div>
        </div>
        <div class="stat-card admin-stat-card">
          <div class="stat-card__icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>
          </div>
          <div class="stat-card__value"><?= $avgRating ?: '—' ?></div>
          <div class="stat-card__label">Avg. Rating (<?= $feedbackCount ?> reviews)</div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start;">

        <!-- Recent activity log -->
        <div class="fade-up">
          <div class="section-hdr">
            <h2>Recent Activity</h2>
            <a href="#" class="text-muted" style="font-size:13px;">View all</a>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>User</th><th>Action</th><th>Detail</th><th>IP</th><th>Time</th></tr>
              </thead>
              <tbody>
                <?php foreach ($recentLogs as $log): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($log['username'] ?? 'Guest') ?></strong></td>
                  <td><span class="badge badge--muted"><?= htmlspecialchars($log['action']) ?></span></td>
                  <td style="font-size:12.5px;color:var(--ink-muted);"><?= htmlspecialchars($log['detail'] ?? '—') ?></td>
                  <td style="font-size:12px;color:var(--ink-muted);"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
                  <td style="font-size:12px;color:var(--ink-muted);white-space:nowrap;">
                    <?= date('M j, g:ia', strtotime($log['created_at'])) ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Recent feedback -->
        <div class="fade-up" style="animation-delay:.1s">
          <div class="section-hdr"><h2>Recent Feedback</h2></div>
          <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($recentFeedback as $fb): ?>
            <div style="background:var(--white);border-radius:var(--radius-md);
              padding:14px 16px;box-shadow:var(--shadow-card);">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                <strong style="font-size:13px;"><?= htmlspecialchars($fb['username'] ?? 'Anonymous') ?></strong>
                <span style="color:var(--accent);font-size:14px;">
                  <?= str_repeat('★', $fb['rating']) ?><?= str_repeat('☆', 5 - $fb['rating']) ?>
                </span>
              </div>
              <?php if ($fb['message']): ?>
                <p style="font-size:12.5px;color:var(--ink-muted);line-height:1.5;">
                  <?= htmlspecialchars(mb_strimwidth($fb['message'], 0, 90, '…')) ?>
                </p>
              <?php endif; ?>
              <div style="font-size:11px;color:var(--ink-muted);margin-top:6px;">
                <?= date('M j, Y', strtotime($fb['created_at'])) ?>
              </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($recentFeedback)): ?>
              <p style="font-size:13.5px;color:var(--ink-muted);text-align:center;padding:20px 0;">
                No feedback yet.
              </p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
</body>
</html>
