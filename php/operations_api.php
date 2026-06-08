<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();

$action = sanitize_input($_GET['action'] ?? '');

if ($action === 'schedule_interview') {
    $_GET['action'] = 'schedule_interview';
    require __DIR__ . '/api_recruiter.php';
}

if ($action === 'send_offer') {
    require_auth('recruiter', true);

    $conn = get_db_connection();
    $userId = (int) $_SESSION['user_id'];
    $appId = (int) ($_GET['app_id'] ?? 0);

    $recruiterStmt = $conn->prepare('SELECT id, company_name FROM recruiters WHERE user_id = ? LIMIT 1');
    $recruiterStmt->bind_param('i', $userId);
    $recruiterStmt->execute();
    $recruiter = $recruiterStmt->get_result()->fetch_assoc();
    $recruiterStmt->close();

    if (!$recruiter) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Recruiter profile not found.'], 404);
    }

    $ownershipStmt = $conn->prepare(
        "SELECT a.id, u.id AS student_user_id
         FROM applications a
         JOIN job_drives j ON j.id = a.drive_id
         JOIN students s ON s.id = a.student_id
         JOIN users u ON u.id = s.user_id
         WHERE a.id = ? AND j.recruiter_id = ?
         LIMIT 1"
    );
    $ownershipStmt->bind_param('ii', $appId, $recruiter['id']);
    $ownershipStmt->execute();
    $row = $ownershipStmt->get_result()->fetch_assoc();
    $ownershipStmt->close();

    if (!$row) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Application not found for this recruiter.'], 404);
    }

    $updateStmt = $conn->prepare('UPDATE applications SET status = "Selected", current_round = "Offer" WHERE id = ?');
    $updateStmt->bind_param('i', $appId);
    $updateStmt->execute();
    $updateStmt->close();

    add_notification((int) $row['student_user_id'], 'Offer letter update', "You have been selected by {$recruiter['company_name']}.", 'Offer');

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Candidate marked as selected and notified.']);
}

send_json(['status' => 'error', 'message' => 'Unsupported operations_api action.'], 400);
