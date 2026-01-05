<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Auth.php';

// Require login
if (!Auth::isLoggedIn()) {
    $orderId = $_GET['order_id'] ?? '';
    header('Location: /login?redirect=/payment?order_id=' . urlencode($orderId));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Tick'n Go</title>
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
            
            <div style="text-align: center; margin-bottom: 32px;">
                <h1 style="font-size: 2rem; margin-bottom: 8px;">Complete Your Payment</h1>
                <p class="text-muted">Secure your tickets now!</p>
            </div>

            <div id="paymentContainer">
                <div class="loading">
                    <div class="spinner"></div>
                </div>
            </div>
        </div>
    </main>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/orders.js"></script>
</body>
</html>


