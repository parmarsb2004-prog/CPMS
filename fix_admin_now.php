<?php
require_once 'php/config.php';
$conn = get_db_connection();
$email = 'admin@uvpce.ac.in';
$pass = 'Admin@UVPCE2004';
$hash = password_hash($pass, PASSWORD_BCRYPT);

$stmt = $conn->prepare("UPDATE users SET password_hash = ?, role = 'admin', is_approved = 1 WHERE email = ?");
$stmt->bind_param('ss', $hash, $email);
$stmt->execute();

if ($stmt->affected_rows === 0) {
    $stmt->close();
    $stmt = $conn->prepare("INSERT INTO users (email, password_hash, role, is_approved) VALUES (?, ?, 'admin', 1)");
    $stmt->bind_param('ss', $email, $hash);
    $stmt->execute();
    echo "Admin created.\n";
} else {
    echo "Admin updated.\n";
}
$stmt->close();
$conn->close();
