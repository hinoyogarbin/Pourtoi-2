<?php
/**
 * PourToi — Feedback API
 * api/feedback.php
 *
 * POST  rating, usability, performance, realism, message
 * GET   ?action=list  (admin)
 */
require_once __DIR__ . '/../config/database.php';
startSession();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId  = isLoggedIn() ? (int)$_SESSION['user_id'] : null;
    $rating  = max(1, min(5, (int)($_POST['rating']      ?? 0)));
    $usab    = max(1, min(5, (int)($_POST['usability']   ?? 0))) ?: null;
    $perf    = max(1, min(5, (int)($_POST['performance'] ?? 0))) ?: null;
    $real    = max(1, min(5, (int)($_POST['realism']     ?? 0))) ?: null;
    $msg     = trim($_POST['message'] ?? '');

    if (!$rating) { echo json_encode(['success'=>false,'message'=>'Rating required']); exit; }

    $stmt = db()->prepare(
        'INSERT INTO feedback (user_id,rating,usability,performance,realism,message) VALUES (?,?,?,?,?,?)'
    );
    $stmt->execute([$userId, $rating, $usab, $perf, $real, $msg ?: null]);
    logAction('feedback', "Rating: $rating");
    echo json_encode(['success'=>true]);

} elseif ($_GET['action'] ?? '' === 'list') {
    if (!isAdmin()) { http_response_code(403); echo json_encode(['success'=>false]); exit; }
    $stmt = db()->query(
        'SELECT f.*, u.username FROM feedback f
         LEFT JOIN users u ON u.id=f.user_id ORDER BY f.created_at DESC'
    );
    echo json_encode(['success'=>true,'data'=>$stmt->fetchAll()]);

} else {
    echo json_encode(['success'=>false,'message'=>'Invalid request']);
}
