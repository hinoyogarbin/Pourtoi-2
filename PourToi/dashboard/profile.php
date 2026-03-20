<?php
/**
 * PourToi — Profile
 * dashboard/profile.php
 */
require_once __DIR__ . '/../config/database.php';
requireLogin('../auth/login.php');

$userId   = (int) $_SESSION['user_id'];
$username = $_SESSION['username'];
$role     = $_SESSION['role'];

// Fetch full user record
$user = db()->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
$user->execute([$userId]);
$user = $user->fetch();

// Stats
$tryonCount      = db()->prepare('SELECT COUNT(*) FROM tryon_sessions WHERE user_id=?');
$tryonCount->execute([$userId]);
$tryonCount = (int) $tryonCount->fetchColumn();

$collectionCount = db()->prepare('SELECT COUNT(*) FROM collections WHERE user_id=?');
$collectionCount->execute([$userId]);
$collectionCount = (int) $collectionCount->fetchColumn();

// Handle profile update
$success = '';
$error   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newUsername = trim($_POST['username'] ?? '');
    $newEmail    = trim($_POST['email']    ?? '');
    $newPassword =      $_POST['password'] ?? '';

    if (!$newUsername || !$newEmail) {
        $error = 'Username and email are required.';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        // Check uniqueness (exclude current user)
        $check = db()->prepare('SELECT id FROM users WHERE (email=? OR username=?) AND id != ? LIMIT 1');
        $check->execute([$newEmail, $newUsername, $userId]);
        if ($check->fetch()) {
            $error = 'Email or username already taken.';
        } else {
            if ($newPassword) {
                if (strlen($newPassword) < 8) {
                    $error = 'Password must be at least 8 characters.';
                } else {
                    $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
                    db()->prepare('UPDATE users SET username=?,email=?,password=? WHERE id=?')
                        ->execute([$newUsername, $newEmail, $hash, $userId]);
                }
            } else {
                db()->prepare('UPDATE users SET username=?,email=? WHERE id=?')
                    ->execute([$newUsername, $newEmail, $userId]);
            }
            if (!$error) {
                $_SESSION['username'] = $newUsername;
                $_SESSION['email']    = $newEmail;
                $username = $newUsername;
                $success  = 'Profile updated successfully.';
                logAction('profile_update', 'User updated profile');
                // Refresh user
                $s = db()->prepare('SELECT * FROM users WHERE id=?');
                $s->execute([$userId]);
                $user = $s->fetch();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Profile — PourToi</title>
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
        <span class="topbar__title">My Profile</span>
      </div>
    </header>

    <main class="content">
      <div class="profile-wrap fade-up">

        <!-- Avatar section -->
        <div class="profile-avatar-section">
          <div class="profile-avatar"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
          <div class="profile-avatar-info">
            <h3><?= htmlspecialchars($user['username']) ?></h3>
            <p><?= htmlspecialchars($user['email']) ?></p>
            <span class="badge badge--accent" style="margin-top:6px;"><?= ucfirst($user['role']) ?></span>
          </div>
        </div>

        <!-- Stats -->
        <div class="grid-3 mb-3" style="max-width:500px;">
          <div class="stat-card">
            <div class="stat-card__icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="12" r="3"/><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/>
              </svg>
            </div>
            <div class="stat-card__value"><?= $tryonCount ?></div>
            <div class="stat-card__label">Try-Ons</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
              </svg>
            </div>
            <div class="stat-card__value"><?= $collectionCount ?></div>
            <div class="stat-card__label">Saved</div>
          </div>
          <div class="stat-card">
            <div class="stat-card__icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
              </svg>
            </div>
            <div class="stat-card__value"><?= date('M Y', strtotime($user['created_at'])) ?></div>
            <div class="stat-card__label">Member since</div>
          </div>
        </div>

        <!-- Edit form -->
        <div style="background:var(--white);border-radius:var(--radius-md);
          padding:28px;box-shadow:var(--shadow-card);max-width:520px;">
          <h3 style="font-family:var(--font-display);font-size:20px;
            font-weight:400;margin-bottom:20px;">Edit Profile</h3>

          <?php if ($success): ?>
            <div class="alert alert--success"><?= htmlspecialchars($success) ?></div>
          <?php endif; ?>
          <?php if ($error): ?>
            <div class="alert alert--error"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>

          <form method="POST">
            <div class="form-row">
              <div class="form-field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       value="<?= htmlspecialchars($user['username']) ?>" required/>
              </div>
              <div class="form-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($user['email']) ?>" required/>
              </div>
            </div>
            <div class="form-field">
              <label for="password">New Password <span style="font-weight:400;color:var(--ink-muted)">(leave blank to keep current)</span></label>
              <div class="input-wrapper">
                <input type="password" id="password" name="password"
                       placeholder="Min. 8 characters" autocomplete="new-password"/>
                <button type="button" class="toggle-pw" onclick="togglePw('password',this)">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
              </div>
            </div>
            <button type="submit" class="btn btn--primary" style="width:auto;padding:11px 28px;">
              Save Changes
            </button>
          </form>
        </div>
      </div>
    </main>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
</body>
</html>
