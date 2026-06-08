<?php
declare(strict_types=1);

require_once __DIR__ . '/php/auth_check.php';
require_once __DIR__ . '/db.php';

function fetch_student(mysqli $conn, int $userId): ?array
{
    $stmt = $conn->prepare(
        "SELECT s.*, u.email, u.phone, u.roll_number, u.id AS user_id
         FROM students s
         JOIN users u ON u.id = s.user_id
         WHERE s.user_id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    if ($student === null) {
        return null;
    }

    $student['skills'] = cpms_decode_list($student['skills'] ?? []);
    $student['projects'] = cpms_decode_structured_items($student['projects'] ?? []);
    $student['achievements'] = cpms_decode_list($student['achievements'] ?? []);
    $student['certifications'] = cpms_decode_list($student['certifications'] ?? []);
    $student['extra_curricular'] = cpms_decode_list($student['extra_curricular'] ?? []);
    $student['experience'] = cpms_decode_structured_items($student['experience'] ?? []);
    $student['profile_completion'] = cpms_profile_completion_details($student);
    cpms_persist_profile_completion($conn, (int) $student['id'], $student['profile_completion']);

    $_SESSION['student_id'] = (int) $student['id'];
    $_SESSION['profile_complete'] = !empty($student['profile_completion']['complete']) ? 1 : 0;

    return $student;
}

function count_student_applications(mysqli $conn, int $studentId): int
{
    $stmt = $conn->prepare('SELECT COUNT(*) AS c FROM applications WHERE student_id = ?');
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $count = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
    return $count;
}

function count_student_shortlisted(mysqli $conn, int $studentId): int
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM applications WHERE student_id = ? AND status = 'Shortlisted'");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $count = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
    return $count;
}

function count_student_quizzes(mysqli $conn, int $studentId): int
{
    $stmt = $conn->prepare('SELECT COUNT(*) AS c FROM quiz_scores WHERE student_id = ?');
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $count = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
    return $count;
}

function count_student_resumes(mysqli $conn, int $studentId): int
{
    $stmt = $conn->prepare('SELECT COUNT(*) AS c FROM resumes WHERE student_id = ?');
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $count = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
    return $count;
}

function fetch_recent_applications(mysqli $conn, int $studentId, int $limit = 3): array
{
    $stmt = $conn->prepare(
        "SELECT a.status, j.company_name
         FROM applications a
         JOIN job_drives j ON j.id = a.drive_id
         WHERE a.student_id = ?
         ORDER BY a.applied_at DESC
         LIMIT ?"
    );
    $stmt->bind_param('ii', $studentId, $limit);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function fetch_latest_resume_scan(mysqli $conn, int $studentId): ?array
{
    $stmt = $conn->prepare(
        "SELECT ats_score, scanned_at, file_path, original_name
         FROM resume_uploads
         WHERE student_id = ?
         ORDER BY scanned_at DESC
         LIMIT 1"
    );
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    return $row;
}

function profile_section_status(array $student): array
{
    $personal = cpms_has_meaningful_text($student['full_name'] ?? '')
        && cpms_valid_phone($student['phone'] ?? '')
        && cpms_has_meaningful_text($student['date_of_birth'] ?? '')
        && cpms_has_meaningful_text($student['gender'] ?? '')
        && cpms_has_meaningful_text($student['city'] ?? '')
        && cpms_has_meaningful_text($student['state'] ?? '')
        && cpms_valid_pincode($student['pincode'] ?? '')
        && cpms_has_meaningful_text($student['profile_photo'] ?? '');

    $academic = cpms_has_meaningful_text($student['college'] ?? '')
        && cpms_has_meaningful_text($student['branch'] ?? '')
        && (int) ($student['year'] ?? 0) > 0
        && (int) ($student['semester'] ?? 0) > 0
        && cpms_has_meaningful_text($student['roll_number'] ?? '')
        && cpms_valid_cgpa($student['cgpa'] ?? null)
        && cpms_valid_percentage($student['tenth_percent'] ?? null)
        && cpms_valid_percentage($student['twelfth_percent'] ?? null)
        && ($student['backlogs'] ?? '') !== '';

    $skills = count($student['skills'] ?? []) > 0;

    return [
        'personal' => $personal,
        'academic' => $academic,
        'skills' => $skills,
    ];
}
