<?php
/**
 * Tick'n Go - Main Entry Point
 * Handles both API and frontend routing
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Auth.php';

// Start session
Auth::startSession();

// Get the request URI
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// API Routes - redirect to api.php
if (strpos($uri, '/api/') === 0) {
    require_once __DIR__ . '/../routes/api.php';
    exit;
}

// Static files - CSS and JS
if (preg_match('#^/assets/(css|js)/(.+)$#', $uri, $matches)) {
    $type = $matches[1];
    $file = $matches[2];
    $filePath = __DIR__ . '/../assets/' . $type . '/' . $file;
    
    if (file_exists($filePath)) {
        if ($type === 'css') {
            header('Content-Type: text/css');
        } elseif ($type === 'js') {
            header('Content-Type: application/javascript');
        }
        readfile($filePath);
        exit;
    }
    http_response_code(404);
    exit;
}

// Static files in storage
if (strpos($uri, '/storage/') === 0) {
    $filePath = __DIR__ . '/..' . $uri;
    if (file_exists($filePath)) {
        $mimeType = mime_content_type($filePath);
        header('Content-Type: ' . $mimeType);
        readfile($filePath);
        exit;
    }
    http_response_code(404);
    exit;
}

// Frontend routes
$page = trim($uri, '/');
if (empty($page)) {
    $page = 'landing';
}

// Map routes to view files
$viewMap = [
    'landing' => 'landing.php',
    'login' => 'auth-login.php',
    'register' => 'auth-register.php',
    'dashboard' => 'dashboard/user.php',
    'admin' => 'dashboard/admin.php',
    'admin-revenue' => 'dashboard/admin-revenue.php', // NEW
    'eo' => 'dashboard/eo.php',
    'event' => 'event/detail.php',
    'checkout' => 'event/checkout.php',
    'payment' => 'event/payment.php',
    'ticket' => 'event/ticket.php',
];

// Check for route with ID (e.g., /event/1, /ticket/abc-123)
if (preg_match('#^(event|checkout|ticket|payment)/([\w-]+)$#', $page, $matches)) {
    $_GET['id'] = $matches[2];
    $page = $matches[1];
}

// Serve mapped views
if (isset($viewMap[$page])) {
    $viewFile = __DIR__ . '/../views/' . $viewMap[$page];
    if (file_exists($viewFile)) {
        require_once $viewFile;
        exit;
    }
}

// Fallback: serve EO view directly when requesting /eo
if ($page === 'eo') {
    $eoView = __DIR__ . '/../views/dashboard/eo.php';
    if (file_exists($eoView)) {
        require_once $eoView;
        exit;
    }
}

// 404 page
http_response_code(404);
require_once __DIR__ . '/../views/404.php';
