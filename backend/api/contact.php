<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

// GET: Public approved reviews OR Admin all inquiries
if ($method === 'GET') {
    $isAdmin = isset($_GET['admin']);

    if ($isAdmin) {
        $stmt = $pdo->query("SELECT * FROM contact_reviews ORDER BY id DESC");
    } else {
        $stmt = $pdo->query("SELECT id, name, profession, comments, rating, created_at FROM contact_reviews WHERE is_published = 1 ORDER BY id DESC LIMIT 10");
    }

    $reviews = $stmt->fetchAll();
    jsonResponse(['success' => true, 'count' => count($reviews), 'data' => $reviews]);
}

// POST: Submit review / contact message
if ($method === 'POST') {
    $input = getJsonInput();

    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $age = !empty($input['age']) ? (int)$input['age'] : null;
    $phone = trim($input['phone'] ?? '');
    $education = trim($input['education'] ?? '');
    $profession = trim($input['profession'] ?? '');
    $hearSource = trim($input['hear'] ?? $input['hear_source'] ?? '');
    $visitAgain = trim($input['visit'] ?? $input['visit_again'] ?? '');
    $comments = trim($input['comment'] ?? $input['comments'] ?? '');
    $emailUpdates = !empty($input['updates']) ? 1 : 0;
    $rating = !empty($input['rating']) ? (int)$input['rating'] : 5;

    if (empty($name) || empty($email) || empty($comments)) {
        jsonResponse(['success' => false, 'message' => 'Name, Email and Comments/Feedback are required.'], 422);
    }

    $stmt = $pdo->prepare("
        INSERT INTO contact_reviews (name, email, age, phone, education, profession, hear_source, visit_again, comments, email_updates, rating, is_published)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
    ");
    $stmt->execute([$name, $email, $age, $phone, $education, $profession, $hearSource, $visitAgain, $comments, $emailUpdates, $rating]);

    jsonResponse([
        'success' => true,
        'message' => 'Thank you! Your feedback and review have been received and published.',
        'review' => [
            'name' => $name,
            'comments' => $comments,
            'rating' => $rating
        ]
    ], 201);
}

jsonResponse(['success' => false, 'message' => 'Method not supported.'], 405);
