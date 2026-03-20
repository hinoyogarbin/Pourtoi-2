<?php
/**
 * PourToi — My Collection
 * dashboard/collection.php
 */
require_once __DIR__ . '/../config/database.php';
requireLogin('../auth/login.php');

$userId   = (int) $_SESSION['user_id'];
$username = $_SESSION['username'];
$role     = $_SESSION['role'];

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delId = (int) $_POST['delete_id'];
    // Verify ownership before deleting
    $check = db()->prepare('SELECT id FROM collections WHERE id=? AND user_id=?');
    $check->execute([$delId, $userId]);
    if ($check->fetch()) {
        db()->prepare('DELETE FROM collections WHERE id=?')->execute([$delId]);
        logAction('delete_collection', "Deleted collection item ID: $delId");
    }
    header('Location: collection.php');
    exit;
}

// Fetch collection with product info
$stmt = db()->prepare(
    'SELECT c.*, p.name AS product_name, p.category, p.image_path AS product_img
     FROM collections c
     JOIN products p ON p.id = c.product_id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC'
);
$stmt->execute([$userId]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Collection — PourToi</title>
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
        <span class="topbar__title">My Collection</span>
      </div>
      <div class="topbar__right">
        <a href="../ar/tryon.html" class="btn btn--primary btn--sm">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px">
            <circle cx="12" cy="12" r="3"/><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/>
          </svg>
          New Try-On
        </a>
      </div>
    </header>

    <main class="content">
      <div class="page-header fade-up">
        <h1>Saved Outfits</h1>
        <p><?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?> saved</p>
      </div>

      <?php if (empty($items)): ?>
        <div class="empty-state fade-up">
          <div class="empty-state__icon">👗</div>
          <h3>No saved outfits yet</h3>
          <p>Use the AR Try-On and hit "Save" to build your collection.</p>
          <a href="../ar/tryon.html" class="btn btn--primary" style="width:auto;margin-top:16px;padding:11px 24px;">
            Start Trying On
          </a>
        </div>
      <?php else: ?>
        <div class="collection-grid fade-up">
          <?php foreach ($items as $item): ?>
          <div class="collection-card">
            <img src="<?= $item['screenshot']
                         ? '../' . htmlspecialchars($item['screenshot'])
                         : ($item['product_img'] ? '../' . htmlspecialchars($item['product_img']) : '../assets/images/placeholder.svg') ?>"
                 alt="<?= htmlspecialchars($item['product_name']) ?>"
                 onerror="this.src='../assets/images/placeholder.svg'"/>
            <div class="collection-card__overlay">
              <div>
                <div class="collection-card__name"><?= htmlspecialchars($item['product_name']) ?></div>
                <div style="font-size:10px;color:rgba(250,247,242,.5);">
                  <?= date('M j, Y', strtotime($item['created_at'])) ?>
                </div>
              </div>
              <form method="POST" onsubmit="return confirm('Remove this item?')">
                <input type="hidden" name="delete_id" value="<?= $item['id'] ?>"/>
                <button type="submit" class="collection-card__delete">Remove</button>
              </form>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
</body>
</html>
