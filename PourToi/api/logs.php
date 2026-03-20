<?php
/**
 * PourToi — Logs API
 * api/logs.php
 *
 * GET  ?action=my       → current user's activity
 * GET  ?action=all      → admin: all logs (paginated)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/auth_check.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? 'my';
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

if ($action === 'my') {
    $stmt = db()->prepare(
        'SELECT action, detail, ip_address, created_at FROM logs
         WHERE user_id=? ORDER BY created_at DESC LIMIT ? OFFSET ?'
    );
    $stmt->execute([$_SESSION['user_id'], $limit, $offset]);
    echo json_encode(['success'=>true, 'data'=>$stmt->fetchAll()]);

} elseif ($action === 'all' && isAdmin()) {
    $stmt = db()->prepare(
        'SELECT l.*, u.username FROM logs l
         LEFT JOIN users u ON u.id = l.user_id
         ORDER BY l.created_at DESC LIMIT ? OFFSET ?'
    );
    $stmt->execute([$limit, $offset]);
    $count = db()->query('SELECT COUNT(*) FROM logs')->fetchColumn();
    echo json_encode([
        'success' => true,
        'data'    => $stmt->fetchAll(),
        'total'   => (int)$count,
        'pages'   => ceil($count / $limit),
    ]);
} else {
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Forbidden']);
}
