<?php
// api/students.php — إدارة الطلاب وبصمة الوجه
require_once 'config.php';
requireAuth();

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id = $_GET['id'] ?? '';
    if ($id) {
        $stmt = $db->prepare(
            "SELECT student_id, full_name, face_descriptor, face_thumb, registered_at
             FROM students WHERE student_id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) jsonResponse(false, null, 'STUDENT_NOT_FOUND', 404);
        if ($row['face_descriptor'])
            $row['face_descriptor'] = json_decode($row['face_descriptor'], true);
        jsonResponse(true, $row);
    } else {
        $stmt = $db->query(
            "SELECT student_id, full_name,
                    (face_descriptor IS NOT NULL) AS face_bound,
                    registered_at
             FROM students ORDER BY full_name"
        );
        jsonResponse(true, $stmt->fetchAll());
    }
}

if ($method === 'POST') {
    $body  = json_decode(file_get_contents('php://input'), true);
    $id    = $body['student_id']      ?? '';
    $desc  = $body['face_descriptor'] ?? null;
    $thumb = $body['face_thumb']      ?? null;
    if (!$id) jsonResponse(false, null, 'MISSING_STUDENT_ID', 400);
    $check = $db->prepare("SELECT id FROM students WHERE student_id = ?");
    $check->execute([$id]);
    if (!$check->fetch()) jsonResponse(false, null, 'STUDENT_NOT_FOUND', 404);
    $descJson = $desc ? json_encode($desc) : null;
    $db->prepare(
        "UPDATE students SET face_descriptor=?, face_thumb=?, registered_at=NOW()
         WHERE student_id=?"
    )->execute([$descJson, $thumb, $id]);
    jsonResponse(true, null, 'FACE_SAVED');
}

jsonResponse(false, null, 'METHOD_NOT_ALLOWED', 405);
