<?php
/**
 * AM University Management System - Local Development Router
 * Serves both the HTML Frontend and the PHP Backend API on http://localhost:8000
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// 1. API calls (/api/...) -> Route to backend/api/...
if (strpos($uri, '/api/') === 0) {
    $apiFile = __DIR__ . '/backend' . $uri;
    if (file_exists($apiFile)) {
        require $apiFile;
        exit;
    }
}

// 2. Health check (/index.php) -> Route to backend/index.php
if ($uri === '/index.php' || $uri === '/backend/index.php') {
    require __DIR__ . '/backend/index.php';
    exit;
}

// 3. Static files (HTML, CSS, JS, Images)
$filePath = __DIR__ . $uri;
if ($uri !== '/' && file_exists($filePath) && !is_dir($filePath)) {
    return false; // Let PHP built-in server deliver static files directly
}

// 4. Root URL (/) -> Deliver index.html
if ($uri === '/' || $uri === '') {
    require __DIR__ . '/index.html';
    exit;
}

return false;
