<?php
require_once 'php/config.php';
$conn = get_db_connection();

$stmt = $conn->prepare("SELECT s.id, s.profile_complete, s.profile_completion_score, u.email 
                        FROM students s 
                        JOIN users u ON u.id = s.user_id 
                        WHERE s.full_name LIKE '%PRINCE%'");
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
$stmt->close();
$conn->close();
