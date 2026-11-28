<?php
/**
 * CORS (Cross-Origin Resource Sharing) Handler
 * Supports Vercel, localhost, and local file testing
 */

$isCli = (php_sapi_name() === 'cli');
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!$isCli) {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';

    // When opened via file:/// browser sends "null" origin
    if ($origin === 'null' || empty($origin)) {
        header("Access-Control-Allow-Origin: *");
    } else {
        header("Access-Control-Allow-Origin: {$origin}");
        header('Access-Control-Allow-Credentials: true');
    }

    // Chrome Private Network Access header (allows public/local pages to call localhost)
    header('Access-Control-Allow-Private-Network: true');
    header('Access-Control-Max-Age: 86400');

    if ($requestMethod === 'OPTIONS') {
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Origin, Accept");
        http_response_code(200);
        exit(0);
    }

    header('Content-Type: application/json; charset=UTF-8');
}

/**
 * Standard JSON response helper
 */
function jsonResponse($data, $statusCode = 200) {
    if (php_sapi_name() !== 'cli' && !headers_sent()) {
        http_response_code($statusCode);
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Helper to get JSON request body
 */
function getJsonInput() {
    $raw = file_get_contents('php://input');
    if (empty($raw)) {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? array_merge($_POST, $decoded) : $_POST;
}
