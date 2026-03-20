<?php
/**
 * PourToi — Register
 * auth/register.php
 */
require_once __DIR__ . '/../config/database.php';
startSession();

if (isLoggedIn()) {
    header('Location: ../dashboard/index.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';
    $confirm  =      $_POST['confirm']  ?? '';

    // Validate
    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Username must be 3–50 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        // Check uniqueness
        $stmt = db()->prepare('SELECT id FROM users WHERE email=? OR username=? LIMIT 1');
        $stmt->execute([$email, $username]);
        if ($stmt->fetch()) {
            $errors[] = 'Email or username already in use.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $ins  = db()->prepare(
                'INSERT INTO users (username, email, password) VALUES (?,?,?)'
            );
            $ins->execute([$username, $email, $hash]);
            logAction('register', "New user: $username", (int) db()->lastInsertId());
            $success = 'Account created! You can now sign in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register — PourToi</title>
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
    </div>
  </aside>

  <main class="auth-panel">
    <div class="auth-card">
      <div class="auth-card__top">
        <h2>Create Account</h2>
        <p>Join PourToi and start trying on</p>
      </div>

      <?php if ($success): ?>
        <div class="alert alert--success"><?= htmlspecialchars($success) ?>
          <a href="login.php" class="alert__link">Sign in →</a>
        </div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert alert--error">
          <?php foreach ($errors as $e): ?>
            <p><?= htmlspecialchars($e) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate class="auth-form" id="registerForm">
        <div class="form-row">
          <div class="form-field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                   placeholder="janedoe" required autocomplete="username"/>
          </div>
          <div class="form-field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                   placeholder="you@example.com" required autocomplete="email"/>
          </div>
        </div>
        <div class="form-row">
          <div class="form-field">
            <label for="password">Password</label>
            <div class="input-wrapper">
              <input type="password" id="password" name="password"
                     placeholder="Min. 8 characters" required autocomplete="new-password"/>
              <button type="button" class="toggle-pw" onclick="togglePw('password',this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <div class="pw-strength"><div class="pw-fill" id="pwFill"></div></div>
          </div>
          <div class="form-field">
            <label for="confirm">Confirm Password</label>
            <div class="input-wrapper">
              <input type="password" id="confirm" name="confirm"
                     placeholder="Repeat password" required autocomplete="new-password"/>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn--primary">
          <span>Create Account</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </button>
      </form>

      <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
    </div>
  </main>
</div>

<script src="../assets/js/auth.js"></script>
</body>
</html>
