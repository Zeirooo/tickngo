<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Auth.php';

// Get event ID from URL
$eventId = $_GET['id'] ?? null;
if (!$eventId) {
    // Try to get from URL path
    $pathParts = explode('/', trim($_SERVER['REQUEST_URI'], '/'));
    $eventId = end($pathParts);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Details - Tick'n Go</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="/" class="logo">Tick'n Go</a>
            <div class="nav-auth">
                <!-- Will be populated by JS -->
            </div>
        </div>
    </nav>

    <main style="padding-top: 100px; min-height: 100vh;">
        <div class="container">
            <div class="alert-container"></div>
            
            <a href="/" class="btn btn-ghost" style="margin-bottom: 24px;">
                <i class="fas fa-arrow-left"></i> Back to Events
            </a>

            <div id="eventDetail">
                <div class="loading">
                    <div class="spinner"></div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <div>&copy; 2025 Tick'n Go. All rights reserved.</div>
            </div>
        </div>
    </footer>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/events.js"></script>
</body>
</html>
