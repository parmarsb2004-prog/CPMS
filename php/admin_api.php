<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_migration.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');

require_auth('admin', true);

$conn = get_db_connection();
$action = sanitize_input($_GET['action'] ?? 'overview_stats');
$adminUserId = (int) $_SESSION['user_id'];
$primaryAdminEmail = defined('CPMS_PRIMARY_ADMIN_EMAIL') ? CPMS_PRIMARY_ADMIN_EMAIL : 'admin@uvpce.ac.in';
$isPrimaryAdmin = (($_SESSION['email'] ?? '') === $primaryAdminEmail);

if ($action === 'overview_stats') {
    $students = (int) ($conn->query('SELECT COUNT(*) AS c FROM students')->fetch_assoc()['c'] ?? 0);
    $recruiters = (int) ($conn->query('SELECT COUNT(*) AS c FROM recruiters')->fetch_assoc()['c'] ?? 0);
    $drives = (int) ($conn->query('SELECT COUNT(*) AS c FROM job_drives')->fetch_assoc()['c'] ?? 0);
    $placed = (int) ($conn->query("SELECT COUNT(DISTINCT student_id) AS c FROM applications WHERE status = 'Selected'")->fetch_assoc()['c'] ?? 0);

    $branchRows = $conn->query(
        "SELECT s.branch, COUNT(*) AS cnt
         FROM applications a
         JOIN students s ON s.id = a.student_id
         WHERE a.status = 'Selected'
         GROUP BY s.branch
         ORDER BY cnt DESC"
    )->fetch_all(MYSQLI_ASSOC);

    $monthlyRows = $conn->query(
        "SELECT DATE_FORMAT(applied_at, '%b') AS mon, COUNT(*) AS cnt
         FROM applications
         WHERE applied_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
         GROUP BY YEAR(applied_at), MONTH(applied_at), DATE_FORMAT(applied_at, '%b')
         ORDER BY MIN(applied_at)"
    )->fetch_all(MYSQLI_ASSOC);

    $packageBuckets = [0, 0, 0, 0];
    $packageRows = $conn->query("SELECT ctc_stipend FROM job_drives WHERE ctc_stipend IS NOT NULL AND ctc_stipend <> ''")->fetch_all(MYSQLI_ASSOC);
    foreach ($packageRows as $row) {
        preg_match('/(\d+(\.\d+)?)/', (string) $row['ctc_stipend'], $match);
        $value = isset($match[1]) ? (float) $match[1] : 0;
        if ($value < 3) {
            $packageBuckets[0]++;
        } elseif ($value < 6) {
            $packageBuckets[1]++;
        } elseif ($value < 10) {
            $packageBuckets[2]++;
        } else {
            $packageBuckets[3]++;
        }
    }

    $conn->close();
    send_json([
        'status' => 'success',
        'students' => $students,
        'recruiters' => $recruiters,
        'drives' => $drives,
        'placed' => $placed,
        'placement_pct' => $students > 0 ? round(($placed / $students) * 100, 1) : 0,
        'branch_data' => $branchRows,
        'monthly_data' => $monthlyRows,
        'package_data' => $packageBuckets,
    ]);
}

if ($action === 'admin_accounts') {
    if (!$isPrimaryAdmin) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Only the primary admin can manage admin access.'], 403);
    }

    $rows = $conn->query(
        "SELECT id, email, is_approved, created_at
         FROM users
         WHERE role = 'admin'
         ORDER BY created_at DESC"
    )->fetch_all(MYSQLI_ASSOC);

    foreach ($rows as &$row) {
        $row['is_primary'] = ($row['email'] ?? '') === $primaryAdminEmail;
    }
    unset($row);

    $conn->close();
    send_json(['status' => 'success', 'admins' => $rows]);
}

if ($action === 'create_admin') {
    if (!$isPrimaryAdmin) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Only the primary admin can create new admins.'], 403);
    }

    $request = get_request_json();
    $email = sanitize_input($request['email'] ?? '');
    $password = (string) ($request['password'] ?? '');

    if ($email === '' || $password === '') {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Email and password are required.'], 422);
    }

    if (!validate_email($email)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Please enter a valid email address.'], 422);
    }

    if (!validate_password($password)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Password must start with an uppercase letter, contain one special character, and be at least 8 characters long.'], 422);
    }

    $checkStmt = $conn->prepare('SELECT id, role FROM users WHERE email = ? LIMIT 1');
    $checkStmt->bind_param('s', $email);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($existing) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'This email is already registered. Use a different email.'], 409);
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare('INSERT INTO users (email, password_hash, role, is_approved) VALUES (?, ?, "admin", 0)');
    $stmt->bind_param('ss', $email, $passwordHash);
    $stmt->execute();
    $stmt->close();

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Admin created in pending state. Approve to activate.']);
}

if ($action === 'approve_admin') {
    if (!$isPrimaryAdmin) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Only the primary admin can approve admins.'], 403);
    }

    $request = get_request_json();
    $targetId = (int) ($request['id'] ?? 0);
    $approved = (int) ($request['approved'] ?? 1) === 1 ? 1 : 0;

    if ($targetId <= 0) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Invalid admin id.'], 422);
    }

    $stmt = $conn->prepare("UPDATE users SET is_approved = ? WHERE id = ? AND role = 'admin' AND email <> ?");
    $stmt->bind_param('iis', $approved, $targetId, $primaryAdminEmail);
    $stmt->execute();
    $stmt->close();

    $conn->close();
    send_json(['status' => 'success', 'message' => $approved ? 'Admin approved.' : 'Admin access revoked.']);
}

if ($action === 'delete_admin') {
    if (!$isPrimaryAdmin) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Only the primary admin can delete admins.'], 403);
    }

    $request = get_request_json();
    $targetId = (int) ($request['id'] ?? 0);
    if ($targetId <= 0) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Invalid admin id.'], 422);
    }

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'admin' AND email <> ?");
    $stmt->bind_param('is', $targetId, $primaryAdminEmail);
    $stmt->execute();
    $stmt->close();

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Admin deleted.']);
}

if ($action === 'list') {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = 10;
    $offset = ($page - 1) * $limit;
    $search = trim((string) ($_GET['search'] ?? ''));
    $branchFilter = trim((string) ($_GET['branch'] ?? ''));
    $statusFilter = trim((string) ($_GET['status'] ?? ''));

    $where = ['1=1'];
    $params = [];
    $types = '';

    if ($search !== '') {
        $where[] = '(s.full_name LIKE ? OR u.roll_number LIKE ? OR u.email LIKE ?)';
        $searchLike = '%' . $search . '%';
        $params[] = $searchLike;
        $params[] = $searchLike;
        $params[] = $searchLike;
        $types .= 'sss';
    }

    if ($branchFilter !== '') {
        $variants = array_values(array_unique(array_map('normalize_branch', branch_variants($branchFilter))));
        if (!empty($variants)) {
            $placeholders = implode(',', array_fill(0, count($variants), '?'));
            $where[] = "s.branch IN ({$placeholders})";
            foreach ($variants as $variant) {
                $params[] = $variant;
                $types .= 's';
            }
        }
    }

    if ($statusFilter === 'Placed') {
        $where[] = 's.placement_status = "Placed"';
    } elseif ($statusFilter === 'Not Placed') {
        $where[] = 's.placement_status <> "Placed"';
    }

    $whereSql = implode(' AND ', $where);

    $countSql = "SELECT COUNT(*) AS total_count
                 FROM students s
                 JOIN users u ON u.id = s.user_id
                 WHERE {$whereSql}";
    $countStmt = $conn->prepare($countSql);
    if ($types !== '') {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $total = (int) ($countStmt->get_result()->fetch_assoc()['total_count'] ?? 0);
    $countStmt->close();

    $listSql = "SELECT s.*, u.email, u.phone, u.roll_number, u.id AS user_id
                FROM students s
                JOIN users u ON u.id = s.user_id
                WHERE {$whereSql}
                ORDER BY s.id DESC
                LIMIT ? OFFSET ?";
    $listStmt = $conn->prepare($listSql);
    $studentParams = $params;
    $studentTypes = $types . 'ii';
    $studentParams[] = $limit;
    $studentParams[] = $offset;
    $listStmt->bind_param($studentTypes, ...$studentParams);
    $listStmt->execute();
    $students = $listStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $listStmt->close();

    foreach ($students as &$student) {
        $student['branch_short'] = short_branch($student['branch'] ?? '');
    }
    unset($student);

    $recruiters = $conn->query(
        "SELECT r.*, u.email, u.phone, u.is_approved, u.id AS user_id
         FROM recruiters r
         JOIN users u ON u.id = r.user_id
         ORDER BY r.updated_at DESC"
    )->fetch_all(MYSQLI_ASSOC);

    foreach ($recruiters as &$recruiter) {
        $recruiter['status'] = ((int) $recruiter['is_approved'] === 1) ? 'Approved' : ($recruiter['status'] ?? 'Pending');
    }
    unset($recruiter);

    $conn->close();
    send_json([
        'status' => 'success',
        'students' => $students,
        'recruiters' => $recruiters,
        'total' => $total,
        'page' => $page,
    ]);
}

if ($action === 'ats_tracker') {
    $company = trim((string) ($_GET['company'] ?? ''));
    $status = trim((string) ($_GET['status'] ?? ''));
    $search = trim((string) ($_GET['search'] ?? ''));

    $where = ['1=1'];
    $params = [];
    $types = '';

    if ($company !== '') {
        $where[] = 'j.company_name = ?';
        $params[] = $company;
        $types .= 's';
    }

    if ($status !== '') {
        $where[] = 'a.status = ?';
        $params[] = $status;
        $types .= 's';
    }

    if ($search !== '') {
        $searchLike = '%' . $search . '%';
        $where[] = '(s.full_name LIKE ? OR u.roll_number LIKE ?)';
        $params[] = $searchLike;
        $params[] = $searchLike;
        $types .= 'ss';
    }

    $sql = "SELECT a.id AS app_id, a.status, a.current_round, a.applied_at, a.ats_score, a.ats_breakdown,
                   s.id AS student_id, s.full_name, s.branch, s.cgpa, s.profile_completion_score,
                   u.roll_number, j.company_name, j.role_name
            FROM applications a
            JOIN students s ON s.id = a.student_id
            JOIN users u ON u.id = s.user_id
            JOIN job_drives j ON j.id = a.drive_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY a.ats_score DESC, a.applied_at DESC";

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($applications as &$application) {
        $application['ats_breakdown'] = decode_json_field($application['ats_breakdown'] ?? []);
    }
    unset($application);

    $companies = $conn->query('SELECT DISTINCT company_name FROM job_drives ORDER BY company_name')->fetch_all(MYSQLI_ASSOC);

    $conn->close();
    send_json([
        'status' => 'success',
        'data' => $applications,
        'companies' => array_column($companies, 'company_name'),
    ]);
}

if ($action === 'update_status') {
    $request = get_request_json();
    $applicationId = (int) ($request['app_id'] ?? 0);
    $status = sanitize_input($request['status'] ?? '');

    if (!in_array($status, ['Applied', 'Shortlisted', 'Rejected', 'Selected'], true)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Invalid application status.'], 422);
    }

    $currentRound = $status === 'Selected' ? 'Offer' : $status;
    $stmt = $conn->prepare('UPDATE applications SET status = ?, current_round = ? WHERE id = ?');
    $stmt->bind_param('ssi', $status, $currentRound, $applicationId);
    $stmt->execute();
    $stmt->close();

    $studentStmt = $conn->prepare(
        "SELECT u.id
         FROM applications a
         JOIN students s ON s.id = a.student_id
         JOIN users u ON u.id = s.user_id
         WHERE a.id = ?
         LIMIT 1"
    );
    $studentStmt->bind_param('i', $applicationId);
    $studentStmt->execute();
    $studentUser = $studentStmt->get_result()->fetch_assoc();
    $studentStmt->close();

    if ($studentUser) {
        add_notification((int) $studentUser['id'], 'Application status updated', "Your application status is now {$status}.", 'Admin');
    }

    $conn->close();
    send_json(['status' => 'success', 'message' => "Application status updated to {$status}."]);
}

if ($action === 'approve_recruiter') {
    $targetUserId = (int) ($_GET['id'] ?? 0);
    $approved = (int) ($_GET['approved'] ?? 1) === 1 ? 1 : 0;

    $userStmt = $conn->prepare('UPDATE users SET is_approved = ? WHERE id = ? AND role = "recruiter"');
    $userStmt->bind_param('ii', $approved, $targetUserId);
    $userStmt->execute();
    $userStmt->close();

    $statusValue = $approved ? 'Approved' : 'Rejected';
    $statusStmt = $conn->prepare('UPDATE recruiters SET status = ? WHERE user_id = ?');
    $statusStmt->bind_param('si', $statusValue, $targetUserId);
    $statusStmt->execute();
    $statusStmt->close();

    add_notification(
        $targetUserId,
        $approved ? 'Recruiter account approved' : 'Recruiter account rejected',
        $approved ? 'You can now log in and post drives.' : 'Please contact the placement cell for clarification.',
        'Admin'
    );

    $conn->close();
    send_json(['status' => 'success', 'message' => $approved ? 'Recruiter approved.' : 'Recruiter rejected.']);
}

if ($action === 'delete_user') {
    $targetUserId = (int) ($_GET['user_id'] ?? 0);
    if ($targetUserId === $adminUserId) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'You cannot delete your own admin account.'], 422);
    }

    $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
    $stmt->bind_param('i', $targetUserId);
    $stmt->execute();
    $stmt->close();

    $conn->close();
    send_json(['status' => 'success', 'message' => 'User deleted successfully.']);
}

if ($action === 'edit_user') {
    $request = get_request_json();
    $targetUserId = (int) ($request['user_id'] ?? 0);
    $role = sanitize_input($request['role'] ?? 'student');

    if ($targetUserId <= 0) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Target user not provided.'], 422);
    }

    if ($role === 'student') {
        $fullName = sanitize_input($request['full_name'] ?? '');
        $branch = normalize_branch($request['branch'] ?? '');
        $cgpa = (float) ($request['cgpa'] ?? 0);
        $semester = (int) ($request['semester'] ?? 0);
        $backlogs = (int) ($request['backlogs'] ?? 0);
        $placementStatus = sanitize_input($request['placement_status'] ?? 'Available');

        $stmt = $conn->prepare(
            'UPDATE students SET full_name = ?, branch = ?, cgpa = ?, semester = ?, backlogs = ?, placement_status = ? WHERE user_id = ?'
        );
        $stmt->bind_param('ssdiisi', $fullName, $branch, $cgpa, $semester, $backlogs, $placementStatus, $targetUserId);
        $stmt->execute();
        $stmt->close();
    } else {
        $companyName = sanitize_input($request['company_name'] ?? '');
        $hrName = sanitize_input($request['hr_name'] ?? '');
        $designation = sanitize_input($request['hr_designation'] ?? '');
        $industry = sanitize_input($request['industry_type'] ?? '');

        $stmt = $conn->prepare(
            'UPDATE recruiters SET company_name = ?, hr_name = ?, hr_designation = ?, industry_type = ? WHERE user_id = ?'
        );
        $stmt->bind_param('ssssi', $companyName, $hrName, $designation, $industry, $targetUserId);
        $stmt->execute();
        $stmt->close();
    }

    $auditStmt = $conn->prepare(
        'INSERT INTO audit_logs (changed_by, target_user_id, target_role, field_changed, old_value, new_value) VALUES (?, ?, ?, "Profile Update", "system", "admin edit")'
    );
    $auditStmt->bind_param('iis', $adminUserId, $targetUserId, $role);
    $auditStmt->execute();
    $auditStmt->close();

    $conn->close();
    send_json(['status' => 'success', 'message' => 'User updated successfully.']);
}

if ($action === 'manage_drive') {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $request = get_request_json();

    if ($method === 'GET') {
        $drives = $conn->query('SELECT * FROM job_drives ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);
        foreach ($drives as &$drive) {
            $drive['eligibility_branches'] = decode_json_field($drive['eligibility_branches']);
            $drive['required_skills'] = decode_json_field($drive['required_skills'] ?? []);
        }
        unset($drive);
        $conn->close();
        send_json(['status' => 'success', 'data' => $drives]);
    }

    if ($method === 'POST') {
        $companyName = sanitize_input($request['company_name'] ?? '');
        $roleName = sanitize_input($request['role_name'] ?? '');
        $jobType = sanitize_input($request['job_type'] ?? 'Job');
        $ctc = sanitize_input($request['ctc_stipend'] ?? '');
        $cgpa = (float) ($request['eligibility_cgpa'] ?? 0);
        $branches = json_encode(array_values(array_filter(array_map('normalize_branch', decode_json_field($request['branches'] ?? [])))));
        $requiredSkills = json_encode(cpms_parse_list_input($request['required_skills'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $backlogPolicy = sanitize_input($request['backlog_policy'] ?? 'Any');
        $lastDate = sanitize_input($request['last_date'] ?? '');
        $description = sanitize_input($request['job_description'] ?? '');
        $recruiterId = (int) ($request['recruiter_id'] ?? 0);

        if ($companyName === '' || $roleName === '' || $recruiterId <= 0) {
            $conn->close();
            send_json(['status' => 'error', 'message' => 'Recruiter, company and role are required.'], 422);
        }

        $stmt = $conn->prepare(
            "INSERT INTO job_drives (recruiter_id, company_name, role_name, job_type, ctc_stipend, job_description, eligibility_cgpa, eligibility_branches, required_skills, backlog_policy, last_date, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Open')"
        );
        $stmt->bind_param('isssssdssss', $recruiterId, $companyName, $roleName, $jobType, $ctc, $description, $cgpa, $branches, $requiredSkills, $backlogPolicy, $lastDate);
        $stmt->execute();
        $driveId = $conn->insert_id;
        $stmt->close();

        $conn->close();
        send_json(['status' => 'success', 'message' => 'Drive created successfully.', 'id' => $driveId]);
    }

    if (in_array($method, ['PUT', 'PATCH'], true)) {
        $driveId = (int) ($_GET['drive_id'] ?? $request['drive_id'] ?? 0);
        $roleName = sanitize_input($request['role_name'] ?? '');
        $ctc = sanitize_input($request['ctc_stipend'] ?? '');
        $cgpa = (float) ($request['eligibility_cgpa'] ?? 0);
        $lastDate = sanitize_input($request['last_date'] ?? '');
        $status = sanitize_input($request['status'] ?? 'Open');
        $description = sanitize_input($request['job_description'] ?? '');
        $branches = json_encode(array_values(array_filter(array_map('normalize_branch', decode_json_field($request['branches'] ?? [])))));
        $requiredSkills = json_encode(cpms_parse_list_input($request['required_skills'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $stmt = $conn->prepare(
            'UPDATE job_drives SET role_name = ?, ctc_stipend = ?, eligibility_cgpa = ?, last_date = ?, status = ?, job_description = ?, eligibility_branches = ?, required_skills = ? WHERE id = ?'
        );
        $stmt->bind_param('ssdsssssi', $roleName, $ctc, $cgpa, $lastDate, $status, $description, $branches, $requiredSkills, $driveId);
        $stmt->execute();
        $stmt->close();

        cpms_recalculate_drive_applications($conn, $driveId);

        $conn->close();
        send_json(['status' => 'success', 'message' => 'Drive updated successfully.']);
    }

    if ($method === 'DELETE') {
        $driveId = (int) ($_GET['drive_id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM job_drives WHERE id = ?');
        $stmt->bind_param('i', $driveId);
        $stmt->execute();
        $stmt->close();

        $conn->close();
        send_json(['status' => 'success', 'message' => 'Drive deleted successfully.']);
    }
}

if ($action === 'get_rules') {
    $rule = $conn->query('SELECT * FROM eligibility_rules ORDER BY id DESC LIMIT 1')->fetch_assoc();
    if ($rule) {
        $rule['eligible_branches'] = decode_json_field($rule['eligible_branches']);
    }
    $conn->close();
    send_json(['status' => 'success', 'data' => $rule]);
}

if ($action === 'save_rules') {
    $request = get_request_json();
    $driveType = sanitize_input($request['drive_type'] ?? 'On-campus');
    $minCgpa = (float) ($request['min_cgpa'] ?? 6);
    $maxBacklogs = (int) ($request['max_backlogs'] ?? 0);
    $branches = json_encode(array_values(array_filter(array_map('normalize_branch', decode_json_field($request['eligible_branches'] ?? [])))));
    $activeBacklogAllowed = (int) ($request['active_backlog_allowed'] ?? 0);

    $stmt = $conn->prepare(
        'INSERT INTO eligibility_rules (drive_type, min_cgpa, max_backlogs, eligible_branches, active_backlog_allowed) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('sdisi', $driveType, $minCgpa, $maxBacklogs, $branches, $activeBacklogAllowed);
    $stmt->execute();
    $stmt->close();

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Eligibility rules saved successfully.']);
}

if ($action === 'broadcast') {
    $request = get_request_json();
    $title = sanitize_input($request['title'] ?? '');
    $message = sanitize_input($request['message'] ?? '');
    $target = sanitize_input($request['target'] ?? 'All Users');
    $priority = sanitize_input($request['priority'] ?? 'Normal');

    if ($title === '' || $message === '') {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Announcement title and message are required.'], 422);
    }

    $sql = 'SELECT id FROM users';
    if ($target === 'Students Only') {
        $sql .= " WHERE role = 'student'";
    } elseif ($target === 'Recruiters Only') {
        $sql .= " WHERE role = 'recruiter'";
    }

    $result = $conn->query($sql);
    $count = 0;
    while ($row = $result->fetch_assoc()) {
        add_notification((int) $row['id'], $title, $message, 'Admin');
        $count++;
    }

    $stmt = $conn->prepare(
        'INSERT INTO announcements (title, message, target, priority, created_by) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('ssssi', $title, $message, $target, $priority, $adminUserId);
    $stmt->execute();
    $stmt->close();

    $conn->close();
    send_json(['status' => 'success', 'message' => "Announcement sent to {$count} users."]);
}

if ($action === 'get_announcements') {
    $rows = $conn->query('SELECT * FROM announcements ORDER BY created_at DESC LIMIT 20')->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    send_json(['status' => 'success', 'data' => $rows]);
}

if ($action === 'delete_announcement') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $conn->prepare('DELETE FROM announcements WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    $conn->close();
    send_json(['status' => 'success', 'message' => 'Announcement deleted.']);
}

if ($action === 'get_notifications') {
    $stmt = $conn->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
    $stmt->bind_param('i', $adminUserId);
    $stmt->execute();
    $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $countStmt = $conn->prepare('SELECT COUNT(*) AS unread_count FROM notifications WHERE user_id = ? AND is_read = 0');
    $countStmt->bind_param('i', $adminUserId);
    $countStmt->execute();
    $unread = (int) ($countStmt->get_result()->fetch_assoc()['unread_count'] ?? 0);
    $countStmt->close();

    $conn->close();
    send_json(['status' => 'success', 'data' => $notifications, 'unread' => $unread]);
}

$conn->close();
send_json(['status' => 'error', 'message' => 'Unknown admin action.'], 400);
