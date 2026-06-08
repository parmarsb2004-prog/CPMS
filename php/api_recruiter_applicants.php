<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');
require_auth('recruiter', true);

$conn = get_db_connection();
$userId = (int) ($_SESSION['user_id'] ?? 0);
$recruiterStmt = $conn->prepare('SELECT id, company_name FROM recruiters WHERE user_id = ? LIMIT 1');
$recruiterStmt->bind_param('i', $userId);
$recruiterStmt->execute();
$recruiter = $recruiterStmt->get_result()->fetch_assoc();
$recruiterStmt->close();

if (!$recruiter) {
    $conn->close();
    send_json(['status' => 'error', 'message' => 'Recruiter profile not found.'], 404);
}

$action = sanitize_input($_GET['action'] ?? 'get_applicants');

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

if ($action === 'get_applicants') {
    $driveId = (int) ($_GET['drive_id'] ?? 0);
    $status = sanitize_input($_GET['status'] ?? '');
    $branch = sanitize_input($_GET['branch'] ?? '');
    $minCgpa = (float) ($_GET['min_cgpa'] ?? 0);

    $sql = "SELECT a.id AS application_id, a.drive_id, a.student_id, a.status, a.result, a.applied_at,
                   s.full_name, s.branch, s.cgpa, s.backlogs, s.skills, u.email,
                   j.role_name, j.company_name
            FROM applications a
            JOIN students s ON s.id = a.student_id
            JOIN users u ON u.id = s.user_id
            JOIN job_drives j ON j.id = a.drive_id
            WHERE j.recruiter_id = ?";
    $types = 'i';
    $params = [$recruiter['id']];

    if ($driveId > 0) {
        $sql .= ' AND a.drive_id = ?';
        $types .= 'i';
        $params[] = $driveId;
    }
    if ($status !== '') {
        $sql .= ' AND a.status = ?';
        $types .= 's';
        $params[] = $status;
    }
    if ($branch !== '') {
        $sql .= ' AND s.branch = ?';
        $types .= 's';
        $params[] = $branch;
    }
    if ($minCgpa > 0) {
        $sql .= ' AND s.cgpa >= ?';
        $types .= 'd';
        $params[] = $minCgpa;
    }

    $sql .= ' ORDER BY a.applied_at DESC';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $applicants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($applicants as &$applicant) {
        $applicant['skills'] = cpms_decode_list($applicant['skills'] ?? []);
        $applicant['resume_link'] = 'php/resume_api.php?action=download&student_id=' . urlencode((string) $applicant['student_id']);
        $applicant['resume_available'] = true;
    }
    unset($applicant);

    $conn->close();
    send_json(['status' => 'success', 'data' => $applicants]);
}

if ($action === 'update_status') {
    $request = get_request_json();
    $applicationId = (int) ($request['application_id'] ?? 0);
    $actionType = sanitize_input($request['action'] ?? '');

    $statusMap = [
        'shortlist' => 'Shortlisted',
        'reject' => 'Rejected',
        'select' => 'Selected',
        'apply' => 'Applied',
    ];

    if (!isset($statusMap[$actionType])) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Invalid action.'], 422);
    }

    if ($applicationId <= 0) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Application ID is required.'], 422);
    }

    if (!recruiter_owns_application($conn, (int) $recruiter['id'], $applicationId)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'You do not have access to this application.'], 403);
    }

    $newStatus = $statusMap[$actionType];
    $stmt = $conn->prepare('UPDATE applications SET status = ?, result = ?, current_round = ? WHERE id = ?');
    $stmt->bind_param('sssi', $newStatus, $newStatus, $newStatus, $applicationId);
    $stmt->execute();
    $stmt->close();

    $notifyStmt = $conn->prepare(
        'SELECT u.id AS user_id FROM applications a JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id WHERE a.id = ? LIMIT 1'
    );
    $notifyStmt->bind_param('i', $applicationId);
    $notifyStmt->execute();
    $studentUser = $notifyStmt->get_result()->fetch_assoc();
    $notifyStmt->close();

    if ($studentUser) {
        add_notification((int) $studentUser['user_id'], "Application status updated", "Your application status has been changed to {$newStatus}.", 'Application');
    }

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Application status updated.', 'new_status' => $newStatus]);
}

$conn->close();
send_json(['status' => 'error', 'message' => 'Unknown action.'], 400);
