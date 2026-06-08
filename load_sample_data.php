<?php
// Load sample_data_correct.sql into MySQL (Windows-friendly)
require_once __DIR__ . '/db.php';

$conn = db();
$sql = file_get_contents(__DIR__ . '/sample_data_correct.sql');
$statements = preg_split('/;(?=(?![^(]*\\))/', $sql);
$success = 0;
$errors = [];

foreach ($statements as $stmt) {
    $stmt = trim($stmt);
    if (empty($stmt)) continue;
    if ($conn->query($stmt)) {
        $success++;
    } else {
        $errors[] = $conn->error;
    }
}

echo "Loaded: $success statements. Errors: " . count($errors) . "\n";
if ($errors) {
    echo implode("\n", $errors) . "\n";
}
echo "\nRun: php load_sample_data.php\n";
?>

