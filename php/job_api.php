<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();

$action = sanitize_input($_GET['action'] ?? 'list');
$role = $_SESSION['role'] ?? '';

if ($action === 'list') {
    $_GET['action'] = 'get_jobs';
    require __DIR__ . '/api_student.php';
}

if ($action === 'apply') {
    $_GET['action'] = 'apply';
    require __DIR__ . '/api_student.php';
}

if ($action === 'get_notifications') {
    if ($role === 'student') {
        $_GET['action'] = 'get_notifications';
        require __DIR__ . '/api_student.php';
    }
    if ($role === 'recruiter') {
        $_GET['action'] = 'get_notifications';
        require __DIR__ . '/api_recruiter.php';
    }
    if ($role === 'admin') {
        $_GET['action'] = 'get_notifications';
        require __DIR__ . '/admin_api.php';
    }
}

if ($action === 'post_job') {
    $_GET['action'] = 'post_job';
    require __DIR__ . '/api_recruiter.php';
}

send_json(['status' => 'error', 'message' => 'Unsupported job_api action.'], 400);
