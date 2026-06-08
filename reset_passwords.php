<?php
require_once 'php/config.php';
$conn = get_db_connection();
$hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'; // 'password'
$emails = ['hr@tcs.com', 'pandyaprem123@gmail.com'];

foreach ($emails as $email) {
    $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
    $stmt->bind_param('ss', $hash, $email);
    $stmt->execute();
    echo "Updated $email\n";
}
$conn->close();
