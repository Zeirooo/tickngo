<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Auth.php';

// Redirect if already logged in
Auth::startSession();
if (Auth::isLoggedIn()) {
    $user = Auth::getUser();
    if ($user['role'] === 'admin') {
        header('Location: /admin');
    } elseif ($user['role'] === 'eo') {
        header('Location: /eo');
    } else {
        header('Location: /dashboard');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Tick'n Go</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-header">
                <a href="/" class="logo">Tick'n Go</a>
                <p>Welcome back! Login to access your tickets.</p>
            </div>

            <div class="auth-form">
                <div id="loginError" class="alert alert-error hidden"></div>
                
                <form id="loginForm">
                    <div class="form-group">
                        <label class="form-label" for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-input" placeholder="Enter your email" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-input" placeholder="Enter your password" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>

                <div class="auth-footer">
                    <p>Don't have an account? <a href="/register">Register here</a></p>
                </div>
            </div>

            <div style="text-align: center; margin-top: 24px;">
                <a href="/" class="btn btn-ghost">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/auth.js"></script>
</body>
</html>
