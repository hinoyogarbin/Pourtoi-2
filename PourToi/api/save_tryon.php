<?php
/**
 * PourToi — Save Try-On
 * api/save_tryon.php
 *
 * POST  product_id, screenshot (base64 data URL), save_to_collection (0|1)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/auth_check.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'message'=>'POST required']);
    exit;
}

$userId    = (int) $_SESSION['user_id'];
$productId = (int) ($_POST['product_id'] ?? 0);
$saveToCol = (int) ($_POST['save_to_collection'] ?? 0);
$b64       =       $_POST['screenshot'] ?? '';

if (!$productId) {
    echo json_encode(['success'=>false,'message'=>'Product ID required']);
    exit;
}

// ── Save screenshot ──────────────────────────────────────
$screenshotPath = null;
if ($b64) {
    $screenshotPath = saveBase64Image($b64, $userId);
}

// ── Record try-on session ────────────────────────────────
$stmt = db()->prepare(
    'INSERT INTO tryon_sessions (user_id, product_id, screenshot) VALUES (?,?,?)'
);
$stmt->execute([$userId, $productId, $screenshotPath]);
$sessionId = db()->lastInsertId();

logAction('tryon', "Product ID: $productId, Session: $sessionId");

// ── Optionally save to collection ────────────────────────
if ($saveToCol && $screenshotPath) {
    $stmt = db()->prepare(
        'INSERT INTO collections (user_id, product_id, screenshot) VALUES (?,?,?)'
    );
    $stmt->execute([$userId, $productId, $screenshotPath]);
}

echo json_encode([
    'success'    => true,
    'session_id' => $sessionId,
    'image_path' => $screenshotPath,
]);

/* ── Helper: decode and save base64 image ─────────────────── */
function saveBase64Image(string $data, int $userId): ?string {
    if (!preg_match('/^data:image\/(\w+);base64,/', $data, $m)) return null;
    $ext  = $m[1];
    $raw  = base64_decode(substr($data, strpos($data, ',') + 1));
    if (!$raw) return null;
    $dir  = __DIR__ . '/../assets/images/tryons/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = 'tryon_' . $userId . '_' . uniqid() . '.' . $ext;
    file_put_contents($dir . $name, $raw);
    return 'assets/images/tryons/' . $name;
}
