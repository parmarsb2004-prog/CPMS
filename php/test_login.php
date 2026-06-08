<?php
require_once 'config.php';
$_POST['identifier'] = 'admin@cpms.edu';
$_POST['password'] = 'Admin@123';
$_POST['csrf_token'] = $_SESSION['csrf_token']; // Mock CSRF

ob_start();
include 'login_process.php';
$output = ob_get_clean();

echo "LOGIN TEST OUTPUT:\n";
var_dump($output);
?>
