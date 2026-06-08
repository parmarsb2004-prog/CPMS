<?php
declare(strict_types=1);

require_once __DIR__ . '/php/config.php';

$adminEmail = defined('CPMS_PRIMARY_ADMIN_EMAIL') ? CPMS_PRIMARY_ADMIN_EMAIL : 'admin@uvpce.ac.in';
$adminPassword = 'Admin@UVPCE2004';
$passwordHash = password_hash($adminPassword, PASSWORD_BCRYPT);

$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocal = in_array($clientIp, ['127.0.0.1', '::1'], true);
$isPrimarySession = !empty($_SESSION['role'])
    && $_SESSION['role'] === 'admin'
    && (($_SESSION['email'] ?? '') === $adminEmail);

if (!$isLocal && !$isPrimarySession) {
    http_response_code(403);
    echo '<h2 style="font-family:sans-serif;color:#b91c1c;">Access denied.</h2>';
    exit;
}

$conn = get_db_connection();
$statusMessage = '';

// First try to update any existing account with this email (any role)
$updateStmt = $conn->prepare(
    "UPDATE users SET password_hash = ?, role = 'admin', is_approved = 1 WHERE email = ?"
);
$updateStmt->bind_param('ss', $passwordHash, $adminEmail);
$updateStmt->execute();
$updatedRows = $updateStmt->affected_rows;
$updateStmt->close();

if ($updatedRows > 0) {
    $ok = true;
    $statusMessage = 'Existing account updated to admin.';
} else {
    // Insert a fresh admin account
    $insertStmt = $conn->prepare(
        "INSERT INTO users (email, password_hash, role, is_approved)
         VALUES (?, ?, 'admin', 1)"
    );
    $insertStmt->bind_param('ss', $adminEmail, $passwordHash);
    $ok = $insertStmt->execute();
    $insertStmt->close();
    $statusMessage = $ok ? 'New admin account created.' : 'Admin reset failed.';
}

// Disable any other admin accounts by default (only primary stays active)
$disableStmt = $conn->prepare("UPDATE users SET is_approved = 0 WHERE role = 'admin' AND email <> ?");
$disableStmt->bind_param('s', $adminEmail);
$disableStmt->execute();
$disableStmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0f172a; color: #fff; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        .card { width: min(560px, 92vw); background: #111827; border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 28px; text-align: center; }
        .ok { color: #86efac; }
        code { background: rgba(255,255,255,0.08); padding: 4px 8px; border-radius: 8px; }
        a { display: inline-block; margin-top: 18px; padding: 12px 18px; border-radius: 10px; background: linear-gradient(135deg, #ec4899, #fb923c); color: #fff; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>
<div class="card">
    <h1 class="<?= $ok ? 'ok' : '' ?>"><?= $ok ? 'Admin credentials reset successfully.' : 'Admin reset failed.' ?></h1>
    <p><?= htmlspecialchars($statusMessage) ?></p>
    <p><strong>Email:</strong> <code><?= htmlspecialchars($adminEmail) ?></code></p>
    <p><strong>Password:</strong> <code><?= htmlspecialchars($adminPassword) ?></code></p>
    <p>Delete or restrict this file after the presentation.</p>
    <a href="login.php">Open Login</a>
</div>
</body>
</html>
