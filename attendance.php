<?php
// ─────────────────────────────────────────
// api/attendance.php — سجلات الحضور
// GET  ?action=list            — كل السجلات
// GET  ?action=stats           — الإحصائيات
// GET  ?action=export          — تصدير CSV
// POST action=log              — تسجيل حضور/تلاعب
// ─────────────────────────────────────────
require_once __DIR__ . '/config.php';

$user   = requireAuth();
$action = $_GET['action'] ?? '';
$pdo    = getDB();

// ─── الإحصائيات ───
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'stats') {
    $present = $pdo->query("SELECT COUNT(*) FROM attendance_logs WHERE status='حاضر'")->fetchColumn();
    $tamper  = $pdo->query("SELECT COUNT(*) FROM attendance_logs WHERE status='تلاعب'")->fetchColumn();
    $total   = $pdo->query("SELECT COUNT(*) FROM attendance_logs")->fetchColumn();
    $bound   = $pdo->query("SELECT COUNT(*) FROM students WHERE face_descriptor IS NOT NULL")->fetchColumn();
    respond(true, compact('present','tamper','total','bound'));
}

// ─── قائمة السجلات ───
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
    $limit  = max(1, min(500, (int)($_GET['limit'] ?? 100)));
    $offset = max(0, (int)($_GET['offset'] ?? 0));

    $stmt = $pdo->prepare("
        SELECT id, student_id, name, status, method, attempts, cred_status, session_id, logged_at
        FROM attendance_logs
        ORDER BY logged_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$limit, $offset]);
    respond(true, $stmt->fetchAll());
}

// ─── تصدير CSV ───
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'export') {
    $stmt = $pdo->query("SELECT id, name, student_id, logged_at, method, status FROM attendance_logs ORDER BY logged_at DESC");
    $rows = $stmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_export.csv"');
    header('Content-Type: application/json; charset=utf-8'); // override back for normal responses

    // نُرجع الملف مباشرة
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_export.csv"');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel Arabic
    fputcsv($out, ['الرقم','الاسم','الرقم الجامعي','الوقت','طريقة التحقق','الحالة']);
    foreach ($rows as $i => $r) {
        fputcsv($out, [$i+1, $r['name'], $r['student_id'], $r['logged_at'], $r['method'], $r['status']]);
    }
    fclose($out);
    exit;
}

// ─── تسجيل حضور ───
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $act  = $body['action'] ?? '';

    if ($act === 'log') {
        $studentId  = trim($body['student_id']  ?? '');
        $name       = trim($body['name']        ?? '');
        $status     = trim($body['status']      ?? 'حاضر');
        $method     = trim($body['method']      ?? 'Unknown');
        $attempts   = (int)($body['attempts']   ?? 1);
        $credStatus = trim($body['cred_status'] ?? '');
        $sessionId  = trim($body['session_id']  ?? bin2hex(random_bytes(8)));

        if (!$studentId || !$name) respond(false, null, 'MISSING_FIELDS');
        if (!in_array($status, ['حاضر','تلاعب','غائب'])) respond(false, null, 'INVALID_STATUS');

        $pdo->prepare("
            INSERT INTO attendance_logs (student_id, name, status, method, attempts, cred_status, session_id)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ")->execute([$studentId, $name, $status, $method, $attempts, $credStatus, $sessionId]);

        $newId = $pdo->lastInsertId();
        respond(true, ['log_id' => $newId, 'message' => 'ATTENDANCE_LOGGED']);
    }

    respond(false, null, 'UNKNOWN_ACTION');
}

respond(false, null, 'BAD_REQUEST');
