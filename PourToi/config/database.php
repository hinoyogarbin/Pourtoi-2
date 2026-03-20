<?php
/**
 * PourToi — Database Configuration
 * config/database.php
 *
 * Adjust DB_HOST, DB_USER, DB_PASS, DB_NAME to match your environment.
 * For XAMPP defaults: root / (no password)
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // XAMPP default: empty
define('DB_NAME', 'pourtoi_db');
define('DB_PORT', 3306);

define('BASE_URL',  'http://localhost/PourToi/');  // Trailing slash required
define('UPLOAD_DIR', __DIR__ . '/../assets/images/products/');

/* ── PDO connection (singleton) ────────────────────────── */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            DB_HOST, DB_PORT, DB_NAME
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            // Don't expose DB errors to end users in production
            die(json_encode(['success' => false, 'message' => 'Database connection failed.']));
        }
    }
    return $pdo;
}

/* ── Session helpers ────────────────────────────────────── */
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => false,     // set true in production (HTTPS)
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function isLoggedIn(): bool {
    startSession();
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    startSession();
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin(string $redirect = '../index.html'): void {
    if (!isLoggedIn()) {
        header('Location: ' . $redirect);
        exit;
    }
}

function requireAdmin(string $redirect = '../dashboard/index.php'): void {
    requireLogin($redirect);
    if (!isAdmin()) {
        header('Location: ' . $redirect);
        exit;
    }
}

/* ── Log helper ─────────────────────────────────────────── */
function logAction(string $action, string $detail = '', ?int $userId = null): void {
    try {
        $uid = $userId ?? ($_SESSION['user_id'] ?? null);
        $ip  = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt = db()->prepare(
            'INSERT INTO logs (user_id, action, detail, ip_address) VALUES (?,?,?,?)'
        );
        $stmt->execute([$uid, $action, $detail, $ip]);
    } catch (\Throwable $e) {
        // Silently fail — logging must never break the app
    }
}
