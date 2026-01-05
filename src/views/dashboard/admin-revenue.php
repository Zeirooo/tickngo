<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Auth.php';

if (!Auth::isLoggedIn()) {
    header('Location: /login?redirect=/admin-revenue');
    exit;
}

$user = Auth::getUser();
if (($user['role'] ?? '') !== 'admin') {
    header('Location: /dashboard');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revenue by Event - Tick'n Go</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="dashboard">
    <aside class="sidebar">
        <a href="/" class="sidebar-logo">Tick'n Go</a>

        <ul class="sidebar-nav">
            <li><a href="/admin"><i class="fas fa-chart-line"></i><span>Back to Admin</span></a></li>
            <li><a href="#" class="active"><i class="fas fa-money-bill-wave"></i><span>Revenue</span></a></li>
            <li><a href="/" ><i class="fas fa-globe"></i><span>View Site</span></a></li>
            <li><a href="#" onclick="confirmLogout(); return false;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
        </ul>

        <div style="position: absolute; bottom: 24px; left: 24px; right: 24px;">
            <div style="padding: 16px; background: var(--bg-tertiary); border-radius: var(--radius-md);">
                <div class="badge badge-paid" style="margin-bottom: 8px;">Admin</div>
                <div style="font-weight: 600;"><?php echo htmlspecialchars($user['full_name']); ?></div>
            </div>
        </div>
    </aside>

    <main class="main-content">
        <div style="margin-bottom: 20px;">
            <h1 style="font-size: 2rem; margin-bottom: 8px;">Revenue by Event</h1>
            <p class="text-muted">Paid orders aggregated per event.</p>
        </div>

        <div class="alert-container"></div>

        <div id="adminRevenueByEvent">
            <div class="loading"><div class="spinner"></div></div>
        </div>
    </main>
</div>

<script src="/assets/js/app.js"></script>
<script src="/assets/js/admin-revenue.js"></script>
</body>
</html>
