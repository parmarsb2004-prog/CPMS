<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_migration.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');

require_auth(null, true);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    send_json(['status' => 'error', 'message' => 'Invalid request method.'], 405);
}

$conn = get_db_connection();
$userId = (int) $_SESSION['user_id'];
$role = (string) $_SESSION['role'];
$data = get_request_json();
if (empty($data) && !empty($_POST)) {
    $data = $_POST;
}

function cpms_profile_debug_log(string $message, array $context = []): void
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
    if (!empty($context)) {
        $line .= ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    $line .= PHP_EOL;
    file_put_contents(app_storage_path('logs/profile_trace.txt'), $line, FILE_APPEND);
}

cpms_profile_debug_log('profile update request received', [
    'session_user_id' => $userId,
    'role' => $role,
    'post' => $data,
    'files' => array_keys($_FILES ?? []),
    'db_connected' => $conn->ping(),
]);

function cpms_parse_profile_list_input($value): array
{
    if (is_array($value)) {
        return array_values(array_filter(array_map(static fn ($item): string => trim((string) $item), $value)));
    }

    if (!is_string($value)) {
        return [];
    }

    $trimmed = trim($value);
    if ($trimmed === '') {
        return [];
    }

    if (($trimmed[0] ?? '') === '[') {
        return cpms_decode_list($trimmed);
    }

    return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $trimmed) ?: [])));
}

function cpms_parse_profile_projects_input($value): array
{
    if (is_array($value)) {
        return array_values(array_filter($value, static function ($item): bool {
            return is_array($item) && trim((string) ($item['title'] ?? '')) !== '';
        }));
    }

    if (!is_string($value) || trim($value) === '') {
        return [];
    }

    $decoded = json_decode($value, true);
    if (is_array($decoded)) {
        return cpms_decode_structured_items($decoded);
    }

    return [];
}

if (empty($data)) {
    send_json(['status' => 'error', 'message' => 'No profile data received.'], 422);
}

try {
    if ($role === 'student') {
        $student = cpms_get_student_by_user_id($conn, $userId);
        if ($student === null) {
            throw new RuntimeException('Student profile not found.');
        }

        $fullName = sanitize_input($data['full_name'] ?? $student['full_name'] ?? '');
        $branch = normalize_branch($data['branch'] ?? $data['department'] ?? $student['branch'] ?? '');
        $year = isset($data['year']) && $data['year'] !== '' ? (int) $data['year'] : (int) ($student['year'] ?? 0);
        $semester = isset($data['semester']) && $data['semester'] !== '' ? (int) $data['semester'] : (int) ($student['semester'] ?? 0);
        $cgpa = isset($data['cgpa']) && $data['cgpa'] !== '' ? (float) $data['cgpa'] : ($student['cgpa'] !== null ? (float) $student['cgpa'] : null);
        $backlogs = isset($data['backlogs']) && $data['backlogs'] !== '' ? (int) $data['backlogs'] : (int) ($student['backlogs'] ?? 0);
        $tenth = isset($data['tenth_percent']) && $data['tenth_percent'] !== '' ? (float) $data['tenth_percent'] : ($student['tenth_percent'] !== null ? (float) $student['tenth_percent'] : null);
        $twelfth = isset($data['twelfth_percent']) && $data['twelfth_percent'] !== '' ? (float) $data['twelfth_percent'] : ($student['twelfth_percent'] !== null ? (float) $student['twelfth_percent'] : null);
        $linkedin = sanitize_input($data['linkedin_url'] ?? $student['linkedin_url'] ?? '');
        $github = sanitize_input($data['github_url'] ?? $student['github_url'] ?? '');
        $portfolio = sanitize_input($data['portfolio_url'] ?? $student['portfolio_url'] ?? '');
        $placementStatus = sanitize_input($data['placement_status'] ?? $student['placement_status'] ?? 'Available');
        $summary = sanitize_input($data['profile_summary'] ?? $student['profile_summary'] ?? '');
        $college = sanitize_input($data['college'] ?? $student['college'] ?? 'UVPCE');
        $dob = sanitize_input($data['date_of_birth'] ?? $student['date_of_birth'] ?? '');
        $gender = sanitize_input($data['gender'] ?? $student['gender'] ?? '');
        $city = sanitize_input($data['city'] ?? $student['city'] ?? '');
        $state = sanitize_input($data['state'] ?? $student['state'] ?? '');
        $pincode = sanitize_input($data['pincode'] ?? $student['pincode'] ?? '');
        $phone = sanitize_input($data['phone'] ?? $student['phone'] ?? '');
        $rollNumber = strtoupper(sanitize_input($data['roll_number'] ?? $student['roll_number'] ?? ''));
        $skills = json_encode(cpms_parse_profile_list_input($data['skills'] ?? $student['skills'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $projects = json_encode(cpms_parse_profile_projects_input($data['projects'] ?? $student['projects'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $achievements = json_encode(cpms_parse_profile_list_input($data['achievements'] ?? $student['achievements'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $certifications = json_encode(cpms_parse_profile_list_input($data['certifications'] ?? $student['certifications'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $extraCurricular = json_encode(cpms_parse_profile_list_input($data['extra_curricular'] ?? $student['extra_curricular'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $experience = json_encode(cpms_parse_profile_projects_input($data['experience'] ?? $student['experience'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); // Reuse projects parser
        $profilePhoto = $student['profile_photo'] ?? null;

        // Handle photo upload or base64
        if (!empty($_FILES['profile_photo']['tmp_name'])) {
            $ext = strtolower(pathinfo((string) $_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowedExt, true)) {
                throw new RuntimeException('Profile photo must be JPG, PNG, or WEBP.');
            }

            $photoDir = app_storage_path('profiles');
            $fileName = 'student_' . $student['id'] . '_' . time() . '.' . $ext;
            $targetPath = $photoDir . DIRECTORY_SEPARATOR . $fileName;
            if (!move_uploaded_file((string) $_FILES['profile_photo']['tmp_name'], $targetPath)) {
                throw new RuntimeException('Failed to upload profile photo.');
            }
            $profilePhoto = 'storage/profiles/' . $fileName;
        } elseif (!empty($data['photo']) && strpos($data['photo'], 'data:image') === 0) {
            // Base64 photo
            $base64 = $data['photo'];
            $ext = 'png'; // Default
            if (strpos($base64, 'data:image/jpeg') === 0) $ext = 'jpg';
            elseif (strpos($base64, 'data:image/png') === 0) $ext = 'png';
            elseif (strpos($base64, 'data:image/webp') === 0) $ext = 'webp';

            $photoDir = app_storage_path('profiles');
            $fileName = 'student_' . $student['id'] . '_' . time() . '.' . $ext;
            $targetPath = $photoDir . DIRECTORY_SEPARATOR . $fileName;
            $imageData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $base64));
            if (!file_put_contents($targetPath, $imageData)) {
                throw new RuntimeException('Failed to save profile photo.');
            }
            $profilePhoto = 'storage/profiles/' . $fileName;
        }

        if ($fullName === '' || $branch === '') {
            throw new RuntimeException('Full name and branch are required.');
        }

        if ($phone !== '' && !cpms_valid_phone($phone)) {
            throw new RuntimeException('Phone number must be exactly 10 digits.');
        }

        if ($pincode !== '' && !cpms_valid_pincode($pincode)) {
            throw new RuntimeException('Pincode must be a valid 6 digit code.');
        }

        if ($cgpa !== null && !cpms_valid_cgpa($cgpa)) {
            throw new RuntimeException('CGPA must be between 0 and 10.');
        }

        if ($tenth !== null && !cpms_valid_percentage($tenth)) {
            throw new RuntimeException('10th percentage must be between 0 and 100.');
        }

        if ($twelfth !== null && !cpms_valid_percentage($twelfth)) {
            throw new RuntimeException('12th percentage must be between 0 and 100.');
        }

        $studentUpdateSql = "UPDATE students
             SET full_name = ?, college = ?, branch = ?, year = ?, semester = ?, date_of_birth = ?, gender = ?, city = ?, state = ?, pincode = ?,
                 cgpa = ?, backlogs = ?, tenth_percent = ?, twelfth_percent = ?, linkedin_url = ?, github_url = ?, portfolio_url = ?, placement_status = ?,
                 profile_summary = ?, skills = ?, projects = ?, achievements = ?, certifications = ?, extra_curricular = ?, experience = ?, profile_photo = ?
             WHERE user_id = ?";
        $stmt = $conn->prepare($studentUpdateSql);
        $stmt->bind_param(
            'sssissssssdidddsssssssssssi',
            $fullName,
            $college,
            $branch,
            $year,
            $semester,
            $dob,
            $gender,
            $city,
            $state,
            $pincode,
            $cgpa,
            $backlogs,
            $tenth,
            $twelfth,
            $linkedin,
            $github,
            $portfolio,
            $placementStatus,
            $summary,
            $skills,
            $projects,
            $achievements,
            $certifications,
            $extraCurricular,
            $experience,
            $profilePhoto,
            $userId
        );
        $stmt->execute();
        cpms_profile_debug_log('student profile update executed', [
            'session_user_id' => $userId,
            'student_user_lookup' => $userId,
            'sql' => $studentUpdateSql,
            'affected_rows' => $stmt->affected_rows,
        ]);
        $stmt->close();

        $userSql = 'UPDATE users SET phone = ?, roll_number = ? WHERE id = ?';
        $userStmt = $conn->prepare($userSql);
        $userStmt->bind_param('ssi', $phone, $rollNumber, $userId);
        $userStmt->execute();
        cpms_profile_debug_log('student user update executed', [
            'session_user_id' => $userId,
            'sql' => $userSql,
            'affected_rows' => $userStmt->affected_rows,
        ]);
        $userStmt->close();

        $student = cpms_get_student_by_user_id($conn, $userId);
        if ($student === null) {
            throw new RuntimeException('Student profile not found after update.');
        }

        $details = cpms_profile_completion_details($student);

        cpms_persist_profile_completion($conn, (int) $student['id'], $details);
        cpms_recalculate_student_applications($conn, (int) $student['id']);

        $_SESSION['name'] = $student['full_name'];
        $_SESSION['profile_complete'] = $details['complete'] ? 1 : 0;
        $_SESSION['profile_completion_score'] = $details['score'];
        cpms_profile_debug_log('student profile completion refreshed', [
            'session_user_id' => $userId,
            'student_id' => (int) $student['id'],
            'completion_score' => $details['score'] ?? 0,
            'profile_complete' => !empty($details['complete']) ? 1 : 0,
        ]);
    } elseif ($role === 'recruiter') {
        $companyName = sanitize_input($data['company_name'] ?? '');
        $hrName = sanitize_input($data['hr_name'] ?? '');
        $designation = sanitize_input($data['hr_designation'] ?? '');
        $website = sanitize_input($data['website'] ?? '');
        $about = sanitize_input($data['about_company'] ?? '');
        $industry = sanitize_input($data['industry_type'] ?? '');

        if ($companyName === '' || $hrName === '') {
            throw new RuntimeException('Company name and HR name are required.');
        }

        $stmt = $conn->prepare(
            'UPDATE recruiters SET company_name = ?, hr_name = ?, hr_designation = ?, website = ?, about_company = ?, industry_type = ?, profile_complete = 1 WHERE user_id = ?'
        );
        $stmt->bind_param('ssssssi', $companyName, $hrName, $designation, $website, $about, $industry, $userId);
        $stmt->execute();
        $stmt->close();
        
        $_SESSION['name'] = !empty($hrName) ? $hrName : $companyName;
        $_SESSION['profile_complete'] = 1;
    } else {
        throw new RuntimeException('Admin profile editing is not enabled here.');
    }

    $conn->close();
    send_json([
        'status' => 'success',
        'message' => 'Profile updated successfully.',
        'profile_completion' => $details ?? null,
        'redirect' => ($role === 'student') ? 'student-dashboard.php' : 'recruiter-dashboard.php'
    ]);
} catch (Throwable $throwable) {
    cpms_profile_debug_log('profile update failed', [
        'session_user_id' => $userId,
        'role' => $role,
        'error' => $throwable->getMessage(),
        'mysqli_error' => $conn->error ?? '',
    ]);
    $conn->close();
    send_json(['status' => 'error', 'message' => $throwable->getMessage()], 422);
}
