<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Auth.php';

if (!Auth::isLoggedIn()) {
    header('Location: /login');
    exit;
}

$user = Auth::getUser();

if ($user['role'] !== 'eo') {
    header('Location: /dashboard');
    exit;
}

// Check if approved, redirect to EO dashboard
if (isset($user['verification_status']) && $user['verification_status'] === 'approved') {
    header('Location: /eo');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Verification Pending - Tick'n Go</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-container" style="max-width: 600px;">
            <div class="auth-header">
                <a href="/" class="logo">Tick'n Go</a>
                <h2 style="margin-top: 24px;">Event Organizer Verification</h2>
            </div>

            <div class="card" style="margin-top: 32px;">
                <div class="card-body" style="text-align: center; padding: 48px 32px;">
                    <?php if (isset($user['verification_status']) && $user['verification_status'] === 'rejected'): ?>
                        <!-- Rejected Status -->
                        <div style="font-size: 64px; color: #dc2626; margin-bottom: 24px;">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <h3 style="color: #dc2626; margin-bottom: 16px;">Application Rejected</h3>
                        <p class="text-muted" style="margin-bottom: 24px;">
                            Unfortunately, your Event Organizer application has been rejected by our admin team.
                            Please contact support for more information.
                        </p>
                        <a href="mailto:papijahat@gmail.com" class="btn btn-primary">
                            <i class="fas fa-envelope"></i> Contact Support
                        </a>
                    <?php else: ?>
                        <!-- Pending Status -->
                        <div style="font-size: 64px; color: #f59e0b; margin-bottom: 24px;">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3 style="color: #f59e0b; margin-bottom: 16px;">Verification Pending</h3>
                        <p class="text-muted" style="margin-bottom: 24px;">
                            Thank you for registering as an Event Organizer!<br>
                            Your account is currently under review by our admin team.
                        </p>
                        <div class="alert alert-info" style="text-align: left; margin-bottom: 24px;">
                            <strong><i class="fas fa-info-circle"></i> What happens next?</strong>
                            <ul style="margin-top: 12px; margin-left: 20px;">
                                <li>Our admin team will review your submitted documents</li>
                                <li>You'll receive an email notification once your account is approved</li>
                                <li>After approval, you can create and manage events</li>
                                <li>Verification typically takes 1-3 business days</li>
                            </ul>
                        </div>
                        <p class="text-muted" style="font-size: 0.9rem;">
                            Need assistance? Email us at 
                            <a href="mailto:papijahat@gmail.com" style="color: var(--primary-color);">papijahat@gmail.com</a>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div style="text-align: center; margin-top: 24px;">
                <button onclick="location.reload()" class="btn btn-secondary" style="margin-right: 8px;">
                    <i class="fas fa-sync-alt"></i> Refresh Status
                </button>
                <a href="#" onclick="confirmLogout(); return false;" class="btn btn-ghost">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>

            <div class="card" style="margin-top: 32px; background: var(--bg-tertiary);">
                <div class="card-body" style="padding: 24px;">
                    <h4 style="margin-bottom: 16px;">Account Details</h4>
                    <div style="display: grid; gap: 12px;">
                        <div>
                            <span class="text-muted">Name:</span>
                            <strong style="margin-left: 8px;"><?php echo htmlspecialchars($user['full_name']); ?></strong>
                        </div>
                        <div>
                            <span class="text-muted">Email:</span>
                            <strong style="margin-left: 8px;"><?php echo htmlspecialchars($user['email']); ?></strong>
                        </div>
                        <div>
                            <span class="text-muted">Status:</span>
                            <span class="badge <?php echo ($user['verification_status'] ?? 'pending') === 'rejected' ? 'badge-rejected' : 'badge-pending'; ?>" style="margin-left: 8px;">
                                <?php echo strtoupper($user['verification_status'] ?? 'PENDING'); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
</body>
</html>