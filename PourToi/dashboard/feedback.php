<?php
/**
 * PourToi — Feedback & Support
 * dashboard/feedback.php
 */
require_once __DIR__ . '/../config/database.php';
startSession();

$userId   = $_SESSION['user_id']  ?? null;
$username = $_SESSION['username'] ?? 'Guest';
$role     = $_SESSION['role']     ?? 'user';
$isGuest  = !isLoggedIn();

$success = false;
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating  = max(1, min(5, (int)($_POST['rating']      ?? 0)));
    $usab    = max(1, min(5, (int)($_POST['usability']   ?? 0)));
    $perf    = max(1, min(5, (int)($_POST['performance'] ?? 0)));
    $real    = max(1, min(5, (int)($_POST['realism']     ?? 0)));
    $msg     = trim($_POST['message'] ?? '');

    if (!$rating) {
        $error = 'Please select an overall rating.';
    } else {
        $stmt = db()->prepare(
            'INSERT INTO feedback (user_id,rating,usability,performance,realism,message)
             VALUES (?,?,?,?,?,?)'
        );
        $stmt->execute([$userId, $rating, $usab ?: null, $perf ?: null, $real ?: null, $msg ?: null]);
        logAction('feedback', "Rating: $rating", $userId);
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Feedback — PourToi</title>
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
        <span class="topbar__title">Feedback & Support</span>
      </div>
    </header>

    <main class="content">
      <div class="page-header fade-up">
        <h1>Share Your Experience</h1>
        <p>Help us improve PourToi with your honest feedback</p>
      </div>

      <div style="display:grid;grid-template-columns:1fr 300px;gap:24px;align-items:start;">

        <!-- Feedback form -->
        <div class="fade-up" style="background:var(--white);border-radius:var(--radius-md);
          padding:28px;box-shadow:var(--shadow-card);">

          <?php if ($success): ?>
            <div class="alert alert--success" style="text-align:center;padding:24px;">
              <div style="font-size:40px;margin-bottom:10px;">🙏</div>
              <strong>Thank you for your feedback!</strong>
              <p style="margin-top:6px;font-size:13px;">Your response helps us improve the experience.</p>
              <a href="feedback.php" class="btn btn--secondary btn--sm" style="margin-top:14px;width:auto;">
                Submit Another
              </a>
            </div>
          <?php else: ?>

            <?php if ($error): ?>
              <div class="alert alert--error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" id="feedbackForm">
              <!-- Overall rating -->
              <div class="form-field">
                <label>Overall Rating <span style="color:var(--error)">*</span></label>
                <div class="star-rating" id="overallRating">
                  <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input type="radio" name="rating" id="r<?= $i ?>" value="<?= $i ?>"/>
                    <label for="r<?= $i ?>">★</label>
                  <?php endfor; ?>
                </div>
              </div>

              <!-- Sub-ratings -->
              <div class="rating-group">
                <div class="rating-item">
                  <label>Usability</label>
                  <div class="star-rating star-rating--sm">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                      <input type="radio" name="usability" id="u<?= $i ?>" value="<?= $i ?>"/>
                      <label for="u<?= $i ?>">★</label>
                    <?php endfor; ?>
                  </div>
                </div>
                <div class="rating-item">
                  <label>Performance</label>
                  <div class="star-rating star-rating--sm">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                      <input type="radio" name="performance" id="p<?= $i ?>" value="<?= $i ?>"/>
                      <label for="p<?= $i ?>">★</label>
                    <?php endfor; ?>
                  </div>
                </div>
                <div class="rating-item">
                  <label>Realism</label>
                  <div class="star-rating star-rating--sm">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                      <input type="radio" name="realism" id="re<?= $i ?>" value="<?= $i ?>"/>
                      <label for="re<?= $i ?>">★</label>
                    <?php endfor; ?>
                  </div>
                </div>
              </div>

              <div class="form-field">
                <label for="message">Your Message <span style="font-weight:400;color:var(--ink-muted)">(optional)</span></label>
                <textarea name="message" id="message" rows="4"
                          placeholder="Tell us what you loved or what we can improve…"></textarea>
              </div>

              <button type="submit" class="btn btn--primary">
                Submit Feedback
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
              </button>
            </form>
          <?php endif; ?>
        </div>

        <!-- FAQ / Help -->
        <div class="fade-up" style="animation-delay:.1s">
          <div style="background:var(--white);border-radius:var(--radius-md);
            padding:22px;box-shadow:var(--shadow-card);margin-bottom:16px;">
            <h3 style="font-family:var(--font-display);font-size:20px;font-weight:400;margin-bottom:16px;">
              Quick Help
            </h3>
            <?php
            $faqs = [
              ['How do I use AR Try-On?','Open a product and tap "Try On AR". Allow camera access and point your phone at yourself.'],
              ['Why is the AR not working?','Make sure you\'re using a modern browser (Chrome/Safari) and have granted camera permission.'],
              ['How do I save an outfit?','After trying on, tap Capture then Save. It will appear in My Collection.'],
              ['Can I use PourToi on desktop?','Yes, but AR Try-On works best on a mobile device with a front camera.'],
            ];
            foreach ($faqs as [$q, $a]):
            ?>
            <details style="border-bottom:1px solid var(--cream-dark);padding:10px 0;">
              <summary style="font-size:13.5px;font-weight:500;cursor:pointer;
                color:var(--ink);list-style:none;display:flex;justify-content:space-between;align-items:center;">
                <?= $q ?>
                <span style="color:var(--ink-muted);font-size:18px;">+</span>
              </summary>
              <p style="font-size:13px;color:var(--ink-muted);margin-top:8px;line-height:1.6;">
                <?= $a ?>
              </p>
            </details>
            <?php endforeach; ?>
          </div>

          <div style="background:linear-gradient(135deg,#1e1a15,#3d2e25);
            border-radius:var(--radius-md);padding:22px;text-align:center;">
            <div style="font-size:28px;margin-bottom:8px;">📧</div>
            <h4 style="font-family:var(--font-display);font-size:18px;font-weight:400;
              color:#faf7f2;margin-bottom:8px;">Need More Help?</h4>
            <p style="font-size:13px;color:rgba(250,247,242,.55);margin-bottom:14px;">
              Contact our support team directly.
            </p>
            <a href="mailto:support@pourtoi.com" class="btn" style="
              background:rgba(200,149,108,.2);color:var(--accent);
              border:1px solid rgba(200,149,108,.3);width:auto;padding:9px 20px;">
              support@pourtoi.com
            </a>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<style>
.star-rating--sm label { font-size:18px; }
.rating-group { display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:20px; }
</style>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
</body>
</html>
