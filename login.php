<?php
// api/login.php — تسجيل الدخول
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST')
    jsonResponse(false, null, 'METHOD_NOT_ALLOWED', 405);

$body    = json_decode(file_get_contents('php://input'), true);
$username = trim($body['username'] ?? '');
$password = trim($body['password'] ?? '');

if (!$username || !$password)
    jsonResponse(false, null, 'MISSING_CREDENTIALS', 400);

$db  = getDB();
$stmt = $db->prepare("SELECT id, password, role FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password']))
    jsonResponse(false, null, 'ACCESS_DENIED', 401);

// إنشاء توكن جلسة
$token = bin2hex(random_bytes(32));
$db->prepare("INSERT INTO auth_sessions (token, user_id, expires_at)
              VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 8 HOUR))")
   ->execute([$token, $user['id']]);

jsonResponse(true, ['token' => $token, 'role' => $user['role']], 'LOGIN_OK');
