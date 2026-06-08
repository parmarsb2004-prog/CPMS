<?php
declare(strict_types=1);

require_once __DIR__ . '/php/config.php';

$conn = get_db_connection();

$requiredTables = [
    'users',
    'students',
    'recruiters',
    'job_drives',
    'applications',
    'rounds',
    'interviews',
    'notifications',
    'announcements',
    'quiz_questions',
    'quiz_scores',
    'offer_letters',
    'eligibility_rules',
    'audit_logs',
    'login_attempts',
];

$rows = $conn->query("SHOW TABLES")->fetch_all(MYSQLI_NUM);
$existingTables = array_map(static fn ($row) => $row[0], $rows);
$missingTables = array_values(array_diff($requiredTables, $existingTables));

$counts = [];
foreach (['users', 'students', 'recruiters', 'job_drives', 'applications', 'notifications'] as $table) {
    if (in_array($table, $existingTables, true)) {
        $counts[$table] = (int) ($conn->query("SELECT COUNT(*) AS c FROM {$table}")->fetch_assoc()['c'] ?? 0);
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CPMS DB Check</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8fafc; color: #0f172a; padding: 32px; }
        .wrap { max-width: 860px; margin: 0 auto; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; margin-bottom: 20px; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.05); }
        .ok { color: #047857; }
        .bad { color: #b91c1c; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 6px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>CPMS Database Health Check</h1>
        <p><strong>Database:</strong> <code><?= htmlspecialchars(DB_NAME) ?></code></p>
        <p class="<?= empty($missingTables) ? 'ok' : 'bad' ?>">
            <?= empty($missingTables) ? 'All required tables are present.' : 'Missing tables detected: ' . htmlspecialchars(implode(', ', $missingTables)) ?>
        </p>
    </div>

    <div class="card">
        <h2>Table Counts</h2>
        <ul>
            <?php foreach ($counts as $table => $count): ?>
                <li><strong><?= htmlspecialchars($table) ?>:</strong> <?= $count ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="card">
        <h2>Detected Tables</h2>
        <p><?= htmlspecialchars(implode(', ', $existingTables)) ?></p>
    </div>
</div>
</body>
</html>
