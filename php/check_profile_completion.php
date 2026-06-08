<?php
declare(strict_types=1);

require_once __DIR__ . '/../php/config.php';
require_once __DIR__ . '/../php/auth_check.php';
require_once __DIR__ . '/../php/migrations.php';

checkStudentAuth();

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    send_json(['success' => false, 'message' => 'Unauthorized'], 401);
}

try {
    $conn = get_db_connection();

    $stmt = $conn->prepare('SELECT profile_completed, completion_percentage FROM student_profiles WHERE user_id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        // Profile doesn't exist, user needs to create it
        send_json([
            'success' => true,
            'profile_completed' => false,
            'completion_percentage' => 0,
            'message' => 'Profile not started'
        ]);
        return;
    }

    $profile = $result->fetch_assoc();

    send_json([
        'success' => true,
        'profile_completed' => (bool)$profile['profile_completed'],
        'completion_percentage' => (int)$profile['completion_percentage']
    ]);

} catch (Exception $e) {
    error_log('Profile check error: ' . $e->getMessage());
    send_json(['success' => false, 'message' => 'Failed to check profile'], 500);
}

function send_json(array $data, int $status_code = 200): void
{
    http_response_code($status_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
