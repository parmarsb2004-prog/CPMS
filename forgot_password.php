<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

// SQL to create the password_resets table:
// CREATE TABLE IF NOT EXISTS password_resets (
//   id INT AUTO_INCREMENT PRIMARY KEY,
//   user_id INT NOT NULL,
//   otp VARCHAR(255) NOT NULL,
//   expires_at DATETIME NOT NULL,
//   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
//   last_sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
//   attempts INT NOT NULL DEFAULT 0,
//   used_at DATETIME NULL,
//   CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
// );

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

function isValidEmail(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidMobile(string $value): bool
{
    return preg_match('/^\d{10}$/', $value) === 1;
}

function maskEmail(string $email): string
{
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return $email;
    }
    $local = $parts[0];
    $domain = $parts[1];
    $visible = min(3, strlen($local));
    return substr($local, 0, $visible) . str_repeat('*', max(0, strlen($local) - $visible)) . '@' . $domain;
}

function maskPhone(string $phone): string
{
    return '******' . substr($phone, -4);
}

function sendOtpEmail(string $email, string $otp): bool
{
    $subject = 'CPMS Password Reset OTP';
    $message = "Dear user,\n\nYour OTP for password reset is: {$otp}\nThis OTP expires in 5 minutes.\n\nIf you did not request this, ignore this message.\n\nThanks,\nCPMS Team";
    $headers = 'From: noreply@cpms.local' . "\r\n" . 'Reply-To: noreply@cpms.local' . "\r\n";
    return mail($email, $subject, $message, $headers);
}

function sendOtpSms(string $mobile, string $otp): bool
{
    // Simulated SMS for localhost use.
    // Replace this section with an actual SMS provider call if required.
    $_SESSION['simulated_sms'] = "OTP sent to {$mobile}: {$otp}";
    return true;
}

$identifier = '';
$alertType = 'info';
$message = '';
$showForm = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrf)) {
        $alertType = 'danger';
        $message = 'Security token mismatch. Please refresh and try again.';
    } else {
        $input = trim((string) ($_POST['identifier'] ?? ''));
        if ($input === '') {
            $alertType = 'danger';
            $message = 'Please enter your email or mobile number.';
        } else {
            $identifier = $input;
            $phone = preg_replace('/\D+/', '', $identifier);
            $searchField = '';
            $searchValue = '';

            if (isValidEmail($identifier)) {
                $searchField = 'email';
                $searchValue = $identifier;
            } elseif (strlen($phone) === 10 && isValidMobile($phone)) {
                $searchField = 'phone';
                $searchValue = $phone;
            } else {
                $alertType = 'danger';
                $message = 'Enter a valid email address or 10-digit mobile number.';
            }

            if ($searchField !== '') {
                $conn = db();
                $stmt = $conn->prepare("SELECT id, email, phone FROM users WHERE {$searchField} = ? LIMIT 1");
                $stmt->bind_param('s', $searchValue);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (empty($user)) {
                    $alertType = 'danger';
                    $message = 'No account found with that email or mobile number.';
                } else {
                    $otp = (string) random_int(100000, 999999);
                    $otpHash = password_hash($otp, PASSWORD_DEFAULT);
                    $expiresAt = date('Y-m-d H:i:s', time() + 300);
                    $stmt = $conn->prepare(
                        'INSERT INTO password_resets (user_id, otp, expires_at, created_at, last_sent_at, attempts) VALUES (?, ?, ?, NOW(), NOW(), 0)'
                    );
                    $stmt->bind_param('iss', $user['id'], $otpHash, $expiresAt);
                    $stmt->execute();
                    $resetId = $conn->insert_id;
                    $stmt->close();

                    $destination = '';
                    $via = '';
                    $sent = false;

                    if ($searchField === 'email') {
                        $destination = maskEmail($user['email']);
                        $via = 'email';
                        $sent = sendOtpEmail($user['email'], $otp);
                    } else {
                        $destination = maskPhone($user['phone']);
                        $via = 'mobile';
                        $sent = sendOtpSms($user['phone'], $otp);
                    }

                    $_SESSION['password_reset_id'] = $resetId;
                    $_SESSION['password_reset_user_id'] = $user['id'];
                    $_SESSION['password_reset_destination'] = $destination;
                    $_SESSION['password_reset_via'] = $via;
                    $_SESSION['password_reset_sent_at'] = time();

                    $alertType = $sent ? 'success' : 'warning';
                    $message = $sent ? 'OTP has been sent. Please check your inbox or SMS.' : 'OTP generated, but the message delivery failed. Please try again later.';
                    $showForm = false;

                    header('Location: verify_otp.php');
                    exit;
                }
            }
        }
    }
}

$csrfToken = generateCsrfToken();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - CPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border-radius: 1.2rem; box-shadow: 0 24px 60px rgba(15,23,42,.15); }
        .form-icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #9ca3af; }
        .form-control { padding-left: 3rem; }
        .btn-send { min-width: 150px; }
        .spinner-border { width: 1rem; height: 1rem; }
    </style>
</head>
<body>
<div class="d-flex align-items-center justify-content-center min-vh-100 px-3">
    <div class="card p-4 p-md-5 w-100" style="max-width: 480px;">
        <div class="text-center mb-4">
            <h1 class="h3 mb-1">Forgot Password</h1>
            <p class="text-muted mb-0">Enter your email or mobile number to receive a one-time password.</p>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($alertType) ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($showForm): ?>
        <form method="POST" id="forgotForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="mb-4 position-relative">
                <span class="form-icon"><i class="bi bi-envelope-fill"></i></span>
                <input type="text" name="identifier" id="identifier" class="form-control form-control-lg" placeholder="Email or Mobile Number" value="<?= htmlspecialchars($identifier) ?>" required autofocus>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-send" id="sendBtn">
                    <span id="btnText">Send OTP</span>
                    <span id="btnSpinner" class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
                </button>
            </div>
        </form>
        <?php endif; ?>

        <p class="text-center text-muted mt-4 mb-0">Remembered your password? <a href="login.php">Return to login</a></p>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const form = document.getElementById('forgotForm');
const sendBtn = document.getElementById('sendBtn');
const btnText = document.getElementById('btnText');
const btnSpinner = document.getElementById('btnSpinner');

if (form) {
    form.addEventListener('submit', function (event) {
        const identifier = document.getElementById('identifier').value.trim();
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const phonePattern = /^\d{10}$/;
        if (!emailPattern.test(identifier) && !phonePattern.test(identifier)) {
            event.preventDefault();
            alert('Please enter a valid email address or 10-digit mobile number.');
            return;
        }
        sendBtn.disabled = true;
        btnSpinner.classList.remove('d-none');
        btnText.textContent = 'Sending...';
    });
}
</script>
</body>
</html>
