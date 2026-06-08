<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');
require_auth(null, true);

$conn = get_db_connection();
$role = (string) ($_SESSION['role'] ?? '');
$userId = (int) ($_SESSION['user_id'] ?? 0);
$action = sanitize_input($_GET['action'] ?? 'get');

if ($action === 'get') {
    $sql = 'SELECT * FROM notices WHERE is_active = 1 AND (target_role = ? OR target_role = "all") AND (expires_at IS NULL OR expires_at >= CURDATE()) ORDER BY created_at DESC';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $role);
    $stmt->execute();
    $notices = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $conn->close();
    send_json(['status' => 'success', 'data' => $notices]);
}

if ($role !== 'admin') {
    $conn->close();
    send_json(['status' => 'error', 'message' => 'Forbidden. Admin only endpoint.'], 403);
}

if ($action === 'create') {
    $request = get_request_json();
    $title = sanitize_input($request['title'] ?? '');
    $content = sanitize_input($request['content'] ?? '');
    $targetRole = sanitize_input($request['target_role'] ?? 'all');
    $expiresAt = sanitize_input($request['expires_at'] ?? '');

    if ($title === '' || $content === '') {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Title and content are required.'], 422);
    }

    $expires = $expiresAt === '' ? null : $expiresAt;
    $stmt = $conn->prepare('INSERT INTO notices (title, content, target_role, created_by, expires_at, is_active) VALUES (?, ?, ?, ?, ?, 1)');
    $stmt->bind_param('ssiss', $title, $content, $targetRole, $userId, $expires);
    $stmt->execute();
    $noticeId = $conn->insert_id;
    $stmt->close();
    $conn->close();
    send_json(['status' => 'success', 'message' => 'Notice created.', 'notice_id' => $noticeId]);
}

if ($action === 'update') {
    $request = get_request_json();
    $noticeId = (int) ($request['id'] ?? 0);
    $title = sanitize_input($request['title'] ?? '');
    $content = sanitize_input($request['content'] ?? '');
    $targetRole = sanitize_input($request['target_role'] ?? 'all');
    $expiresAt = sanitize_input($request['expires_at'] ?? '');
    $isActive = (int) (($request['is_active'] ?? 1) ? 1 : 0);

    if ($noticeId <= 0 || $title === '' || $content === '') {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'ID, title and content are required.'], 422);
    }

    $expires = $expiresAt === '' ? null : $expiresAt;
    $stmt = $conn->prepare('UPDATE notices SET title = ?, content = ?, target_role = ?, expires_at = ?, is_active = ? WHERE id = ?');
    $stmt->bind_param('ssissi', $title, $content, $targetRole, $expires, $isActive, $noticeId);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    send_json(['status' => 'success', 'message' => 'Notice updated.']);
}

if ($action === 'delete') {
    $noticeId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
    if ($noticeId <= 0) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Notice ID is required.'], 422);
    }

    $stmt = $conn->prepare('UPDATE notices SET is_active = 0 WHERE id = ?');
    $stmt->bind_param('i', $noticeId);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    send_json(['status' => 'success', 'message' => 'Notice deactivated.']);
}

$conn->close();
send_json(['status' => 'error', 'message' => 'Unknown action.'], 400);
