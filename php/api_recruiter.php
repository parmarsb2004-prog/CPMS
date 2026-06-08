<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');

require_auth('recruiter', true);

$conn = get_db_connection();
$userId = (int) $_SESSION['user_id'];
$action = sanitize_input($_GET['action'] ?? 'get_profile');

$recruiterStmt = $conn->prepare(
    "SELECT r.*, u.email, u.phone, u.is_approved
     FROM recruiters r
     JOIN users u ON u.id = r.user_id
     WHERE r.user_id = ?
     LIMIT 1"
);
$recruiterStmt->bind_param('i', $userId);
$recruiterStmt->execute();
$recruiter = $recruiterStmt->get_result()->fetch_assoc();
$recruiterStmt->close();

if (!$recruiter) {
    $conn->close();
    send_json(['status' => 'error', 'message' => 'Recruiter profile not found.'], 404);
}

$recruiterId = (int) $recruiter['id'];

function recruiter_owns_application(mysqli $conn, int $recruiterId, int $applicationId): bool
{
    $stmt = $conn->prepare(
        "SELECT a.id
         FROM applications a
         JOIN job_drives j ON j.id = a.drive_id
         WHERE a.id = ? AND j.recruiter_id = ?
         LIMIT 1"
    );
    $stmt->bind_param('ii', $applicationId, $recruiterId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (bool) $result;
}

if ($action === 'get_profile') {
    $conn->close();
    send_json(['status' => 'success', 'data' => $recruiter]);
}

if ($action === 'post_job') {
    $request = get_request_json();

    $roleName = sanitize_input($request['role_name'] ?? '');
    $jobType = sanitize_input($request['job_type'] ?? 'Job');
    $ctc = sanitize_input($request['ctc_stipend'] ?? '');
    $lastDate = sanitize_input($request['last_date'] ?? '');
    $cgpa = (float) ($request['eligibility_cgpa'] ?? 0);
    $backlogPolicy = sanitize_input($request['backlog_policy'] ?? 'Any');
    $description = sanitize_input($request['job_description'] ?? '');
    $branches = array_map('normalize_branch', decode_json_field($request['branches'] ?? $request['eligibility_branches'] ?? []));
    $branches = array_values(array_filter($branches));
    $requiredSkills = json_encode(
        array_values(array_filter(cpms_parse_list_input($request['required_skills'] ?? []))),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($roleName === '' || $description === '' || empty($branches)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Role, description, and at least one branch are required.'], 422);
    }

    $branchesJson = json_encode($branches, JSON_UNESCAPED_UNICODE);
    $stmt = $conn->prepare(
        "INSERT INTO job_drives (
            recruiter_id, company_name, role_name, job_type, ctc_stipend, job_description,
            eligibility_cgpa, eligibility_branches, required_skills, backlog_policy, last_date, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Open')"
    );
    $stmt->bind_param(
        'isssssdssss',
        $recruiterId,
        $recruiter['company_name'],
        $roleName,
        $jobType,
        $ctc,
        $description,
        $cgpa,
        $branchesJson,
        $requiredSkills,
        $backlogPolicy,
        $lastDate
    );

    $stmt->execute();
    $driveId = $conn->insert_id;
    $stmt->close();

    $studentUsers = $conn->query("SELECT id FROM users WHERE role = 'student' AND is_approved = 1");
    while ($row = $studentUsers->fetch_assoc()) {
        add_notification(
            (int) $row['id'],
            "New drive from {$recruiter['company_name']}",
            "{$roleName} opening is now live. Check eligibility and apply.",
            'Job'
        );
    }

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Job drive posted successfully.', 'drive_id' => $driveId]);
}

if ($action === 'get_my_drives') {
    $stmt = $conn->prepare(
        'SELECT * FROM job_drives WHERE recruiter_id = ? ORDER BY created_at DESC'
    );
    $stmt->bind_param('i', $recruiterId);
    $stmt->execute();
    $drives = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($drives as &$drive) {
        $drive['eligibility_branches'] = decode_json_field($drive['eligibility_branches']);
        $drive['required_skills'] = decode_json_field($drive['required_skills'] ?? []);
    }
    unset($drive);

    $conn->close();
    send_json(['status' => 'success', 'data' => $drives]);
}

if ($action === 'filter_students') {
    $cgpaMin = (float) ($_GET['cgpa_min'] ?? 0);
    $branchesInput = sanitize_input($_GET['branches'] ?? '');
    $backlogs = sanitize_input($_GET['backlogs'] ?? 'any');
    $skillsInput = sanitize_input($_GET['skills'] ?? '');
    $driveId = (int) ($_GET['drive_id'] ?? 0);

    $where = ['1=1', 's.placement_status <> "Placed"', 'COALESCE(s.cgpa, 0) >= ?'];
    $params = [$cgpaMin];
    $types = 'd';

    if ($branchesInput !== '') {
        $requestedBranches = array_filter(array_map('trim', explode(',', $branchesInput)));
        $expandedBranches = [];
        foreach ($requestedBranches as $branch) {
            $expandedBranches = array_merge($expandedBranches, branch_variants($branch));
        }
        $expandedBranches = array_values(array_unique(array_map('normalize_branch', $expandedBranches)));
        if (!empty($expandedBranches)) {
            $placeholders = implode(',', array_fill(0, count($expandedBranches), '?'));
            $where[] = "s.branch IN ({$placeholders})";
            foreach ($expandedBranches as $branch) {
                $params[] = $branch;
                $types .= 's';
            }
        }
    }

    if ($backlogs === '0') {
        $where[] = 'COALESCE(s.backlogs, 0) = 0';
    } elseif ($backlogs === '1') {
        $where[] = 'COALESCE(s.backlogs, 0) <= 1';
    }

    $sql = "SELECT s.id, s.user_id, s.full_name, s.branch, s.cgpa, s.backlogs, s.skills, s.placement_status,
                   s.profile_completion_score, s.profile_photo, u.email, u.roll_number, u.phone
            FROM students s
            JOIN users u ON u.id = s.user_id
            WHERE " . implode(' AND ', $where) . "
            LIMIT 100";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $requestedSkills = array_values(array_filter(array_map('cpms_normalize_skill', array_map('trim', explode(',', $skillsInput)))));
    $jobContext = [
        'eligibility_cgpa' => $cgpaMin,
        'eligibility_branches' => $branchesInput !== '' ? explode(',', $branchesInput) : [],
        'backlog_policy' => $backlogs === '0' ? 'No Backlogs' : ($backlogs === '1' ? 'Max 1' : 'Any'),
        'required_skills' => $requestedSkills,
    ];

    if ($driveId > 0) {
        $driveStmt = $conn->prepare('SELECT * FROM job_drives WHERE id = ? AND recruiter_id = ? LIMIT 1');
        $driveStmt->bind_param('ii', $driveId, $recruiterId);
        $driveStmt->execute();
        $drive = $driveStmt->get_result()->fetch_assoc();
        $driveStmt->close();
        if ($drive) {
            $jobContext = $drive;
        }
    }

    foreach ($students as &$studentRow) {
        $studentRow['skills'] = cpms_decode_list($studentRow['skills'] ?? []);
        $studentRow['branch_short'] = short_branch($studentRow['branch'] ?? '');
        $studentRow['profile_completion'] = cpms_profile_completion_details($studentRow);
        $ats = calculate_ats_score($studentRow, $jobContext);
        $studentRow['ats_score'] = $ats['score'];
        $studentRow['ats_breakdown'] = $ats['breakdown'];
        $studentRow['matched_skills'] = $ats['matchedSkills'];
        $studentRow['missing_skills'] = $ats['missingSkills'];
    }
    unset($studentRow);

    if (!empty($requestedSkills)) {
        $students = array_values(array_filter($students, static function (array $studentRow) use ($requestedSkills): bool {
            $skills = array_map('cpms_normalize_skill', $studentRow['skills'] ?? []);
            foreach ($requestedSkills as $skill) {
                if (in_array($skill, $skills, true)) {
                    return true;
                }
            }
            return false;
        }));
    }

    usort($students, static function (array $left, array $right): int {
        $scoreCompare = (int) ($right['ats_score'] ?? 0) <=> (int) ($left['ats_score'] ?? 0);
        if ($scoreCompare !== 0) {
            return $scoreCompare;
        }

        return strcmp((string) ($left['full_name'] ?? ''), (string) ($right['full_name'] ?? ''));
    });

    $conn->close();
    send_json([
        'status' => 'success',
        'data' => $students,
        'count' => count($students),
    ]);
}

if ($action === 'get_applicants') {
    $driveIdFilter = (int) ($_GET['drive_id'] ?? 0);
    $statusFilter = sanitize_input($_GET['status'] ?? '');
    $minAts = (int) ($_GET['min_ats'] ?? 0);
    $sort = sanitize_input($_GET['sort'] ?? 'ats_desc');

    $sql = "SELECT a.id AS app_id, a.drive_id, a.student_id, a.status, a.current_round, a.ats_score, a.ats_breakdown, a.calculated_at, a.applied_at,
                   s.full_name, s.branch, s.cgpa, s.backlogs, s.skills, s.profile_completion_score, s.profile_photo,
                   u.roll_number, u.email,
                   j.role_name, j.company_name, j.required_skills
            FROM applications a
            JOIN students s ON s.id = a.student_id
            JOIN users u ON u.id = s.user_id
            JOIN job_drives j ON j.id = a.drive_id
            WHERE j.recruiter_id = ?";
    $params = [$recruiterId];
    $types = 'i';

    if ($driveIdFilter > 0) {
        $sql .= ' AND a.drive_id = ?';
        $params[] = $driveIdFilter;
        $types .= 'i';
    }

    if ($statusFilter !== '') {
        $sql .= ' AND a.status = ?';
        $params[] = $statusFilter;
        $types .= 's';
    }

    if ($minAts > 0) {
        $sql .= ' AND a.ats_score >= ?';
        $params[] = $minAts;
        $types .= 'i';
    }

    $sql .= $sort === 'applied_desc'
        ? ' ORDER BY a.applied_at DESC'
        : ' ORDER BY a.ats_score DESC, a.applied_at DESC';

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $applicants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($applicants as &$applicant) {
        $applicant['branch_short'] = short_branch($applicant['branch'] ?? '');
        $applicant['skills'] = cpms_decode_list($applicant['skills'] ?? []);
        $applicant['required_skills'] = cpms_decode_list($applicant['required_skills'] ?? []);
        $applicant['ats_breakdown'] = decode_json_field($applicant['ats_breakdown'] ?? []);
    }
    unset($applicant);

    $conn->close();
    send_json(['status' => 'success', 'data' => $applicants]);
}

if ($action === 'shortlist_student') {
    $request = get_request_json();
    $applicationId = (int) ($request['application_id'] ?? 0);
    $newStatus = sanitize_input($request['status'] ?? 'Shortlisted');

    if (!in_array($newStatus, ['Applied', 'Shortlisted', 'Rejected', 'Selected'], true)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Invalid application status.'], 422);
    }

    if (!recruiter_owns_application($conn, $recruiterId, $applicationId)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'You do not have access to this application.'], 403);
    }

    $currentRound = $newStatus === 'Applied' ? 'Applied' : $newStatus;
    $stmt = $conn->prepare('UPDATE applications SET status = ?, current_round = ? WHERE id = ?');
    $stmt->bind_param('ssi', $newStatus, $currentRound, $applicationId);
    $stmt->execute();
    $stmt->close();

    $userStmt = $conn->prepare(
        "SELECT u.id
         FROM applications a
         JOIN students s ON s.id = a.student_id
         JOIN users u ON u.id = s.user_id
         WHERE a.id = ?
         LIMIT 1"
    );
    $userStmt->bind_param('i', $applicationId);
    $userStmt->execute();
    $studentUser = $userStmt->get_result()->fetch_assoc();
    $userStmt->close();

    if ($studentUser) {
        $message = match ($newStatus) {
            'Selected' => "Congratulations! {$recruiter['company_name']} has selected you.",
            'Rejected' => "Your application at {$recruiter['company_name']} was not selected this time.",
            default => "You have been shortlisted by {$recruiter['company_name']}.",
        };
        add_notification((int) $studentUser['id'], "{$recruiter['company_name']} updated your status", $message, 'Application');
    }

    $conn->close();
    send_json(['status' => 'success', 'message' => "Application marked as {$newStatus}."]);
}

if ($action === 'schedule_interview') {
    $request = get_request_json();
    $applicationId = (int) ($request['application_id'] ?? 0);
    $date = sanitize_input($request['date'] ?? '');
    $time = sanitize_input($request['time'] ?? '');
    $mode = sanitize_input($request['mode'] ?? 'Online');
    $link = sanitize_input($request['link'] ?? $request['venue'] ?? '');
    $notes = sanitize_input($request['notes'] ?? '');
    $roundName = sanitize_input($request['round'] ?? 'Interview');

    if ($applicationId <= 0 || $date === '' || $time === '') {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Application, date, and time are required.'], 422);
    }

    if (!recruiter_owns_application($conn, $recruiterId, $applicationId)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'You do not have access to this application.'], 403);
    }

    $driveIdStmt = $conn->prepare(
        'SELECT drive_id FROM applications WHERE id = ? LIMIT 1'
    );
    $driveIdStmt->bind_param('i', $applicationId);
    $driveIdStmt->execute();
    $driveId = (int) ($driveIdStmt->get_result()->fetch_assoc()['drive_id'] ?? 0);
    $driveIdStmt->close();

    $scheduledAt = date('Y-m-d H:i:s', strtotime($date . ' ' . $time));

    $roundStmt = $conn->prepare(
        'INSERT INTO rounds (drive_id, application_id, round_name, round_type, scheduled_at, result) VALUES (?, ?, ?, ?, ?, "Pending")'
    );
    $roundStmt->bind_param('iisss', $driveId, $applicationId, $roundName, $roundName, $scheduledAt);
    $roundStmt->execute();
    $roundId = $conn->insert_id;
    $roundStmt->close();

    $interviewStmt = $conn->prepare(
        'INSERT INTO interviews (application_id, round_id, interview_date, mode, location_link, instructions) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $interviewStmt->bind_param('iissss', $applicationId, $roundId, $scheduledAt, $mode, $link, $notes);
    $interviewStmt->execute();
    $interviewStmt->close();

    $statusStmt = $conn->prepare('UPDATE applications SET status = "Shortlisted", current_round = ? WHERE id = ?');
    $statusStmt->bind_param('si', $roundName, $applicationId);
    $statusStmt->execute();
    $statusStmt->close();

    $studentUserStmt = $conn->prepare(
        "SELECT u.id
         FROM applications a
         JOIN students s ON s.id = a.student_id
         JOIN users u ON u.id = s.user_id
         WHERE a.id = ?
         LIMIT 1"
    );
    $studentUserStmt->bind_param('i', $applicationId);
    $studentUserStmt->execute();
    $studentUser = $studentUserStmt->get_result()->fetch_assoc();
    $studentUserStmt->close();

    if ($studentUser) {
        add_notification(
            (int) $studentUser['id'],
            "Interview scheduled by {$recruiter['company_name']}",
            "{$roundName} round on {$date} at {$time} ({$mode}).",
            'Interview',
            $link !== '' ? $link : '#'
        );
    }

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Interview scheduled successfully.']);
}

if ($action === 'generate_offer') {
    $applicationId = (int) ($_GET['app_id'] ?? 0);

    if (!recruiter_owns_application($conn, $recruiterId, $applicationId)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'You do not have access to this application.'], 403);
    }

    $stmt = $conn->prepare(
        "SELECT a.id AS app_id, s.full_name, s.branch, u.email,
                j.company_name, j.role_name, j.ctc_stipend
         FROM applications a
         JOIN students s ON s.id = a.student_id
         JOIN users u ON u.id = s.user_id
         JOIN job_drives j ON j.id = a.drive_id
         WHERE a.id = ? AND j.recruiter_id = ?
         LIMIT 1"
    );
    $stmt->bind_param('ii', $applicationId, $recruiterId);
    $stmt->execute();
    $offerData = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$offerData) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Application not found.'], 404);
    }

    $joiningDate = date('Y-m-d', strtotime('+30 days'));
    $offerDir = app_storage_path('offers');
    $fileName = 'offer_' . $applicationId . '.html';
    $filePath = $offerDir . DIRECTORY_SEPARATOR . $fileName;

    $html = "<html><body style='font-family:Arial,sans-serif;padding:40px;'>
        <h1>Offer Letter</h1>
        <p>Dear {$offerData['full_name']},</p>
        <p>We are pleased to offer you the role of <strong>{$offerData['role_name']}</strong> at <strong>{$offerData['company_name']}</strong>.</p>
        <p>CTC/Stipend: {$offerData['ctc_stipend']}</p>
        <p>Joining Date: {$joiningDate}</p>
        <p>Sincerely,<br>{$recruiter['hr_name']}<br>{$recruiter['company_name']}</p>
    </body></html>";
    file_put_contents($filePath, $html);

    $offerPathForDb = 'storage/offers/' . $fileName;
    $offerStmt = $conn->prepare(
        'INSERT INTO offer_letters (application_id, joining_date, pdf_path) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE joining_date = VALUES(joining_date), pdf_path = VALUES(pdf_path)'
    );
    $offerStmt->bind_param('iss', $applicationId, $joiningDate, $offerPathForDb);
    $offerStmt->execute();
    $offerStmt->close();

    $updateStmt = $conn->prepare('UPDATE applications SET status = "Selected", current_round = "Offer" WHERE id = ?');
    $updateStmt->bind_param('i', $applicationId);
    $updateStmt->execute();
    $updateStmt->close();

    $studentUserStmt = $conn->prepare(
        "SELECT u.id
         FROM applications a
         JOIN students s ON s.id = a.student_id
         JOIN users u ON u.id = s.user_id
         WHERE a.id = ?
         LIMIT 1"
    );
    $studentUserStmt->bind_param('i', $applicationId);
    $studentUserStmt->execute();
    $studentUser = $studentUserStmt->get_result()->fetch_assoc();
    $studentUserStmt->close();

    if ($studentUser) {
        add_notification(
            (int) $studentUser['id'],
            "Offer letter from {$offerData['company_name']}",
            "Congratulations! Your offer letter for {$offerData['role_name']} is ready.",
            'Offer',
            $offerPathForDb
        );
    }

    $conn->close();
    send_json([
        'status' => 'success',
        'data' => array_merge($offerData, [
            'hr_name' => $recruiter['hr_name'],
            'hr_designation' => $recruiter['hr_designation'] ?: 'HR',
            'joining_date' => $joiningDate,
            'offer_path' => $offerPathForDb,
        ]),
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

$conn->close();
send_json(['status' => 'error', 'message' => 'Invalid recruiter action.'], 400);
