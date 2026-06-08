<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Validates Student Authentication and Profile Completion.
 */
function checkStudentAuth(): void
{
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
        header('Location: login.php');
        exit;
    }

    $currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));

    $conn = get_db_connection();
    $student = cpms_student_gate_by_user_id($conn, (int) $_SESSION['user_id']);
    $conn->close();

    if ($student === null) {
        header('Location: login.php');
        exit;
    }

    $isComplete = (bool) ($student['profile_completion']['complete'] ?? false);
    $_SESSION['profile_complete'] = $isComplete ? 1 : 0;
    $_SESSION['name'] = $student['full_name'] ?? ($_SESSION['name'] ?? 'Student');

    // NEVER block dashboard - only block company applications via API
    // Allow access to all pages - profile gate is handled at API level only
}

/**
 * Validates Recruiter Authentication and Profile Completion.
 */
function checkRecruiterAuth(): void
{
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'recruiter') {
        header('Location: login.php');
        exit;
    }

    $currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
    $isEdit = isset($_GET['edit']) && (string) $_GET['edit'] === '1';

    $conn = get_db_connection();
    $stmt = $conn->prepare('SELECT hr_name, company_name, profile_complete FROM recruiters WHERE user_id = ?');
    $userId = (int) $_SESSION['user_id'];
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();

    if (!$res) {
        header('Location: login.php');
        exit;
    }

    $isComplete = (int) ($res['profile_complete'] ?? 0) === 1;
    $_SESSION['profile_complete'] = $isComplete ? 1 : 0;
    $_SESSION['name'] = !empty($res['hr_name']) ? $res['hr_name'] : ($res['company_name'] ?? 'Recruiter');

    if (!$isComplete && $currentPage !== 'company-register.php') {
        header('Location: company-register.php');
        exit;
    }

    if ($isComplete && $currentPage === 'company-register.php' && !$isEdit) {
        header('Location: recruiter-dashboard.php');
        exit;
    }
}

/**
 * Validates Admin Authentication.
 */
function checkAdminAuth(): void
{
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: login.php');
        exit;
    }
}
