<?php
require_once 'php/config.php';
$conn = get_db_connection();
$email = 'pandyaprem123@gmail.com';
$stmt = $conn->prepare("SELECT u.id, s.profile_complete FROM users u LEFT JOIN students s ON u.id = s.user_id WHERE u.email = ?");
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
echo json_encode($res, JSON_PRETTY_PRINT);
$conn->close();
