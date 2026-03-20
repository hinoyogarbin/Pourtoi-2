<?php
/**
 * PourToi — Login
 * auth/login.php
 */
require_once __DIR__ . '/../config/database.php';
startSession();

if (isLoggedIn()) {
    header('Location: ../dashboard/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Regenerate session to prevent fixation
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['email']    = $user['email'];

            logAction('login', 'Login via email/password', $user['id']);

            $redirect = ($user['role'] === 'admin')
                ? '../admin/index.php'
                : '../dashboard/index.php';
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Invalid email or password.';
            logAction('login_failed', "Failed login attempt for: $email");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sign In — PourToi</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <link rel="stylesheet" href="../assets/css/auth.css"/>
</head>
<body>
<div class="bg-shape bg-shape--1"></div>
<div class="bg-shape bg-shape--2"></div>

<div class="page-wrapper">
  <aside class="brand-panel">
    <div class="brand-panel__inner">
      <a href="../index.html" class="brand-logo"><span class="brand-logo__mark">PT</span></a>
      <h1 class="brand-name">PourToi</h1>
      <p class="brand-tagline"><em>Fashion, Fitted For You</em></p>
      <div class="brand-features">
        <div class="feature-item"><span class="feature-icon">✦</span><span>AR Virtual Try-On</span></div>
        <div class="feature-item"><span class="feature-icon">✦</span><span>Curated Catalog</span></div>
        <div class="feature-item"><span class="feature-icon">✦</span><span>Save Your Looks</span></div>
      </div>
      <div class="brand-quote">
        <p>"Style is a way to say who you are<br/>without having to speak."</p>
      </div>
    </div>
  </aside>

  <main class="auth-panel">
    <div class="auth-card">
      <div class="auth-card__top">
        <h2>Welcome back</h2>
        <p>Sign in to your PourToi account</p>
      </div>

      <?php if ($error): ?>
        <div class="alert alert--error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" novalidate class="auth-form">
        <div class="form-field">
          <label for="email">Email</label>
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="4" width="20" height="16" rx="2"/><polyline points="22,6 12,13 2,6"/></svg>
            <input type="email" id="email" name="email"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                   placeholder="you@example.com" required autocomplete="email"/>
          </div>
        </div>
        <div class="form-field">
          <label for="password">
            Password
            <a href="#" class="forgot-link">Forgot?</a>
          </label>
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" id="password" name="password"
                   placeholder="••••••••" required autocomplete="current-password"/>
            <button type="button" class="toggle-pw" onclick="togglePw('password',this)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
        <label class="checkbox-label" style="margin-bottom:20px;">
          <input type="checkbox" name="remember"/><span class="checkmark"></span>Remember me
        </label>
        <button type="submit" class="btn btn--primary">
          <span>Sign In</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </button>
      </form>

      <p class="auth-switch">Don't have an account? <a href="register.php">Register</a></p>
      <p class="auth-switch" style="margin-top:8px;">
        <a href="../dashboard/index.php?guest=1" class="guest-link">Continue as Guest →</a>
      </p>
    </div>
  </main>
</div>

<script src="../assets/js/auth.js"></script>
</body>
</html>
