<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$conn = get_db_connection();
$email = 'admin@cpms.edu';
$password = 'Admin@123';
$hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $conn->prepare(
    "INSERT INTO users (email, password_hash, role, is_approved)
     VALUES (?, ?, 'admin', 1)
     ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), is_approved = 1"
);
$stmt->bind_param('ss', $email, $hash);
$stmt->execute();
$stmt->close();
$conn->close();

header('Content-Type: text/plain; charset=utf-8');
echo "Admin account is ready.\n";
echo "Email: {$email}\n";
echo "Password: {$password}\n";
