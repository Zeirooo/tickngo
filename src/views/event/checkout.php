<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Auth.php';

// Get event and ticket IDs from URL
$eventId = $_GET['event_id'] ?? null;
$ticketId = $_GET['ticket_id'] ?? null;

// Require login for checkout
if (!Auth::isLoggedIn()) {
    $redirect = '/checkout?' . http_build_query(['event_id' => $eventId, 'ticket_id' => $ticketId]);
    header('Location: /login?redirect=' . urlencode($redirect));
    exit;
}

$user = Auth::getUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Tick'n Go</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="/" class="logo">Tick'n Go</a>
            <div class="nav-auth">
                <a href="/dashboard" class="btn btn-secondary btn-sm">
                    <i class="fas fa-user"></i> Dashboard
                </a>
            </div>
        </div>
    </nav>

    <main style="padding-top: 100px; min-height: 100vh;">
        <div class="container">
            <div class="alert-container"></div>
            
            <a href="javascript:history.back()" class="btn btn-ghost" style="margin-bottom: 24px;">
                <i class="fas fa-arrow-left"></i> Back to Event
            </a>

            <div style="text-align: center; margin-bottom: 32px;">
                <h1 style="font-size: 2rem; margin-bottom: 8px;">Checkout</h1>
                <p class="text-muted">Complete your ticket purchase.</p>
            </div>

            <div id="checkoutContainer">
                <div class="loading">
                    <div class="spinner"></div>
                </div>
            </div>
        </div>
    </main>

    <script src="/assets/js/app.js"></script>
    <script>
        const eventId = <?php echo json_encode($eventId); ?>;
        const ticketId = <?php echo json_encode($ticketId); ?>;
    </script>
    <script src="/assets/js/checkout.js"></script>
</body>
</html>
