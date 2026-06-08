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

function recruiter_owns_application(mysqli $conn, int $recruiterId, int $applicationId): bool
{
    $stmt = $conn->prepare(
        'SELECT a.id FROM applications a JOIN job_drives j ON j.id = a.drive_id WHERE a.id = ? AND j.recruiter_id = ? LIMIT 1'
    );
    $stmt->bind_param('ii', $applicationId, $recruiterId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (bool) $result;
}

if ($action === 'get') {
    if ($role === 'student') {
        $stmt = $conn->prepare(
            'SELECT f.*, j.company_name, j.role_name
             FROM student_feedback f
             JOIN job_drives j ON j.id = f.drive_id
             WHERE f.student_id = ? AND f.is_visible_to_student = 1
             ORDER BY f.created_at DESC'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        $conn->close();
        send_json(['status' => 'success', 'data' => $rows]);
    }

    if ($role === 'admin') {
        $studentId = (int) ($_GET['student_id'] ?? 0);
        $recruiterId = (int) ($_GET['recruiter_id'] ?? 0);
        $driveId = (int) ($_GET['drive_id'] ?? 0);

        $sql = 'SELECT f.*, j.company_name, j.role_name, s.full_name AS student_name, r.company_name AS recruiter_company FROM student_feedback f JOIN job_drives j ON j.id = f.drive_id JOIN students s ON s.id = f.student_id JOIN recruiters r ON r.id = f.recruiter_id WHERE 1=1';
        $params = [];
        $types = '';

        if ($studentId > 0) {
            $sql .= ' AND f.student_id = ?';
            $types .= 'i';
            $params[] = $studentId;
        }
        if ($recruiterId > 0) {
            $sql .= ' AND f.recruiter_id = ?';
            $types .= 'i';
            $params[] = $recruiterId;
        }
        if ($driveId > 0) {
            $sql .= ' AND f.drive_id = ?';
            $types .= 'i';
            $params[] = $driveId;
        }
        $sql .= ' ORDER BY f.created_at DESC';

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        $conn->close();
        send_json(['status' => 'success', 'data' => $rows]);
    }

    $conn->close();
    send_json(['status' => 'error', 'message' => 'Unauthorized to read feedback.'], 403);
}

if ($action === 'submit' && $role === 'recruiter') {
    $request = get_request_json();
    $applicationId = (int) ($request['application_id'] ?? 0);
    $studentId = (int) ($request['student_id'] ?? 0);
    $driveId = (int) ($request['drive_id'] ?? 0);
    $rating = (int) ($request['rating'] ?? 0);
    $feedbackText = sanitize_input($request['feedback_text'] ?? '');
    $feedbackType = sanitize_input($request['feedback_type'] ?? 'Overall');
    $visible = (int) (($request['is_visible_to_student'] ?? 1) ? 1 : 0);

    if ($applicationId <= 0 || $studentId <= 0 || $driveId <= 0 || $rating < 1 || $rating > 5) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Invalid feedback payload.'], 422);
    }

    if (!recruiter_owns_application($conn, $userId, $applicationId)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'You do not own this application.'], 403);
    }

    $stmt = $conn->prepare(
        'INSERT INTO student_feedback (student_id, recruiter_id, drive_id, application_id, rating, feedback_text, feedback_type, is_visible_to_student)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE rating = VALUES(rating), feedback_text = VALUES(feedback_text), feedback_type = VALUES(feedback_type), is_visible_to_student = VALUES(is_visible_to_student), updated_at = CURRENT_TIMESTAMP'
    );
    $stmt->bind_param('iiiisisi', $studentId, $userId, $driveId, $applicationId, $rating, $feedbackText, $feedbackType, $visible);
    $stmt->execute();
    $stmt->close();

    $notifyStmt = $conn->prepare('SELECT u.id FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ? LIMIT 1');
    $notifyStmt->bind_param('i', $studentId);
    $notifyStmt->execute();
    $studentUser = $notifyStmt->get_result()->fetch_assoc();
    $notifyStmt->close();

    if ($studentUser) {
        add_notification((int) $studentUser['id'], 'New feedback received', 'Your recruiter submitted feedback that is visible to you.', 'Application');
    }

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Feedback submitted successfully.']);
}

$conn->close();
send_json(['status' => 'error', 'message' => 'Unsupported action or role.'], 400);
