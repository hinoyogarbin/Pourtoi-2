<?php
/**
 * PourToi — Dashboard (Main Catalog)
 * dashboard/index.php
 */
require_once __DIR__ . '/../config/database.php';

// Allow guests with limited access
startSession();
$isGuest   = !isLoggedIn();
$username  = $_SESSION['username'] ?? 'Guest';
$role      = $_SESSION['role']     ?? 'user';
$userId    = $_SESSION['user_id']  ?? null;

// Log visit
if (!$isGuest) logAction('view_dashboard', 'Dashboard visit');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Catalog — PourToi</title>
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
  <!-- Sidebar -->
  <?php include __DIR__ . '/partials/sidebar.php'; ?>

  <div class="main-content">
    <!-- Topbar -->
    <header class="topbar">
      <div class="topbar__left">
        <span class="topbar__title">Catalog</span>
      </div>
      <div class="topbar__right">
        <div class="topbar__search">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
          </svg>
          <input type="text" id="searchInput" placeholder="Search clothing…"/>
        </div>
        <?php if (!$isGuest && $role === 'admin'): ?>
          <a href="../admin/index.php" class="btn btn--secondary btn--sm">Admin Panel</a>
        <?php endif; ?>
      </div>
    </header>

    <!-- Content -->
    <main class="content">
      <!-- Hero banner -->
      <div class="hero-banner fade-up" style="
        background:linear-gradient(120deg,#1e1a15 0%,#3d2e25 100%);
        border-radius:var(--radius-lg); padding:32px 36px;
        margin-bottom:28px; position:relative; overflow:hidden;">
        <div style="position:absolute;top:-40px;right:-40px;width:220px;height:220px;
          border-radius:50%;background:radial-gradient(circle,rgba(200,149,108,.25) 0%,transparent 70%);"></div>
        <p style="font-size:12px;letter-spacing:1.5px;text-transform:uppercase;
          color:rgba(200,149,108,.8);margin-bottom:6px;">New Collection</p>
        <h2 style="font-family:var(--font-display);font-size:34px;font-weight:300;
          color:#faf7f2;letter-spacing:1px;margin-bottom:10px;">Try Before You Buy</h2>
        <p style="font-size:14px;color:rgba(250,247,242,.55);margin-bottom:20px;max-width:380px;">
          Use our AR Try-On feature to see how any outfit looks on you in real time.
        </p>
        <a href="../ar/tryon.html" class="btn" style="
          background:linear-gradient(135deg,#c8956c,#a8724a);color:#fff;
          width:auto;padding:11px 24px;box-shadow:0 4px 16px rgba(200,149,108,.4);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px">
            <circle cx="12" cy="12" r="3"/><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/>
          </svg>
          Open AR Try-On
        </a>
      </div>

      <!-- Filter chips -->
      <div class="filter-bar">
        <button class="filter-chip active" data-category="all">All</button>
        <button class="filter-chip" data-category="Top">Tops</button>
        <button class="filter-chip" data-category="Dress">Dresses</button>
        <button class="filter-chip" data-category="Jacket">Jackets</button>
        <button class="filter-chip" data-category="Bottom">Bottoms</button>
      </div>

      <!-- Products grid -->
      <div class="products-grid" id="productsGrid">
        <!-- Loaded by dashboard.js -->
      </div>
    </main>
  </div>
</div>

<!-- Product detail modal -->
<div class="modal-overlay" id="productModal" onclick="if(event.target===this)closeModal('productModal')">
  <div class="modal" style="max-width:600px;padding:0;overflow:hidden;">
    <div style="display:grid;grid-template-columns:1fr 1fr;min-height:400px;">
      <div style="background:var(--cream-mid);overflow:hidden;">
        <img id="modalImg" src="" alt="" style="width:100%;height:100%;object-fit:cover;"/>
      </div>
      <div style="padding:28px 24px;display:flex;flex-direction:column;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;">
          <span id="modalCategory" class="badge badge--accent"></span>
          <button class="modal__close" onclick="closeModal('productModal')">×</button>
        </div>
        <h2 id="modalName" class="modal__title" style="margin-bottom:8px;"></h2>
        <p style="font-size:13px;color:var(--ink-muted);margin-bottom:4px;">
          Size: <strong id="modalSize"></strong>
        </p>
        <p id="modalPrice" style="font-size:20px;font-weight:500;color:var(--accent-dark);margin:8px 0 12px;"></p>
        <p id="modalDescription" style="font-size:13.5px;color:var(--ink-soft);line-height:1.6;flex:1;"></p>
        <div style="display:flex;gap:10px;margin-top:20px;">
          <button class="btn btn--primary" id="modalTryOnBtn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px">
              <circle cx="12" cy="12" r="3"/><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/>
            </svg>
            Try On AR
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<div id="toast"></div>

<script src="../assets/js/main.js"></script>
<script src="../assets/js/dashboard.js"></script>
</body>
</html>
