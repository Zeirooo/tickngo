<?php
require_once __DIR__ . '/../config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found - Tick'n Go</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-container" style="text-align: center;">
            <div style="font-size: 6rem; color: var(--accent-purple); margin-bottom: 24px;">
                <i class="fas fa-ticket-alt"></i>
            </div>
            <h1 style="font-size: 4rem; margin-bottom: 16px;">404</h1>
            <h2 style="margin-bottom: 24px;">Page Not Found</h2>
            <p class="text-muted" style="margin-bottom: 32px;">Oops! The page you're looking for doesn't exist or has been moved.</p>
            <div style="display: flex; gap: 16px; justify-content: center;">
                <a href="/" class="btn btn-primary">
                    <i class="fas fa-home"></i> Back to Home
                </a>
                <a href="javascript:history.back()" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Go Back
                </a>
            </div>
        </div>
    </div>
</body>
</html>
