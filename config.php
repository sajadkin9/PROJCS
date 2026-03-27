<?php
// ══════════════════════════════════════════
//  config.php — إعدادات قاعدة البيانات
//  عدّل هذه القيم حسب إعدادات XAMPP/phpMyAdmin
// ══════════════════════════════════════════

define('DB_HOST', 'localhost');
define('DB_NAME', 'attendance_db');
define('DB_USER', 'root');        // اسم المستخدم في phpMyAdmin
define('DB_PASS', '');            // كلمة المرور (فارغة في XAMPP الافتراضي)
define('DB_CHARSET', 'utf8mb4');

// إنشاء اتصال PDO
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}

// رد JSON موحّد
function jsonResponse(bool $ok, $data = null, string $msg = '', int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok, 'data' => $data, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

// CORS للطلبات من نفس الخادم
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Auth-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// التحقق من التوكن
function requireAuth(): array {
    $token = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? '';
    if (!$token) jsonResponse(false, null, 'AUTH_REQUIRED', 401);

    $db  = getDB();
    $row = $db->prepare("SELECT user_id FROM auth_sessions WHERE token=? AND expires_at > NOW()");
    $row->execute([$token]);
    $session = $row->fetch();
    if (!$session) jsonResponse(false, null, 'SESSION_EXPIRED', 401);
    return $session;
}
