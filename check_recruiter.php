<?php
require_once 'php/config.php';
$conn = get_db_connection();
$email = 'hr@tcs.com';
$stmt = $conn->prepare("SELECT u.id, r.status FROM users u LEFT JOIN recruiters r ON u.id = r.user_id WHERE u.email = ?");
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
echo json_encode($res, JSON_PRETTY_PRINT);
$conn->close();
