<?php
require_once 'config.php';
$_POST = [
    'csrf_token' => $_SESSION['csrf_token'],
    'full_name' => 'Test Student',
    'roll_number' => 'CS2022002',
    'email' => 'test2@example.com',
    'phone' => '1234567891',
    'department' => 'CS',
    'semester' => '5',
    'password' => 'Pass@1234',
    'confirm_password' => 'Pass@1234'
];

ob_start();
include 'register_process.php';
$output = ob_get_clean();

echo "REG TEST OUTPUT:\n";
var_dump($output);
?>
