<?php
require_once 'php/config.php';
$conn = get_db_connection();
$result = $conn->query("SELECT email, role FROM users");
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
echo json_encode($users, JSON_PRETTY_PRINT);
$conn->close();
