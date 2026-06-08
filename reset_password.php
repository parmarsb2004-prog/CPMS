<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken(?string $token): bool
{
    return !empty($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function redirectToForgot(): void
{
    header('Location: forgot_password.php');
    exit;
}

if (empty($_SESSION['password_reset_verified']) || empty($_SESSION['password_reset_user_id'])) {
    redirectToForgot();
}

$userId = (int) $_SESSION['password_reset_user_id'];
$message = '';
$alertType = 'info';
$passwordUpdated = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $alertType = 'danger';
        $message = 'Invalid security token. Refresh and try again.';
    } else {
        $password = trim((string) ($_POST['password'] ?? ''));
        $confirmPassword = trim((string) ($_POST['confirm_password'] ?? ''));

        if ($password === '' || $confirmPassword === '') {
            $alertType = 'danger';
            $message = 'Both password fields are required.';
        } elseif ($password !== $confirmPassword) {
            $alertType = 'danger';
            $message = 'Passwords do not match.';
        } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
            $alertType = 'danger';
            $message = 'Password must be at least 8 characters long, contain one uppercase letter and one number.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $conn = db();
            $stmt = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $userId);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ?');
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $stmt->close();
            $conn->close();

            unset($_SESSION['password_reset_verified'], $_SESSION['password_reset_id'], $_SESSION['password_reset_user_id'], $_SESSION['password_reset_destination'], $_SESSION['password_reset_via'], $_SESSION['password_reset_sent_at']);
            $passwordUpdated = true;
            header('Location: login.php?reset=success');
            exit;
        }
    }
}

$csrfToken = generateCsrfToken();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - CPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; background: linear-gradient(135deg, #0a2647 0%, #144272 100%); color: #fff; }
        .card { border-radius: 1.2rem; box-shadow: 0 24px 60px rgba(15,23,42,.35); }
        .form-text { color: #dbeafe; }
        .strength { font-weight: 700; }
    </style>
</head>
<body>
<div class="d-flex align-items-center justify-content-center min-vh-100 px-3">
    <div class="card w-100" style="max-width:500px;">
        <div class="card-body p-5">
            <h2 class="card-title text-center mb-3">Reset Your Password</h2>
            <p class="text-center text-muted mb-4">Set a new secure password for your CPMS account.</p>
            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($alertType) ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <form method="POST" id="resetForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <div class="mb-4">
                    <label for="password" class="form-label">New Password</label>
                    <input type="password" name="password" id="password" class="form-control form-control-lg" placeholder="New password" required autofocus>
                </div>
                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control form-control-lg" placeholder="Confirm password" required>
                </div>
                <div class="mb-3 form-text">
                    Use at least 8 characters, including 1 uppercase letter and 1 number.
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-success btn-lg">Update Password</button>
                </div>
            </form>
            <p class="text-center text-muted mt-4 mb-0">Remembered your password? <a href="login.php" class="text-white text-decoration-underline">Login here</a></p>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const form = document.getElementById('resetForm');
form.addEventListener('submit', function (event) {
    const password = document.getElementById('password').value.trim();
    const confirmPassword = document.getElementById('confirm_password').value.trim();
    const strongPattern = /^(?=.*[A-Z])(?=.*\d).{8,}$/;
    if (!strongPattern.test(password)) {
        event.preventDefault();
        alert('Password must be at least 8 characters long and include one uppercase letter and one number.');
        return;
    }
    if (password !== confirmPassword) {
        event.preventDefault();
        alert('Passwords do not match.');
    }
});
</script>
</body>
</html>
