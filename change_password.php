<?php
// change_password.php
require_once __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(false, null, 'METHOD_NOT_ALLOWED');
$user = requireAuth();
$body = json_decode(file_get_contents('php://input'), true);
$current = trim($body['current_password'] ?? '');
$newPass = trim($body['new_password'] ?? '');
if (!$current || !$newPass) respond(false, null, 'MISSING_FIELDS');
if (strlen($newPass) < 8) respond(false, null, 'PASSWORD_TOO_SHORT');
$pdo = getDB();
$stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$user['user_id']]);
$row = $stmt->fetch();
if (!$row) respond(false, null, 'USER_NOT_FOUND');
$valid = password_verify($current, $row['password']) || ($current === $row['password']);
if (!$valid) respond(false, null, 'CURRENT_PASS_MISMATCH');
$hash = password_hash($newPass, PASSWORD_DEFAULT);
$pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user['user_id']]);
respond(true, ['message' => 'PASSWORD_UPDATED']);
