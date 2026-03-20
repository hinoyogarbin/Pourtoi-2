<?php
/**
 * PourToi — Auth Check (API guard)
 * auth/auth_check.php
 *
 * Include at the top of any protected page/API endpoint.
 * Usage: require_once __DIR__ . '/../auth/auth_check.php';
 */
require_once __DIR__ . '/../config/database.php';
startSession();

// For API endpoints, return JSON 401
if (!isLoggedIn()) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) ||
        str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    header('Location: ../auth/login.php');
    exit;
}
