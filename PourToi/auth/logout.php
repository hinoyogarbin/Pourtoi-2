<?php
/**
 * PourToi — Logout
 * auth/logout.php
 */
require_once __DIR__ . '/../config/database.php';
startSession();

if (isLoggedIn()) {
    logAction('logout', 'User logged out');
}

$_SESSION = [];
session_destroy();

header('Location: ../auth/login.php');
exit;
