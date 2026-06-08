<?php
/**
 * SAVE TEMPLATE PREFERENCE
 * Small AJAX helper for resume_builder.php
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_migration.php';

header('Content-Type: application/json; charset=utf-8');

try {
    require_auth('student', true);

    $data = get_request_json();
    $template = sanitize_input($data['template'] ?? 'classic');
    $userId = (int) $_SESSION['user_id'];

    $conn = get_db_connection();

    $stmt = $conn->prepare("UPDATE students SET selected_template = ? WHERE user_id = ?");
    if (!$stmt) throw new mysqli_sql_exception($conn->error);

    $stmt->bind_param('si', $template, $userId);

    if ($stmt->execute()) {
        send_json(['status' => 'success', 'message' => 'Template saved.']);
    } else {
        send_json(['status' => 'error', 'message' => 'Failed to save template selection.']);
    }

    $stmt->close();
    $conn->close();

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
