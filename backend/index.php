<?php
require_once __DIR__ . '/config/cors.php';
require_once __DIR__ . '/config/database.php';

$pdo = Database::getConnection();
$driver = Database::getDriver();

jsonResponse([
    'status' => 'online',
    'system' => 'AM University Management System - Backend API',
    'version' => '2.0.0',
    'environment' => getenv('APP_ENV') ?: 'development',
    'database' => [
        'driver' => $driver,
        'connected' => true
    ],
    'endpoints' => [
        'POST /api/auth.php?action=login' => 'User & student portal login',
        'GET  /api/auth.php?action=me' => 'Get user profile',
        'POST /api/admissions.php' => 'Submit online admission application',
        'GET  /api/admissions.php?tracking_id=...' => 'Track admission status by Tracking ID or CNIC',
        'GET  /api/admissions.php?all=1' => 'List all applications (Admin)',
        'POST /api/admissions.php?action=update_status' => 'Approve/Reject admission application (Admin)',
        'POST /api/contact.php' => 'Submit feedback/review/inquiry',
        'GET  /api/contact.php' => 'Get approved student reviews',
        'GET  /api/announcements.php' => 'Get all active announcements',
        'POST /api/announcements.php' => 'Post new announcement (Admin)',
        'GET  /api/events.php' => 'Get upcoming and past campus events',
        'POST /api/events.php?action=rsvp' => 'RSVP to an event',
        'GET  /api/student.php?user_id=...' => 'Student portal courses, attendance, GPA & fee vouchers',
        'POST /api/student.php' => 'Pay fee voucher online (simulation)',
        'GET  /api/admin.php?action=stats' => 'Admin dashboard KPIs & statistics'
    ],
    'timestamp' => date('Y-m-d H:i:s')
]);
