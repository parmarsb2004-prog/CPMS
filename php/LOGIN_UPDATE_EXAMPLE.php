<?php
/**
 * SAMPLE: How to update your login_process.php
 * 
 * REPLACE:
 *   header('Location: student-dashboard.php');
 * 
 * WITH:
 *   header('Location: profile-check.html');
 * 
 * And make sure to set $_SESSION['email']
 */

// ============================================
// BEFORE (OLD CODE - DELETE THIS)
// ============================================
/*
<?php
    // ... validate credentials ...
    $_SESSION['user_id'] = $userId;
    header('Location: student-dashboard.php');  // OLD - direct to dashboard
?>
*/

// ============================================
// AFTER (NEW CODE - USE THIS)
// ============================================
/*
<?php
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/migrations.php';  // Add this
    
    // ... validate credentials ...
    $_SESSION['user_id'] = $userId;
    $_SESSION['email'] = $userEmail;           // Add this
    $_SESSION['role'] = 'student';             // Make sure role is 'student'
    
    // NEW - Check profile first
    header('Location: ../profile-check.html');  // NEW redirect
?>
*/

// ============================================
// COMPLETE EXAMPLE
// ============================================
/*
<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/migrations.php';

session_start();

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (!$username || !$password) {
    $_SESSION['error'] = 'Username and password required';
    header('Location: ../login.php');
    exit;
}

try {
    $conn = get_db_connection();
    
    $stmt = $conn->prepare('SELECT id, email, password, role FROM users WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['error'] = 'Invalid credentials';
        header('Location: ../login.php');
        exit;
    }
    
    $user = $result->fetch_assoc();
    
    if (!password_verify($password, $user['password'])) {
        $_SESSION['error'] = 'Invalid credentials';
        header('Location: ../login.php');
        exit;
    }
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $user['role'];  // Important!
    
    // Route based on role and profile status
    if ($user['role'] === 'student') {
        // For students, check profile completion
        header('Location: ../profile-check.html');  // NEW
    } elseif ($user['role'] === 'recruiter') {
        header('Location: ../recruiter-dashboard.php');
    } elseif ($user['role'] === 'admin') {
        header('Location: ../admin-dashboard.php');
    } else {
        header('Location: ../login.php');
    }
    $conn->close();
    exit;
    
} catch (Exception $e) {
    error_log('Login error: ' . $e->getMessage());
    $_SESSION['error'] = 'An error occurred during login';
    header('Location: ../login.php');
    exit;
}
?>
*/

// ============================================
// KEY CHANGES SUMMARY
// ============================================
/*
1. ADD THESE LINES:
   - require_once __DIR__ . '/migrations.php';
   - $_SESSION['email'] = $user['email'];
   - header('Location: ../profile-check.html');  // Instead of dashboard
   
2. MAKE SURE:
   - Session role is 'student' for student accounts
   - All required fields are in users table (id, email, password, role)
   - profile-check.html exists in root directory
   - student-profile-setup-new.php exists in root directory

3. TEST:
   - New student login → should see profile form
   - Previously completed student login → should see dashboard
*/

?>
