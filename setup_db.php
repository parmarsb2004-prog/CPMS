<?php
declare(strict_types=1);

require_once __DIR__ . '/php/config.php';

mysqli_report(MYSQLI_REPORT_OFF);

$rootConn = new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
if ($rootConn->connect_error) {
    die(
        "<div style='font-family:sans-serif;max-width:720px;margin:40px auto;padding:20px;border:1px solid #fca5a5;background:#fff1f2;color:#7f1d1d;border-radius:14px;'>
            <h2 style='margin-top:0;'>Database Connection Failed</h2>
            <p>Please start MySQL from XAMPP Control Panel and retry.</p>
            <p><strong>Error:</strong> " . htmlspecialchars($rootConn->connect_error) . "</p>
        </div>"
    );
}

$rootConn->set_charset('utf8mb4');
$rootConn->query('CREATE DATABASE IF NOT EXISTS ' . DB_NAME . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$rootConn->select_db(DB_NAME);

function split_sql_statements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $inSingle = false;
    $inDouble = false;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $char = $sql[$i];
        $prev = $i > 0 ? $sql[$i - 1] : '';

        if ($char === "'" && !$inDouble && $prev !== '\\') {
            $inSingle = !$inSingle;
        } elseif ($char === '"' && !$inSingle && $prev !== '\\') {
            $inDouble = !$inDouble;
        }

        if ($char === ';' && !$inSingle && !$inDouble) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $char;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

function execute_sql_file(mysqli $conn, string $filePath): array
{
    if (!file_exists($filePath)) {
        return [['ok' => false, 'message' => "File not found: {$filePath}"]];
    }

    $sql = file_get_contents($filePath);
    $statements = split_sql_statements((string) $sql);
    $results = [];

    foreach ($statements as $statement) {
        $statementTrimmed = trim($statement);
        if ($statementTrimmed === '' || str_starts_with($statementTrimmed, '--')) {
            continue;
        }

        if (!$conn->query($statementTrimmed)) {
            $errno = $conn->errno;
            $ignorable = in_array($errno, [1060, 1061, 1062, 1091, 1831], true);
            $results[] = [
                'ok' => $ignorable,
                'message' => ($ignorable ? 'Skipped: ' : 'Failed: ') . $conn->error,
                'sql' => $statementTrimmed,
            ];
            continue;
        }

        $results[] = ['ok' => true, 'message' => 'Executed successfully', 'sql' => $statementTrimmed];
    }

    return $results;
}

function seed_demo_data(mysqli $conn): void
{
    $studentPassword = password_hash('Abc@12345', PASSWORD_BCRYPT);
    $recruiterPassword = password_hash('Tcs@12345', PASSWORD_BCRYPT);
    $adminPassword = password_hash('Admin@123', PASSWORD_BCRYPT);

    $conn->query(
        "INSERT INTO users (email, phone, roll_number, password_hash, role, is_approved)
         VALUES ('abc@gmail.com', '9988776655', 'CS2021001', '{$studentPassword}', 'student', 1)
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), is_approved = 1"
    );
    $studentUserId = (int) ($conn->query("SELECT id FROM users WHERE email = 'abc@gmail.com'")->fetch_assoc()['id'] ?? 0);
    if ($studentUserId > 0) {
        $conn->query(
            "INSERT INTO students (user_id, full_name, college, branch, year, semester, date_of_birth, gender, city, state, pincode, cgpa, tenth_percent, twelfth_percent, backlogs, linkedin_url, github_url, skills, projects, achievements, certifications, profile_summary, profile_complete, profile_completion_score)
             VALUES (
                {$studentUserId},
                'Alice Smith',
                'UVPCE',
                'Computer Science',
                4,
                6,
                '2004-05-12',
                'Female',
                'Vadodara',
                'Gujarat',
                '390019',
                8.50,
                90.50,
                88.00,
                0,
                'https://www.linkedin.com/in/alice-smith',
                'https://github.com/alicesmith',
                JSON_ARRAY('Java', 'PHP', 'MySQL'),
                JSON_ARRAY(JSON_OBJECT('title', 'Campus Placement Portal', 'description', 'Placement portal built in PHP', 'techStack', 'PHP, MySQL, JavaScript', 'link', 'https://github.com/alicesmith/cpms')),
                JSON_ARRAY('Top 5 in coding club hackathon'),
                JSON_ARRAY('NPTEL Database Management Systems'),
                'Final year computer science student focused on backend development and ATS-friendly campus resumes.',
                1,
                89
             )
             ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), branch = VALUES(branch), semester = VALUES(semester), cgpa = VALUES(cgpa), city = VALUES(city), state = VALUES(state), profile_completion_score = VALUES(profile_completion_score)"
        );
    }

    $conn->query(
        "INSERT INTO users (email, phone, password_hash, role, is_approved)
         VALUES ('hr@tcs.com', '9876543210', '{$recruiterPassword}', 'recruiter', 1)
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), is_approved = 1"
    );
    $recruiterUserId = (int) ($conn->query("SELECT id FROM users WHERE email = 'hr@tcs.com'")->fetch_assoc()['id'] ?? 0);
    if ($recruiterUserId > 0) {
        $conn->query(
            "INSERT INTO recruiters (user_id, company_name, hr_name, hr_designation, industry_type, website, about_company, status)
             VALUES (
                {$recruiterUserId},
                'TCS',
                'Anita Verma',
                'HR Manager',
                'Information Technology',
                'https://www.tcs.com',
                'Leading IT services and consulting company.',
                'Approved'
             )
             ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), hr_name = VALUES(hr_name), status = 'Approved'"
        );
    }

    $conn->query(
        "INSERT INTO users (email, phone, password_hash, role, is_approved)
         VALUES ('admin@cpms.edu', '1122334455', '{$adminPassword}', 'admin', 1)
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), is_approved = 1"
    );

    $recruiterId = (int) ($conn->query("SELECT id FROM recruiters WHERE company_name = 'TCS' LIMIT 1")->fetch_assoc()['id'] ?? 0);
    if ($recruiterId > 0) {
        $conn->query(
            "INSERT INTO job_drives (recruiter_id, company_name, role_name, job_type, ctc_stipend, job_description, eligibility_cgpa, eligibility_branches, required_skills, backlog_policy, last_date, status)
             VALUES (
                {$recruiterId},
                'TCS',
                'Software Engineer',
                'Job',
                '6.5 LPA',
                'Campus hiring for software engineer role.',
                7.00,
                JSON_ARRAY('Computer Science', 'Information Technology', 'Electronics Engineering'),
                JSON_ARRAY('Java', 'MySQL', 'Problem Solving'),
                'No Backlogs',
                DATE_ADD(CURDATE(), INTERVAL 30 DAY),
                'Open'
             )
             ON DUPLICATE KEY UPDATE role_name = VALUES(role_name), ctc_stipend = VALUES(ctc_stipend), required_skills = VALUES(required_skills), status = VALUES(status)"
        );
    }
}

$messages = [];
foreach ([__DIR__ . '/db_schema.sql', __DIR__ . '/db_extensions.sql'] as $file) {
    $results = execute_sql_file($rootConn, $file);
    $ok = array_reduce($results, fn ($carry, $item) => $carry && $item['ok'], true);
    $messages[] = [
        'file' => basename($file),
        'ok' => $ok,
        'details' => $results,
    ];
}

seed_demo_data($rootConn);
$rootConn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CPMS Setup</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 32px; }
        .wrap { max-width: 900px; margin: 0 auto; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; margin-bottom: 20px; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.05); }
        .ok { color: #047857; }
        .warn { color: #b45309; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 6px; }
        a.btn { display: inline-block; padding: 12px 18px; background: #ec4899; color: #fff; text-decoration: none; border-radius: 10px; font-weight: bold; }
        ul { line-height: 1.7; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>CPMS Database Setup</h1>
        <p>Schema, extensions, and demo credentials have been prepared for localhost.</p>
    </div>

    <?php foreach ($messages as $message): ?>
        <div class="card">
            <h2 class="<?= $message['ok'] ? 'ok' : 'warn' ?>"><?= htmlspecialchars($message['file']) ?></h2>
            <ul>
                <?php foreach ($message['details'] as $detail): ?>
                    <li class="<?= $detail['ok'] ? 'ok' : 'warn' ?>"><?= htmlspecialchars($detail['message']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>

    <div class="card">
        <h2>Working Demo Credentials</h2>
        <ul>
            <li><strong>Admin:</strong> <code>admin@cpms.edu</code> / <code>Admin@123</code></li>
            <li><strong>Student:</strong> <code>abc@gmail.com</code> / <code>Abc@12345</code></li>
            <li><strong>Recruiter:</strong> <code>hr@tcs.com</code> / <code>Tcs@12345</code></li>
        </ul>
        <a class="btn" href="login.php">Open Login</a>
    </div>
</div>
</body>
</html>
