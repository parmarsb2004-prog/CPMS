<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');
require_auth('student', true);

$conn = get_db_connection();
$userId = (int) ($_SESSION['user_id'] ?? 0);
$student = cpms_get_student_by_user_id($conn, $userId);
if (!$student) {
    $conn->close();
    send_json(['status' => 'error', 'message' => 'Student profile not found.'], 404);
}

$studentId = (int) $student['id'];
$action = sanitize_input($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($action === 'POST') {
    if (empty($_FILES['offer_letter']['tmp_name'])) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Offer letter PDF is required.'], 422);
    }

    $file = $_FILES['offer_letter'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Failed to upload file.'], 500);
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Offer letter must be 2MB or smaller.'], 422);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if ($mimeType !== 'application/pdf') {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Only PDF files are allowed.'], 422);
    }

    $appId = (int) ($_POST['application_id'] ?? 0);
    if ($appId <= 0) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Application ID is required.'], 422);
    }

    $stmt = $conn->prepare('SELECT id FROM applications WHERE id = ? AND student_id = ? LIMIT 1');
    $stmt->bind_param('ii', $appId, $studentId);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$exists) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Application not found or not owned by the student.'], 404);
    }

    $uploadDir = __DIR__ . '/../uploads/offer_letters';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Unable to create upload directory.'], 500);
    }

    $fileName = sprintf('offer_letter_student_%d_app_%d_%s.pdf', $studentId, $appId, bin2hex(random_bytes(8)));
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Unable to save uploaded file.'], 500);
    }

    $publicPath = 'uploads/offer_letters/' . $fileName;
    $updateStmt = $conn->prepare('UPDATE applications SET offer_letter = ? WHERE id = ?');
    $updateStmt->bind_param('si', $publicPath, $appId);
    $updateStmt->execute();
    $updateStmt->close();
    $conn->close();

    send_json(['status' => 'success', 'message' => 'Offer letter uploaded successfully.', 'offer_letter' => $publicPath]);
}

$stmt = $conn->prepare(
    'SELECT a.id AS application_id,
            j.company_name,
            j.role_name,
            a.applied_at,
            a.status AS current_status,
            COALESCE(a.result, a.status) AS result,
            a.offer_letter,
            i.interview_date,
            TIME(i.interview_date) AS interview_time,
            i.mode AS interview_mode,
            i.location_link AS venue_or_link,
            i.instructions AS notes
     FROM applications a
     JOIN job_drives j ON j.id = a.drive_id
     LEFT JOIN interviews i ON i.application_id = a.id
     WHERE a.student_id = ?
     ORDER BY a.applied_at DESC'
);
$stmt->bind_param('i', $studentId);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

foreach ($rows as &$row) {
    $row['company'] = $row['company_name'];
    $row['role'] = $row['role_name'];
    $row['applied_on'] = $row['applied_at'];
    $row['status'] = $row['result'];
    $row['offer_letter'] = $row['offer_letter'] ? $row['offer_letter'] : null;
    $row['interview_date'] = $row['interview_date'] ? substr($row['interview_date'], 0, 10) : null;
    $row['interview_time'] = $row['interview_time'] ?? null;
    unset($row['company_name'], $row['role_name'], $row['applied_at'], $row['result']);
}
unset($row);

send_json(['status' => 'success', 'data' => $rows]);
