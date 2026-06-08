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

function maskEmail(string $email): string
{
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return $email;
    }
    $local = $parts[0];
    $visible = min(3, strlen($local));
    return substr($local, 0, $visible) . str_repeat('*', max(0, strlen($local) - $visible)) . '@' . $parts[1];
}

function maskPhone(string $phone): string
{
    return '******' . substr($phone, -4);
}

$resetId = (int) ($_SESSION['password_reset_id'] ?? 0);
$userId = (int) ($_SESSION['password_reset_user_id'] ?? 0);
$destination = $_SESSION['password_reset_destination'] ?? '';
$via = $_SESSION['password_reset_via'] ?? 'email';
$message = '';
$alertType = 'info';
$showForm = true;
$expiresAt = null;
$attemptsRemaining = 3;
$blocked = false;

if ($resetId <= 0 || $userId <= 0) {
    redirectToForgot();
}

$conn = db();
$stmt = $conn->prepare('SELECT * FROM password_resets WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $resetId, $userId);
$stmt->execute();
$record = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$record) {
    redirectToForgot();
}

$now = new DateTimeImmutable('now');
$expiresAt = new DateTimeImmutable($record['expires_at']);
$usedAt = $record['used_at'] ? new DateTimeImmutable($record['used_at']) : null;
$attemptsRemaining = max(0, 3 - (int) $record['attempts']);
$blocked = (int) $record['attempts'] >= 3;

if ($usedAt !== null) {
    $_SESSION['reset_message'] = 'This OTP has already been used. Start again.';
    redirectToForgot();
}

if ($expiresAt < $now && $_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['resend'])) {
    $alertType = 'danger';
    $message = 'The OTP has expired. Please resend a new OTP.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $alertType = 'danger';
        $message = 'Invalid security token. Refresh and try again.';
    } elseif (isset($_POST['resend'])) {
        $lastSent = new DateTimeImmutable($record['last_sent_at']);
        if ($lastSent->getTimestamp() + 30 > $now->getTimestamp()) {
            $waitSeconds = $lastSent->getTimestamp() + 30 - $now->getTimestamp();
            $alertType = 'warning';
            $message = "Please wait {$waitSeconds} seconds before resending OTP.";
        } else {
            $otp = (string) random_int(100000, 999999);
            $otpHash = password_hash($otp, PASSWORD_DEFAULT);
            $expiresAt = date('Y-m-d H:i:s', time() + 300);
            $update = $conn->prepare('UPDATE password_resets SET otp = ?, expires_at = ?, last_sent_at = NOW(), attempts = 0, used_at = NULL WHERE id = ?');
            $update->bind_param('ssi', $otpHash, $expiresAt, $resetId);
            $update->execute();
            $update->close();
            $record['last_sent_at'] = date('Y-m-d H:i:s');
            $record['attempts'] = 0;
            $blocked = false;
            $attemptsRemaining = 3;

            if ($via === 'email') {
                $stmt = $conn->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($user && filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
                    mail($user['email'], 'Your new CPMS OTP', "Your new OTP is {$otp}. It expires in 5 minutes.", 'From: noreply@cpms.local');
                }
            } else {
                $_SESSION['simulated_sms'] = "OTP resent to {$destination}: {$otp}";
            }
            $alertType = 'success';
            $message = 'A fresh OTP has been sent.';
        }
    } else {
        $otpInput = trim((string) ($_POST['otp'] ?? ''));
        if ($blocked) {
            $alertType = 'danger';
            $message = 'Maximum OTP attempts reached. Start over.';
        } elseif (!preg_match('/^\d{6}$/', $otpInput)) {
            $alertType = 'danger';
            $message = 'Enter a valid 6-digit OTP.';
        } else {
            if ($expiresAt < $now) {
                $alertType = 'danger';
                $message = 'Your OTP has expired. Please resend a new code.';
            } elseif (password_verify($otpInput, $record['otp'])) {
                $update = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
                $update->bind_param('i', $resetId);
                $update->execute();
                $update->close();
                $_SESSION['password_reset_verified'] = true;
                header('Location: reset_password.php');
                exit;
            } else {
                $record['attempts'] = (int) $record['attempts'] + 1;
                $update = $conn->prepare('UPDATE password_resets SET attempts = ? WHERE id = ?');
                $update->bind_param('ii', $record['attempts'], $resetId);
                $update->execute();
                $update->close();
                $attemptsRemaining = max(0, 3 - $record['attempts']);
                $alertType = 'danger';
                $message = $attemptsRemaining > 0 ? "Incorrect OTP. {$attemptsRemaining} attempt(s) remaining." : 'Maximum attempts reached. Please resend OTP or start over.';
            }
        }
    }
}

$conn->close();
$csrfToken = generateCsrfToken();
$expiresTimestamp = $expiresAt->getTimestamp();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - CPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff; }
        .card { border-radius: 1.2rem; box-shadow: 0 24px 60px rgba(15,23,42,.35); }
        .countdown { font-weight: 600; }
        .masked { font-family: Menlo, Monaco, monospace; }
        .btn-resend[disabled] { cursor: not-allowed; }
    </style>
</head>
<body>
<div class="d-flex align-items-center justify-content-center min-vh-100 px-3">
    <div class="card w-100" style="max-width:520px;">
        <div class="card-body p-5">
            <h2 class="card-title text-center mb-3">Verify OTP</h2>
            <p class="text-center text-muted mb-4">Enter the 6-digit OTP sent to <span class="masked"><?= htmlspecialchars($destination) ?></span>.</p>

            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($alertType) ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="mb-3 text-center text-warning">
                Expires in <span id="countdown" class="countdown"></span>
            </div>
            <form method="POST" id="verifyForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <div class="mb-4">
                    <label for="otp" class="form-label">OTP Code</label>
                    <input type="text" name="otp" id="otp" class="form-control form-control-lg" maxlength="6" placeholder="Enter 6-digit OTP" required autofocus>
                </div>
                <div class="d-grid gap-2 mb-3">
                    <button type="submit" class="btn btn-primary btn-lg" id="verifyBtn">Verify OTP</button>
                </div>
            </form>
            <form method="POST" class="text-center">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <button type="submit" name="resend" value="1" class="btn btn-outline-light btn-resend" id="resendBtn">Resend OTP</button>
            </form>
            <p class="text-center text-muted mt-4 mb-0">Need to start over? <a href="forgot_password.php" class="text-white text-decoration-underline">Go back</a></p>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const countdownEl = document.getElementById('countdown');
const resendBtn = document.getElementById('resendBtn');
const expiresAt = <?= json_encode($expiresTimestamp, JSON_NUMERIC_CHECK) ?> * 1000;
let resendLock = false;

function updateCountdown() {
    const now = Date.now();
    const diff = Math.max(0, expiresAt - now);
    const minutes = Math.floor(diff / 60000);
    const seconds = Math.floor((diff % 60000) / 1000);
    countdownEl.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    if (diff <= 0) {
        clearInterval(timerId);
        countdownEl.textContent = 'Expired';
    }
}

function startResendTimer() {
    resendLock = true;
    resendBtn.disabled = true;
    let timer = 30;
    resendBtn.textContent = `Resend OTP (${timer})`;
    const interval = setInterval(() => {
        timer -= 1;
        if (timer <= 0) {
            clearInterval(interval);
            resendLock = false;
            resendBtn.disabled = false;
            resendBtn.textContent = 'Resend OTP';
        } else {
            resendBtn.textContent = `Resend OTP (${timer})`;
        }
    }, 1000);
}

const timerId = setInterval(updateCountdown, 500);
updateCountdown();
startResendTimer();

const verifyForm = document.getElementById('verifyForm');
verifyForm.addEventListener('submit', (event) => {
    const otp = document.getElementById('otp').value.trim();
    if (!/^\d{6}$/.test(otp)) {
        event.preventDefault();
        alert('Please enter a valid 6-digit OTP code.');
    }
});
</script>
</body>
</html>
