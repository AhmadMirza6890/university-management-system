<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

// GET: Student complete academic portal record
if ($method === 'GET') {
    $userId = $_GET['user_id'] ?? null;
    $rollNumber = $_GET['roll_number'] ?? null;

    if ($rollNumber && !$userId) {
        $uStmt = $pdo->prepare("SELECT id FROM users WHERE roll_number = ? LIMIT 1");
        $uStmt->execute([$rollNumber]);
        $u = $uStmt->fetch();
        if ($u) {
            $userId = $u['id'];
        }
    }

    if (!$userId) {
        // Default to student 2 (Ahmad Riaz) if demo query without ID
        $userId = 2;
    }

    // 1. User Profile
    $stmt = $pdo->prepare("SELECT id, name, email, role, roll_number, department, phone FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(['success' => false, 'message' => 'Student record not found.'], 404);
    }

    // 2. Enrolled Courses & Grades
    $cStmt = $pdo->prepare("SELECT * FROM student_courses WHERE user_id = ?");
    $cStmt->execute([$userId]);
    $courses = $cStmt->fetchAll();

    // Calculate Average Attendance & GPA estimate
    $totalAtt = 0;
    $gradePoints = ['A+' => 4.0, 'A' => 4.0, 'A-' => 3.7, 'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7, 'C' => 2.0, 'F' => 0.0];
    $totalPoints = 0;
    $totalCredits = 0;

    foreach ($courses as $c) {
        $totalAtt += (int)$c['attendance_percentage'];
        $cr = (int)$c['credit_hours'];
        $gp = $gradePoints[$c['grade']] ?? 3.0;
        $totalPoints += ($gp * $cr);
        $totalCredits += $cr;
    }

    $avgAttendance = count($courses) > 0 ? round($totalAtt / count($courses), 1) : 0;
    $cgpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;

    // 3. Fee Vouchers
    $vStmt = $pdo->prepare("SELECT * FROM fee_vouchers WHERE user_id = ? ORDER BY id DESC");
    $vStmt->execute([$userId]);
    $vouchers = $vStmt->fetchAll();

    jsonResponse([
        'success' => true,
        'student' => $user,
        'summary' => [
            'total_courses' => count($courses),
            'credit_hours' => $totalCredits,
            'attendance_percentage' => $avgAttendance,
            'cgpa' => $cgpa,
            'semester' => '7th (Fall 2026)'
        ],
        'courses' => $courses,
        'vouchers' => $vouchers
    ]);
}

// POST: Pay Fee Voucher Online (simulation)
if ($method === 'POST') {
    $input = getJsonInput();
    $voucherId = $input['voucher_id'] ?? null;

    if (!$voucherId) {
        jsonResponse(['success' => false, 'message' => 'Voucher ID is required.'], 400);
    }

    $stmt = $pdo->prepare("UPDATE fee_vouchers SET status = 'Paid' WHERE id = ?");
    $stmt->execute([$voucherId]);

    jsonResponse([
        'success' => true,
        'message' => 'Fee payment successful! Payment receipt generated and status updated to Paid.'
    ]);
}

jsonResponse(['success' => false, 'message' => 'Method not supported.'], 405);
