<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    send_json(['status' => 'error', 'message' => 'Invalid request method.'], 405);
}

verify_csrf($_POST['csrf_token'] ?? null);

$identifier = sanitize_input($_POST['identifier'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if ($identifier === '' || $password === '') {
    send_json(['status' => 'error', 'message' => 'Identifier and password are required.'], 422);
}

if (!check_rate_limit($identifier)) {
    send_json(['status' => 'error', 'message' => 'Too many failed attempts. Try again after 15 minutes.'], 429);
}

$conn = get_db_connection();
$stmt = $conn->prepare(
    "SELECT id, email, phone, roll_number, password_hash, role, is_approved
     FROM users
     WHERE email = ? OR phone = ? OR roll_number = ?
     LIMIT 1"
);
$stmt->bind_param('sss', $identifier, $identifier, $identifier);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    $conn->close();
    record_login_attempt($identifier);
    send_json(['status' => 'error', 'message' => 'Account not found.']);
}

if ($user['role'] === 'recruiter' && (int) $user['is_approved'] !== 1) {
    $conn->close();
    send_json(['status' => 'error', 'message' => 'Your recruiter account is pending admin approval.']);
}

if (!password_verify($password, $user['password_hash'])) {
    $conn->close();
    record_login_attempt($identifier);
    send_json(['status' => 'error', 'message' => 'Incorrect password.']);
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['role'] = $user['role'];
$_SESSION['email'] = $user['email'];
$_SESSION['last_active_at'] = time();

$update = $conn->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
$update->bind_param('i', $user['id']);
$update->execute();
$update->close();

clear_login_attempts($identifier);

$redirect = 'login.php';
$name = 'User';
$isProfileComplete = 1;

if ($user['role'] === 'student') {
    $student = cpms_student_gate_by_user_id($conn, (int) $user['id']);
    if ($student === null) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Student profile not found.'], 404);
    }

    $name = (string) ($student['full_name'] ?? 'Student');
    $isProfileComplete = (int) (($student['profile_completion']['complete'] ?? false) ? 1 : 0);
    $redirect = 'student-dashboard.php';
} elseif ($user['role'] === 'recruiter') {
    $stmt = $conn->prepare("SELECT hr_name, company_name, profile_complete FROM recruiters WHERE user_id = ?");
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $recruiterData = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($recruiterData) {
        $name = !empty($recruiterData['hr_name']) ? $recruiterData['hr_name'] : ($recruiterData['company_name'] ?? 'Recruiter');
        $isProfileComplete = (int) ($recruiterData['profile_complete'] ?? 0);
    } else {
        $isProfileComplete = 0;
    }
    $redirect = $isProfileComplete === 1 ? 'recruiter-dashboard.php' : 'company-register.php';
} elseif ($user['role'] === 'admin') {
    $primaryAdminEmail = defined('CPMS_PRIMARY_ADMIN_EMAIL') ? CPMS_PRIMARY_ADMIN_EMAIL : 'admin@uvpce.ac.in';
    if ((int) $user['is_approved'] !== 1 && $user['email'] !== $primaryAdminEmail) {
        $conn->close();
        record_login_attempt($identifier);
        send_json(['status' => 'error', 'message' => 'Admin access is pending approval.']);
    }

    $name = 'Administrator';
    $isProfileComplete = 1;
    $redirect = 'admin-dashboard.php';
}

$_SESSION['name'] = $name;
$_SESSION['profile_complete'] = $isProfileComplete;

$logLine = sprintf(
    "[%s] id=%s role=%s profile_complete=%s redirect=%s identifier=%s\n",
    date('Y-m-d H:i:s'),
    (string) $user['id'],
    (string) $user['role'],
    (string) $isProfileComplete,
    (string) $redirect,
    (string) $identifier
);
file_put_contents(app_storage_path('logs/login_redirect.log'), $logLine, FILE_APPEND);

$conn->close();

send_json([
    'status' => 'success',
    'message' => 'Login successful.',
    'role' => $user['role'],
    'redirect' => $redirect,
    'name' => $name,
    'profile_complete' => $isProfileComplete
]);
