<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM announcements WHERE is_active = 1 ORDER BY id DESC");
    $announcements = $stmt->fetchAll();
    jsonResponse(['success' => true, 'count' => count($announcements), 'data' => $announcements]);
}

if ($method === 'POST') {
    $input = getJsonInput();
    $title = trim($input['title'] ?? '');
    $category = trim($input['category'] ?? 'General');
    $dateText = trim($input['date_text'] ?? date('d M Y'));
    $details = trim($input['details'] ?? '');

    if (empty($title) || empty($details)) {
        jsonResponse(['success' => false, 'message' => 'Title and details are required.'], 422);
    }

    $stmt = $pdo->prepare("INSERT INTO announcements (title, category, date_text, details) VALUES (?, ?, ?, ?)");
    $stmt->execute([$title, $category, $dateText, $details]);

    jsonResponse(['success' => true, 'message' => 'Announcement posted successfully.'], 201);
}

if ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'Announcement ID is required.'], 400);
    }

    $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->execute([$id]);

    jsonResponse(['success' => true, 'message' => 'Announcement deleted.']);
}

jsonResponse(['success' => false, 'message' => 'Method not supported.'], 405);
