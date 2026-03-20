<?php
/**
 * PourToi — Admin Users
 * admin/users.php
 */
require_once __DIR__ . '/../config/database.php';
requireAdmin('../dashboard/index.php');

$username = $_SESSION['username'];
$role     = $_SESSION['role'];
$msg      = '';

// Handle role change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $uid    = (int)($_POST['uid'] ?? 0);

    if ($action === 'set_role' && $uid && $uid !== (int)$_SESSION['user_id']) {
        $newRole = $_POST['new_role'] === 'admin' ? 'admin' : 'user';
        db()->prepare('UPDATE users SET role=? WHERE id=?')->execute([$newRole, $uid]);
        logAction('admin_set_role', "Set user $uid role to $newRole");
        $msg = 'Role updated.';
    } elseif ($action === 'delete' && $uid && $uid !== (int)$_SESSION['user_id']) {
        db()->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
        logAction('admin_delete_user', "Deleted user ID: $uid");
        $msg = 'User deleted.';
    }
}

// Fetch all users
$users = db()->query(
    'SELECT u.*,
     (SELECT COUNT(*) FROM tryon_sessions t WHERE t.user_id=u.id) AS tryon_count,
     (SELECT COUNT(*) FROM collections c WHERE c.user_id=u.id) AS collection_count
     FROM users u ORDER BY u.created_at DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Users — PourToi Admin</title>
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
        <span class="topbar__title">Manage Users</span>
      </div>
    </header>

    <main class="content">
      <div class="page-header fade-up">
        <h1>Users</h1>
        <p><?= count($users) ?> registered accounts</p>
      </div>

      <?php if ($msg): ?>
        <div class="alert alert--success fade-up"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>

      <div class="table-wrap fade-up">
        <table>
          <thead>
            <tr>
              <th>#</th><th>Username</th><th>Email</th><th>Role</th>
              <th>Try-Ons</th><th>Saved</th><th>Joined</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
              <td style="color:var(--ink-muted);font-size:12px;"><?= $u['id'] ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:8px;">
                  <div style="width:30px;height:30px;border-radius:50%;
                    background:linear-gradient(135deg,var(--accent),var(--accent-dark));
                    display:flex;align-items:center;justify-content:center;
                    font-family:var(--font-display);font-size:13px;color:#fff;flex-shrink:0;">
                    <?= strtoupper(substr($u['username'], 0, 1)) ?>
                  </div>
                  <strong><?= htmlspecialchars($u['username']) ?></strong>
                  <?php if ($u['id'] == $_SESSION['user_id']): ?>
                    <span class="badge badge--accent" style="font-size:10px;">You</span>
                  <?php endif; ?>
                </div>
              </td>
              <td style="font-size:13px;color:var(--ink-muted);"><?= htmlspecialchars($u['email']) ?></td>
              <td>
                <span class="badge <?= $u['role']==='admin' ? 'badge--accent' : 'badge--muted' ?>">
                  <?= $u['role'] ?>
                </span>
              </td>
              <td style="text-align:center;"><?= $u['tryon_count'] ?></td>
              <td style="text-align:center;"><?= $u['collection_count'] ?></td>
              <td style="font-size:12px;color:var(--ink-muted);white-space:nowrap;">
                <?= date('M j, Y', strtotime($u['created_at'])) ?>
              </td>
              <td>
                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="uid" value="<?= $u['id'] ?>"/>
                  <input type="hidden" name="action" value="set_role"/>
                  <input type="hidden" name="new_role" value="<?= $u['role']==='admin' ? 'user' : 'admin' ?>"/>
                  <button type="submit" class="btn btn--secondary btn--sm">
                    <?= $u['role']==='admin' ? 'Make User' : 'Make Admin' ?>
                  </button>
                </form>
                <form method="POST" style="display:inline;margin-left:4px;"
                      onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($u['username'])) ?>? This is permanent.')">
                  <input type="hidden" name="uid" value="<?= $u['id'] ?>"/>
                  <input type="hidden" name="action" value="delete"/>
                  <button type="submit" class="btn btn--danger btn--sm">Delete</button>
                </form>
                <?php else: ?>
                  <span style="font-size:12px;color:var(--ink-muted);">—</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
</body>
</html>
