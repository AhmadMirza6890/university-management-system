<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM events ORDER BY id ASC");
    $events = $stmt->fetchAll();
    jsonResponse(['success' => true, 'count' => count($events), 'data' => $events]);
}

if ($method === 'POST') {
    $action = $_GET['action'] ?? 'rsvp';
    $input = getJsonInput();

    if ($action === 'rsvp') {
        $eventId = $input['event_id'] ?? null;
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');

        if (!$eventId || empty($name) || empty($email)) {
            jsonResponse(['success' => false, 'message' => 'Event ID, name, and email are required for RSVP.'], 422);
        }

        // Insert RSVP and increment count
        $stmt = $pdo->prepare("INSERT INTO event_rsvps (event_id, student_name, student_email) VALUES (?, ?, ?)");
        $stmt->execute([$eventId, $name, $email]);

        $pdo->prepare("UPDATE events SET rsvp_count = rsvp_count + 1 WHERE id = ?")->execute([$eventId]);

        $eventStmt = $pdo->prepare("SELECT title, date_text, rsvp_count FROM events WHERE id = ?");
        $eventStmt->execute([$eventId]);
        $ev = $eventStmt->fetch();

        jsonResponse([
            'success' => true,
            'message' => 'Your seat has been reserved successfully! We look forward to seeing you.',
            'event' => $ev
        ]);
    }

    if ($action === 'create') {
        $title = trim($input['title'] ?? '');
        $dateText = trim($input['date_text'] ?? '');
        $status = trim($input['status'] ?? 'Upcoming');
        $imageUrl = trim($input['image_url'] ?? 'images/event1.jpg');
        $desc = trim($input['description'] ?? '');

        if (empty($title) || empty($dateText) || empty($desc)) {
            jsonResponse(['success' => false, 'message' => 'Title, Date and Description are required.'], 422);
        }

        $stmt = $pdo->prepare("INSERT INTO events (title, date_text, event_status, image_url, description, rsvp_count) VALUES (?, ?, ?, ?, ?, 0)");
        $stmt->execute([$title, $dateText, $status, $imageUrl, $desc]);

        jsonResponse(['success' => true, 'message' => 'Event added successfully.'], 201);
    }
}

jsonResponse(['success' => false, 'message' => 'Method not supported.'], 405);
