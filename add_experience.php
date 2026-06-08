<?php
require_once __DIR__ . '/db.php';
$conn = db();
$conn->query('ALTER TABLE students ADD COLUMN experience JSON DEFAULT NULL');
echo 'Experience column added.';
$conn->close();
?>