<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

$pdo = Database::getConnection();
$action = $_GET['action'] ?? 'login';
$method = $_SERVER['REQUEST_METHOD'];

if ($action === 'login' && $method === 'POST') {
    $input = getJsonInput();
    $email = trim($input['email'] ?? '');
    $password = trim($input['password'] ?? '');

    if (empty($email) || empty($password)) {
        jsonResponse(['success' => false, 'message' => 'Email and password are required.'], 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid email or password.'], 401);
    }

    // Success - remove sensitive hash
    unset($user['password_hash']);
    jsonResponse([
        'success' => true,
        'message' => 'Login successful.',
        'user' => $user
    ]);
}

if ($action === 'me') {
    $userId = $_GET['user_id'] ?? null;
    if (!$userId) {
        jsonResponse(['success' => false, 'message' => 'User ID is required.'], 400);
    }

    $stmt = $pdo->prepare("SELECT id, name, email, role, roll_number, department, phone, created_at FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(['success' => false, 'message' => 'User not found.'], 404);
    }

    jsonResponse(['success' => true, 'user' => $user]);
}

jsonResponse(['success' => false, 'message' => 'Invalid auth endpoint.'], 400);
