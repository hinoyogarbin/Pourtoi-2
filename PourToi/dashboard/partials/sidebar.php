<?php
/**
 * PourToi — Sidebar partial
 * dashboard/partials/sidebar.php
 *
 * Include from any dashboard or admin page.
 * Expects $username and $role to be set in the calling page.
 */

// Determine current page for active nav state
$currentFile = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));
$isAdmin     = isset($role) && $role === 'admin';

function navItem(string $href, string $icon, string $label, string $currentFile, string $targetFile): string {
    $active = strpos($currentFile, $targetFile) !== false ? ' active' : '';
    return "<a href=\"$href\" class=\"nav-item$active\">$icon $label</a>";
}
?>

<aside class="sidebar" id="sidebar">
  <!-- Logo -->
  <div class="sidebar__logo">
    <div class="sidebar__logo-mark">PT</div>
    <span class="sidebar__logo-name">PourToi</span>
  </div>

  <!-- Navigation -->
  <nav class="sidebar__nav">
    <div class="sidebar__nav-label">Main</div>

    <a href="../dashboard/index.php" class="nav-item <?= $currentFile === 'index.php' && $currentDir === 'dashboard' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
        <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
      </svg>
      Catalog
    </a>

    <a href="../ar/tryon.html" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <circle cx="12" cy="12" r="3"/>
        <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/>
      </svg>
      AR Try-On
    </a>

    <div class="sidebar__nav-label">My Account</div>

    <a href="../dashboard/collection.php" class="nav-item <?= $currentFile === 'collection.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
      </svg>
      My Collection
    </a>

    <a href="../dashboard/history.php" class="nav-item <?= $currentFile === 'history.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
      </svg>
      History
    </a>

    <a href="../dashboard/profile.php" class="nav-item <?= $currentFile === 'profile.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
        <circle cx="12" cy="7" r="4"/>
      </svg>
      Profile
    </a>

    <a href="../dashboard/feedback.php" class="nav-item <?= $currentFile === 'feedback.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
      </svg>
      Feedback
    </a>

    <?php if ($isAdmin): ?>
    <div class="sidebar__nav-label">Admin</div>

    <a href="../admin/index.php" class="nav-item <?= $currentDir === 'admin' && $currentFile === 'index.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
      </svg>
      Admin Dashboard
    </a>
    <a href="../admin/products.php" class="nav-item <?= $currentFile === 'products.php' && $currentDir === 'admin' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
        <line x1="3" y1="6" x2="21" y2="6"/>
      </svg>
      Manage Products
    </a>
    <a href="../admin/users.php" class="nav-item <?= $currentFile === 'users.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
        <circle cx="9" cy="7" r="4"/>
        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
      </svg>
      Manage Users
    </a>
    <?php endif; ?>
  </nav>

  <!-- User footer -->
  <div class="sidebar__footer">
    <div class="sidebar__user">
      <div class="sidebar__avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
      <div class="sidebar__user-info">
        <div class="sidebar__username truncate"><?= htmlspecialchars($username) ?></div>
        <div class="sidebar__role"><?= ucfirst($role ?? 'user') ?></div>
      </div>
    </div>
    <a href="../auth/logout.php" class="nav-item" style="margin-top:6px;color:rgba(200,149,108,.7);">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Sign Out
    </a>
  </div>
</aside>

<!-- Mobile overlay -->
<div id="sidebarOverlay" style="
  display:none;position:fixed;inset:0;z-index:199;
  background:rgba(26,22,18,.5);
  transition:opacity .2s;"
  onclick="document.querySelector('.sidebar').classList.remove('open');this.style.display='none';">
</div>

<script>
// Show overlay when sidebar opens on mobile
(function(){
  const toggle = document.querySelector('.sidebar-toggle');
  const overlay = document.getElementById('sidebarOverlay');
  if (!toggle || !overlay) return;
  toggle.addEventListener('click', function() {
    const open = document.querySelector('.sidebar').classList.contains('open');
    overlay.style.display = open ? 'block' : 'none';
  });
})();
</script>
