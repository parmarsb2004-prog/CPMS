<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');

require_auth('student', true);

$conn = get_db_connection();
$userId = (int) $_SESSION['user_id'];
$action = sanitize_input($_GET['action'] ?? 'get_jobs');
$student = cpms_get_student_by_user_id($conn, $userId);
if ($student) {
    $student['profile_completion'] = cpms_profile_completion_details($student);
}

if (!$student) {
    $conn->close();
    send_json(['status' => 'error', 'message' => 'Student profile not found.'], 404);
}

$student['profile_completion'] = cpms_profile_completion_details($student);
$studentId = (int) $student['id'];
$studentBranch = normalize_branch($student['branch'] ?? '');

function passes_global_eligibility(mysqli $conn, array $student): array
{
    $rule = $conn->query('SELECT * FROM eligibility_rules ORDER BY id DESC LIMIT 1')->fetch_assoc();
    if (!$rule) {
        return [true, ''];
    }

    $cgpa = (float) ($student['cgpa'] ?? 0);
    $backlogs = (int) ($student['backlogs'] ?? 0);
    $studentBranch = normalize_branch($student['branch'] ?? '');
    $eligibleBranches = array_map('normalize_branch', decode_json_field($rule['eligible_branches'] ?? []));

    if ($cgpa < (float) $rule['min_cgpa']) {
        return [false, 'Your CGPA does not meet the admin eligibility rule.'];
    }

    if ((int) $rule['active_backlog_allowed'] !== 1 && $backlogs > (int) $rule['max_backlogs']) {
        return [false, 'Your backlog count does not meet the admin eligibility rule.'];
    }

    if (!empty($eligibleBranches) && !in_array($studentBranch, $eligibleBranches, true)) {
        return [false, 'Your branch is not currently eligible under the admin rule.'];
    }

    return [true, ''];
}

function cpms_drive_eligibility_summary(array $student, array $drive, string $studentBranch): array
{
    $driveBranches = array_map('normalize_branch', decode_json_field($drive['eligibility_branches'] ?? []));
    $branchMatch = empty($driveBranches) || in_array($studentBranch, $driveBranches, true);
    $cgpaMatch = (float) ($student['cgpa'] ?? 0) >= (float) ($drive['eligibility_cgpa'] ?? 0);

    $backlogs = (int) ($student['backlogs'] ?? 0);
    $policy = $drive['backlog_policy'] ?? 'Any';
    $backlogMatch = !(
        ($policy === 'No Backlogs' && $backlogs > 0)
        || ($policy === 'Max 1' && $backlogs > 1)
    );

    return [
        'eligible' => $branchMatch && $cgpaMatch && $backlogMatch,
        'branch_match' => $branchMatch,
        'cgpa_match' => $cgpaMatch,
        'backlog_match' => $backlogMatch,
    ];
}

if ($action === 'profile') {
    $conn->close();
    send_json([
        'status' => 'success',
        'data' => $student,
    ]);
}

if ($action === 'get_jobs') {
    $stmt = $conn->prepare(
        "SELECT j.*,
                CASE WHEN a.id IS NULL THEN 0 ELSE 1 END AS already_applied
         FROM job_drives j
         LEFT JOIN applications a
           ON a.drive_id = j.id AND a.student_id = ?
         WHERE j.status = 'Open'
           AND (j.last_date IS NULL OR j.last_date >= CURDATE())
         ORDER BY j.last_date ASC, j.created_at DESC"
    );
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $jobs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($jobs as &$job) {
        $job['eligibility_branches'] = decode_json_field($job['eligibility_branches'] ?? []);
        $job['required_skills'] = decode_json_field($job['required_skills'] ?? []);
        $eligibility = cpms_drive_eligibility_summary($student, $job, $studentBranch);
        $ats = calculate_ats_score($student, $job);

        $job['eligibility'] = $eligibility;
        $job['eligible_branch_match'] = $eligibility['branch_match'];
        $job['profile_completion'] = $student['profile_completion'];
        $job['ats'] = $ats;
        $job['can_apply'] = $student['profile_completion']['complete']
            && !$job['already_applied']
            && $eligibility['eligible'];
        $job['apply_message'] = $job['can_apply']
            ? 'You are ready to apply.'
            : (!$student['profile_completion']['complete']
                ? 'Complete at least 80% profile to apply'
                : 'Update your profile to meet this drive eligibility.');
    }
    unset($job);

    $conn->close();
    send_json([
        'status' => 'success',
        'data' => $jobs,
        'profile_completion' => $student['profile_completion'],
    ]);
}

if ($action === 'apply') {
    $request = get_request_json();
    $driveId = (int) ($request['drive_id'] ?? $_POST['drive_id'] ?? $_GET['drive_id'] ?? 0);

    if ($driveId <= 0) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Drive ID is required.'], 422);
    }

    if (($student['profile_completion']['score'] ?? 0) < 80) {
        $conn->close();
        send_json([
            'status' => 'locked',
            'message' => 'Your profile must be at least 80% complete to apply to companies.',
            'profile_completion' => $student['profile_completion'],
            'redirect' => 'student-dashboard.php',
        ], 423);
    }

    $duplicateStmt = $conn->prepare('SELECT id FROM applications WHERE student_id = ? AND drive_id = ? LIMIT 1');
    $duplicateStmt->bind_param('ii', $studentId, $driveId);
    $duplicateStmt->execute();
    $duplicate = $duplicateStmt->get_result()->fetch_assoc();
    $duplicateStmt->close();

    if ($duplicate) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'You have already applied to this drive.']);
    }

    $driveStmt = $conn->prepare('SELECT * FROM job_drives WHERE id = ? LIMIT 1');
    $driveStmt->bind_param('i', $driveId);
    $driveStmt->execute();
    $drive = $driveStmt->get_result()->fetch_assoc();
    $driveStmt->close();

    if (!$drive || !in_array($drive['status'], ['Open', 'Upcoming'], true)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'This drive is not accepting applications right now.']);
    }

    if (!empty($drive['last_date']) && strtotime((string) $drive['last_date']) < strtotime(date('Y-m-d'))) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'The application deadline for this drive has passed.']);
    }

    [$passesGlobalRule, $globalRuleMessage] = passes_global_eligibility($conn, $student);
    if (!$passesGlobalRule) {
        $conn->close();
        send_json(['status' => 'error', 'message' => $globalRuleMessage]);
    }

    $eligibility = cpms_drive_eligibility_summary($student, $drive, $studentBranch);
    if (!$eligibility['branch_match']) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Your branch is not eligible for this drive.']);
    }

    if (!$eligibility['cgpa_match']) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Your CGPA is below the drive eligibility criteria.']);
    }

    if (!$eligibility['backlog_match']) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'You do not satisfy the drive backlog policy.']);
    }

    $ats = calculate_ats_score($student, $drive);
    $atsScore = (int) $ats['score'];
    $atsBreakdown = json_encode($ats['breakdown'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $stmt = $conn->prepare(
        "INSERT INTO applications (student_id, drive_id, status, ats_score, ats_breakdown, calculated_at, current_round)
         VALUES (?, ?, 'Applied', ?, ?, NOW(), 'Applied')"
    );
    $stmt->bind_param('iiis', $studentId, $driveId, $atsScore, $atsBreakdown);
    $stmt->execute();
    $applicationId = $conn->insert_id;
    $stmt->close();

    $recruiterUserStmt = $conn->prepare(
        'SELECT u.id FROM recruiters r JOIN users u ON u.id = r.user_id WHERE r.id = ? LIMIT 1'
    );
    $recruiterUserStmt->bind_param('i', $drive['recruiter_id']);
    $recruiterUserStmt->execute();
    $recruiterUser = $recruiterUserStmt->get_result()->fetch_assoc();
    $recruiterUserStmt->close();

    if ($recruiterUser) {
        add_notification(
            (int) $recruiterUser['id'],
            'New application received',
            ($student['full_name'] ?? 'A student') . " applied for {$drive['role_name']}.",
            'Application'
        );
    }

    $conn->close();
    send_json([
        'status' => 'success',
        'message' => "Applied successfully to {$drive['company_name']}.",
        'application_id' => $applicationId,
        'ats_score' => $atsScore,
        'ats' => $ats,
    ]);
}

if ($action === 'get_applications') {
    $stmt = $conn->prepare(
        "SELECT a.id, a.status, a.current_round, a.applied_at, a.ats_score,
                j.company_name, j.role_name, j.ctc_stipend, j.job_type
         FROM applications a
         JOIN job_drives j ON j.id = a.drive_id
         WHERE a.student_id = ?
         ORDER BY a.applied_at DESC"
    );
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $conn->close();
    send_json([
        'status' => 'success',
        'data' => $applications ?: [],
        'message' => count($applications) === 0 ? 'No applications yet.' : null,
    ]);
}

if ($action === 'get_notifications') {
    $limit = max(1, min(50, (int) ($_GET['limit'] ?? 20)));
    $stmt = $conn->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?');
    $stmt->bind_param('ii', $userId, $limit);
    $stmt->execute();
    $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $countStmt = $conn->prepare('SELECT COUNT(*) AS unread_count FROM notifications WHERE user_id = ? AND is_read = 0');
    $countStmt->bind_param('i', $userId);
    $countStmt->execute();
    $unread = (int) ($countStmt->get_result()->fetch_assoc()['unread_count'] ?? 0);
    $countStmt->close();

    $conn->close();
    send_json(['status' => 'success', 'data' => $notifications, 'unread' => $unread]);
}

if ($action === 'mark_notification_read') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        $stmt->bind_param('ii', $id, $userId);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->close();
    }

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Notification state updated.']);
}

if ($action === 'save_quiz') {
    $request = get_request_json();
    $category = sanitize_input($request['category'] ?? $_POST['category'] ?? 'general');
    $score = (int) ($request['score'] ?? $_POST['score'] ?? 0);
    $total = (int) ($request['total'] ?? $_POST['total'] ?? 10);

    $stmt = $conn->prepare('INSERT INTO quiz_scores (student_id, category, score, total) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('isii', $studentId, $category, $score, $total);
    $stmt->execute();
    $stmt->close();

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Quiz score saved.']);
}

if ($action === 'get_quiz_history') {
    $stmt = $conn->prepare(
        'SELECT category, score, total, date FROM quiz_scores WHERE student_id = ? ORDER BY date DESC LIMIT 10'
    );
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $conn->close();
    send_json(['status' => 'success', 'data' => $history]);
}

if ($action === 'build_resume') {
    try {
        $resume = cpms_generate_resume($conn, $student, isset($_GET['force']) && $_GET['force'] === '1');
        $conn->close();
        send_json([
            'status' => 'success',
            'data' => [
                'html' => $resume['html'],
                'cached' => $resume['cached'],
                'generated_at' => $resume['generated_at'],
                'source_hash' => $resume['source_hash'],
                'profile_completion' => $student['profile_completion'],
            ],
        ]);
    } catch (Throwable $throwable) {
        $conn->close();
        send_json(['status' => 'error', 'message' => $throwable->getMessage()], 422);
    }
}

$conn->close();
send_json(['status' => 'error', 'message' => 'Invalid action requested.'], 400);
