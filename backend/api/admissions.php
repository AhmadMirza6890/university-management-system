<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

// GET: Track Application or List All (Admin)
if ($method === 'GET') {
    $trackingId = $_GET['tracking_id'] ?? null;
    $cnic = $_GET['cnic'] ?? null;
    $all = isset($_GET['all']);

    if ($trackingId || $cnic) {
        $stmt = $pdo->prepare("
            SELECT * FROM admissions 
            WHERE tracking_id = ? OR cnic = ? 
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$trackingId, $cnic]);
        $app = $stmt->fetch();

        if (!$app) {
            jsonResponse(['success' => false, 'message' => 'No admission record found for provided Tracking ID or CNIC.'], 404);
        }

        jsonResponse(['success' => true, 'data' => $app]);
    }

    if ($all) {
        $stmt = $pdo->query("SELECT * FROM admissions ORDER BY id DESC");
        $apps = $stmt->fetchAll();
        jsonResponse(['success' => true, 'count' => count($apps), 'data' => $apps]);
    }

    jsonResponse(['success' => false, 'message' => 'Please provide a tracking_id, cnic or request all.'], 400);
}

// POST: Submit new Admission Form
if ($method === 'POST') {
    $input = getJsonInput();

    $fullName = trim($input['full_name'] ?? '');
    $email = trim($input['email'] ?? '');
    $phone = trim($input['phone'] ?? '');
    $cnic = trim($input['cnic'] ?? '');
    $program = trim($input['program'] ?? '');
    $matricMarks = trim($input['matric_marks'] ?? '');
    $interMarks = trim($input['inter_marks'] ?? '');
    $address = trim($input['address'] ?? '');

    if (empty($fullName) || empty($email) || empty($phone) || empty($cnic) || empty($program)) {
        jsonResponse(['success' => false, 'message' => 'Full Name, Email, Phone, CNIC and Program are required.'], 422);
    }

    // Generate unique Tracking ID: AMU-YEAR-RANDOM
    $trackingId = 'AMU-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    $stmt = $pdo->prepare("
        INSERT INTO admissions (tracking_id, full_name, email, phone, cnic, program, matric_marks, inter_marks, address, status, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Your application is under evaluation by the admissions committee.')
    ");
    $stmt->execute([$trackingId, $fullName, $email, $phone, $cnic, $program, $matricMarks, $interMarks, $address]);

    jsonResponse([
        'success' => true,
        'message' => 'Application submitted successfully! Please save your Tracking ID for future status checks.',
        'tracking_id' => $trackingId,
        'applicant' => [
            'name' => $fullName,
            'program' => $program,
            'status' => 'Pending'
        ]
    ], 201);
}

// PUT or POST with action=update_status: Admin approve/reject
if ($method === 'PUT' || ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update_status')) {
    $input = getJsonInput();
    $id = $input['id'] ?? null;
    $status = $input['status'] ?? null;
    $notes = $input['notes'] ?? '';

    if (!$id || !$status || !in_array($status, ['Pending', 'Approved', 'Rejected'])) {
        jsonResponse(['success' => false, 'message' => 'Valid application ID and status (Pending/Approved/Rejected) required.'], 400);
    }

    $stmt = $pdo->prepare("UPDATE admissions SET status = ?, notes = ? WHERE id = ?");
    $stmt->execute([$status, $notes, $id]);

    jsonResponse(['success' => true, 'message' => "Application status updated to {$status}."]);
}

jsonResponse(['success' => false, 'message' => 'Method not supported.'], 405);
