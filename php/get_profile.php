<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');

require_auth(null, true);

$conn = get_db_connection();
$userId = (int) $_SESSION['user_id'];
$role = (string) $_SESSION['role'];

$profile = null;

if ($role === 'student') {
    $profile = cpms_get_student_by_user_id($conn, $userId);

    if ($profile) {
        $profile['branch_short'] = short_branch($profile['branch'] ?? '');
        $profile['profile_completion'] = cpms_profile_completion_details($profile);
        cpms_persist_profile_completion($conn, (int) $profile['id'], $profile['profile_completion']);
        $_SESSION['profile_complete'] = !empty($profile['profile_completion']['complete']) ? 1 : 0;
        $_SESSION['name'] = $profile['full_name'] ?? ($_SESSION['name'] ?? 'Student');
    }
} elseif ($role === 'recruiter') {
    $stmt = $conn->prepare(
        "SELECT r.*, u.email, u.phone, u.role, u.is_approved
         FROM recruiters r
         JOIN users u ON u.id = r.user_id
         WHERE r.user_id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} else {
    $stmt = $conn->prepare('SELECT id, email, phone, role, is_approved, created_at, last_login FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($profile) {
        $profile['full_name'] = 'Placement Admin';
        $profile['designation'] = 'Placement Officer';
        $profile['college'] = 'UVPCE';
    }
}

$conn->close();

if (!$profile) {
    send_json(['status' => 'error', 'message' => 'Profile not found.'], 404);
}

send_json([
    'status' => 'success',
    'data' => $profile,
    'csrf_token' => $_SESSION['csrf_token'] ?? '',
]);
