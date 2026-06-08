<?php
/**
 * Role-based post-login redirect
 * Routes users to appropriate landing page based on role and profile completion
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/migrations.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$role = $_SESSION['role'] ?? null;
$user_id = $_SESSION['user_id'];

// Route based on role
if ($role === 'student') {
    // For students, check profile completion
    header('Location: ../profile-check.html');
    exit;
} elseif ($role === 'recruiter') {
    header('Location: ../recruiter-dashboard.php');
    exit;
} elseif ($role === 'admin') {
    header('Location: ../admin-dashboard.php');
    exit;
} else {
    // Default fallback
    header('Location: ../login.php');
    exit;
}
