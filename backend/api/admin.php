<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'stats';

    if ($action === 'stats') {
        // Overall University KPIs
        $totalApps = $pdo->query("SELECT COUNT(*) FROM admissions")->fetchColumn();
        $pendingApps = $pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'Pending'")->fetchColumn();
        $approvedApps = $pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'Approved'")->fetchColumn();
        $totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
        $totalReviews = $pdo->query("SELECT COUNT(*) FROM contact_reviews")->fetchColumn();
        $totalAnnouncements = $pdo->query("SELECT COUNT(*) FROM announcements")->fetchColumn();
        $totalEvents = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();

        jsonResponse([
            'success' => true,
            'stats' => [
                'total_applications' => (int)$totalApps,
                'pending_applications' => (int)$pendingApps,
                'approved_applications' => (int)$approvedApps,
                'total_students' => (int)$totalStudents,
                'total_reviews' => (int)$totalReviews,
                'total_announcements' => (int)$totalAnnouncements,
                'total_events' => (int)$totalEvents
            ]
        ]);
    }
}

jsonResponse(['success' => false, 'message' => 'Method or action not supported.'], 400);
