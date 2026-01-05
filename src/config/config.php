<?php

// Load environment variables (.env)
$envFile = __DIR__ . '/../../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

// Database Configuration
$dbHost = getenv('DB_HOST') ?: 'db';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'tickngo';
$dbUser = getenv('DB_USER') ?: 'tickngo_user';
$dbPass = getenv('DB_PASS') ?: 'tickngo_password';

// Encryption (AES-256)
$secretKey = getenv('SECRET_KEY') ?: 'your-32-character-secret-key!!';
$secretIv  = getenv('SECRET_IV')  ?: 'your-16-char-iv!';

// Application Settings
$appName = "Tick'n Go";
$appUrl  = getenv('APP_URL') ?: 'http://localhost:8080';
$orderExpiryMinutes = 10;

// Session Security
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // set 1 if HTTPS
ini_set('session.cookie_samesite', 'Lax');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// CORS (API)
$origin = $_SERVER['HTTP_ORIGIN'] ?? $appUrl;
header('Vary: Origin');
header("Access-Control-Allow-Origin: $origin");
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
