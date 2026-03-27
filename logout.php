<?php
// ─────────────────────────────────────────
// api/logout.php — تسجيل الخروج
// POST: Header: X-Session-ID
// ─────────────────────────────────────────
require_once __DIR__ . '/config.php';

$sid = $_SERVER['HTTP_X_SESSION_ID'] ?? '';
if ($sid) {
    $pdo = getDB();
    $pdo->prepare("DELETE FROM app_sessions WHERE id = ?")->execute([$sid]);
}
respond(true, ['message' => 'LOGGED_OUT']);
