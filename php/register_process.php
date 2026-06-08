<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    send_json(['status' => 'error', 'message' => 'Invalid request method.'], 405);
}

verify_csrf($_POST['csrf_token'] ?? null);

$conn = get_db_connection();
$conn->begin_transaction();

try {
    $isStudent = isset($_POST['roll_number']) && trim((string) $_POST['roll_number']) !== '';
    $role = $isStudent ? 'student' : 'recruiter';

    $email = sanitize_input($_POST['email'] ?? '');
    $phone = preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? $password);

    if ($email === '' || $phone === '' || $password === '') {
        throw new RuntimeException('Email, phone and password are required.');
    }

    if (!validate_email($email)) {
        throw new RuntimeException('Please enter a valid email address.');
    }

    if (!validate_password($password)) {
        throw new RuntimeException('Password must start with an uppercase letter, contain one special character, and be at least 8 characters long.');
    }

    if ($password !== $confirmPassword) {
        throw new RuntimeException('Passwords do not match.');
    }

    $rollNumber = $isStudent ? strtoupper(sanitize_input($_POST['roll_number'] ?? '')) : null;

    $fieldErrors = [];
    $emailStmt = $conn->prepare('SELECT id FROM users WHERE role = ? AND email = ? LIMIT 1');
    $emailStmt->bind_param('ss', $role, $email);
    $emailStmt->execute();
    $emailDup = (bool) $emailStmt->get_result()->fetch_assoc();
    $emailStmt->close();
    if ($emailDup) {
        $fieldErrors['email'] = $role === 'recruiter'
            ? 'Official email is already registered for a company account.'
            : 'Email is already registered for a student account.';
    }

    $phoneStmt = $conn->prepare('SELECT id FROM users WHERE role = ? AND phone = ? LIMIT 1');
    $phoneStmt->bind_param('ss', $role, $phone);
    $phoneStmt->execute();
    $phoneDup = (bool) $phoneStmt->get_result()->fetch_assoc();
    $phoneStmt->close();
    if ($phoneDup) {
        $fieldErrors['phone'] = $role === 'recruiter'
            ? 'Phone number is already registered for a company account.'
            : 'Phone number is already registered for a student account.';
    }

    if ($isStudent) {
        $rollStmt = $conn->prepare('SELECT id FROM users WHERE role = ? AND roll_number = ? LIMIT 1');
        $rollStmt->bind_param('ss', $role, $rollNumber);
        $rollStmt->execute();
        $rollDup = (bool) $rollStmt->get_result()->fetch_assoc();
        $rollStmt->close();
        if ($rollDup) {
            $fieldErrors['roll_number'] = 'Roll number is already registered for a student account.';
        }
    }

    if (!empty($fieldErrors)) {
        $conn->rollback();
        $conn->close();
        $message = implode(' ', array_values($fieldErrors));
        send_json([
            'status' => 'error',
            'message' => $message,
            'field_errors' => $fieldErrors,
        ], 422);
        return;
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    $isApproved = $role === 'student' ? 1 : 0;
    $userStmt = $conn->prepare(
        'INSERT INTO users (email, phone, roll_number, password_hash, role, is_approved) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $userStmt->bind_param('sssssi', $email, $phone, $rollNumber, $passwordHash, $role, $isApproved);
    $userStmt->execute();
    $userId = $conn->insert_id;
    $userStmt->close();

    if ($isStudent) {
        $fullName = sanitize_input($_POST['full_name'] ?? '');
        $branch = normalize_branch($_POST['department'] ?? '');
        $semester = (int) ($_POST['semester'] ?? 0);

        if ($fullName === '' || $branch === '' || $semester <= 0) {
            throw new RuntimeException('Student name, branch and semester are required.');
        }

        $studentStmt = $conn->prepare(
            'INSERT INTO students (user_id, full_name, branch, semester, profile_complete) VALUES (?, ?, ?, ?, 0)'
        );
        $studentStmt->bind_param('issi', $userId, $fullName, $branch, $semester);
        $studentStmt->execute();
        $studentStmt->close();
    } else {
        $companyName = sanitize_input($_POST['company_name'] ?? '');
        $hrName = sanitize_input($_POST['contact_person'] ?? '');
        $industry = sanitize_input($_POST['company_type'] ?? '');
        $website = sanitize_input($_POST['website'] ?? '');
        $about = sanitize_input($_POST['about'] ?? '');

        if ($companyName === '' || $hrName === '' || $industry === '') {
            throw new RuntimeException('Company name, HR name, and industry are required.');
        }

        $recruiterStmt = $conn->prepare(
            "INSERT INTO recruiters (user_id, company_name, hr_name, industry_type, website, about_company, status)
             VALUES (?, ?, ?, ?, ?, ?, 'Pending')"
        );
        $recruiterStmt->bind_param('isssss', $userId, $companyName, $hrName, $industry, $website, $about);
        $recruiterStmt->execute();
        $recruiterStmt->close();
    }

    $conn->commit();
    $conn->close();

    send_json([
        'status' => 'success',
        'message' => $role === 'recruiter'
            ? 'Company registration submitted. Login will work after admin approval.'
            : 'Registration successful. You can now log in.',
    ]);
} catch (mysqli_sql_exception $exception) {
    $conn->rollback();
    $conn->close();

    if ((int) $exception->getCode() === 1062) {
        $message = $exception->getMessage();
        $fieldErrors = [];

        if (stripos($message, 'email') !== false) {
            $fieldErrors['email'] = $role === 'recruiter'
                ? 'Official email is already registered for a company account.'
                : 'Email is already registered for a student account.';
        }
        if (stripos($message, 'phone') !== false) {
            $fieldErrors['phone'] = $role === 'recruiter'
                ? 'Phone number is already registered for a company account.'
                : 'Phone number is already registered for a student account.';
        }
        if (stripos($message, 'roll_number') !== false) {
            $fieldErrors['roll_number'] = 'Roll number is already registered for a student account.';
        }

        $responseMessage = !empty($fieldErrors)
            ? implode(' ', array_values($fieldErrors))
            : 'An account with these details already exists.';

        send_json([
            'status' => 'error',
            'message' => $responseMessage,
            'field_errors' => $fieldErrors,
        ], 422);
        return;
    }

    send_json(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $throwable) {
    $conn->rollback();
    $conn->close();
    send_json(['status' => 'error', 'message' => $throwable->getMessage()], 422);
}
