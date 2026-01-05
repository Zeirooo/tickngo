<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Auth.php';

if (!Auth::isLoggedIn()) {
    header('Location: /login?redirect=/admin');
    exit;
}

$user = Auth::getUser();

if ($user['role'] !== 'admin') {
    header('Location: /dashboard');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Tick'n Go</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <a href="/" class="sidebar-logo">Tick'n Go</a>
            
            <ul class="sidebar-nav">
                <li>
                    <a href="#" class="active" data-section="dashboard">
                        <i class="fas fa-chart-line"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="#" data-section="events">
                        <i class="fas fa-calendar"></i>
                        <span>Events</span>
                    </a>
                </li>
                <li>
                    <a href="#" data-section="orders">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                </li>
                <li>
                    <a href="#" data-section="users">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li>
                    <a href="#" data-section="eoApprovals">
                        <i class="fas fa-user-check"></i>
                        <span>EO Approvals</span>
                    </a>
                </li>
                <li>
                    <a href="/">
                        <i class="fas fa-globe"></i>
                        <span>View Site</span>
                    </a>
                </li>
                <li>
                    <a href="#" onclick="confirmLogout(); return false;">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>

            <div style="position: absolute; bottom: 24px; left: 24px; right: 24px;">
                <div style="padding: 16px; background: var(--bg-tertiary); border-radius: var(--radius-md);">
                    <div class="badge badge-paid" style="margin-bottom: 8px;">Admin</div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($user['full_name']); ?></div>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <div class="alert-container"></div>

            <!-- Dashboard Section -->
            <section id="dashboardSection" class="dashboard-section">
                <div style="margin-bottom: 32px;">
                    <h1 style="font-size: 2rem; margin-bottom: 8px;">Dashboard</h1>
                    <p class="text-muted">Platform overview and statistics.</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card clickable" role="button" tabindex="0" data-nav="events:all" title="Open Events (All)">
                        <div class="icon"><i class="fas fa-calendar"></i></div>
                        <div id="totalEvents" class="value">-</div>
                        <div class="label">Total Events</div>
                    </div>

                    <div class="stat-card clickable" role="button" tabindex="0" data-nav="events:pending" title="Open Events (Pending)">
                        <div class="icon" style="background: rgba(245, 158, 11, 0.1);"><i class="fas fa-clock" style="color: var(--warning);"></i></div>
                        <div id="pendingEvents" class="value">-</div>
                        <div class="label">Pending Approval</div>
                    </div>

                    <div class="stat-card clickable" role="button" tabindex="0" data-nav="users" title="Open Users">
                        <div class="icon"><i class="fas fa-users"></i></div>
                        <div id="totalUsers" class="value">-</div>
                        <div class="label">Total Users</div>
                    </div>

                    <div class="stat-card clickable" role="button" tabindex="0" data-nav="orders:" title="Open Orders (All)">
                        <div class="icon"><i class="fas fa-shopping-cart"></i></div>
                        <div id="totalOrders" class="value">-</div>
                        <div class="label">Total Orders</div>
                    </div>

                    <div class="stat-card clickable" role="button" tabindex="0" data-nav="revenue" title="View Revenue by Event">
                        <div class="icon" style="background: rgba(34, 197, 94, 0.1);"><i class="fas fa-money-bill-wave" style="color: var(--success);"></i></div>
                        <div id="totalRevenue" class="value">-</div>
                        <div class="label">Total Revenue</div>
                    </div>

                    <div class="stat-card clickable" role="button" tabindex="0" data-nav="orders:PAID" title="Open Orders (Paid)">
                        <div class="icon" style="background: rgba(34, 197, 94, 0.1);"><i class="fas fa-check-circle" style="color: var(--success);"></i></div>
                        <div id="paidOrders" class="value">-</div>
                        <div class="label">Paid Orders</div>
                    </div>

                    <div class="stat-card clickable" role="button" tabindex="0" data-nav="orders:PENDING" title="Open Orders (Pending)">
                        <div class="icon" style="background: rgba(245, 158, 11, 0.1);"><i class="fas fa-hourglass-half" style="color: var(--warning);"></i></div>
                        <div id="pendingOrders" class="value">-</div>
                        <div class="label">Pending Orders</div>
                    </div>

                    <div class="stat-card clickable" role="button" tabindex="0" data-nav="orders:EXPIRED" title="Open Orders (Expired)">
                        <div class="icon" style="background: rgba(239, 68, 68, 0.1);"><i class="fas fa-times-circle" style="color: var(--error);"></i></div>
                        <div id="expiredOrders" class="value">-</div>
                        <div class="label">Expired Orders</div>
                    </div>
                </div>
            </section>

            <!-- Events Section -->
            <section id="eventsSection" class="dashboard-section hidden">
                <div class="admin-section-header">
                    <div>
                        <h1 class="admin-section-title">Event Management</h1>
                        <p class="text-muted">Approve/reject pending events and remove inappropriate content.</p>
                    </div>

                    <!-- NEW: quick filter -->
                    <div class="admin-section-actions">
                        <div class="segmented">
                            <button id="adminEventsFilterAll"
                                    type="button"
                                    class="segmented-btn active"
                                    onclick="setAdminEventsFilter('all')">All</button>
                            <button id="adminEventsFilterPending"
                                    type="button"
                                    class="segmented-btn"
                                    onclick="setAdminEventsFilter('pending')">Pending</button>
                        </div>
                    </div>
                </div>

                <div id="adminEvents">
                    <div class="loading"><div class="spinner"></div></div>
                </div>
            </section>

            <!-- Orders Section -->
            <section id="ordersSection" class="dashboard-section hidden">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
                    <div>
                        <h1 style="font-size: 2rem; margin-bottom: 8px;">Order Overview</h1>
                        <p class="text-muted">View and filter all orders.</p>
                    </div>
                    <select id="orderStatusFilter" class="form-input form-select" style="width: auto;" onchange="filterOrders()">
                        <option value="">All Status</option>
                        <option value="PENDING">Pending</option>
                        <option value="PAID">Paid</option>
                        <option value="EXPIRED">Expired</option>
                        <option value="CANCELLED">Cancelled</option>
                    </select>
                </div>

                <div id="adminOrders">
                    <div class="loading"><div class="spinner"></div></div>
                </div>
            </section>

            <!-- Users Section (Issue #10: No role column) -->
            <section id="usersSection" class="dashboard-section hidden">
                <div style="margin-bottom: 32px;">
                    <h1 style="font-size: 2rem; margin-bottom: 8px;">User Overview</h1>
                    <p class="text-muted">View registered users and their order statistics.</p>
                </div>

                <div id="adminUsers">
                    <div class="loading"><div class="spinner"></div></div>
                </div>
            </section>

            <!-- NEW: EO Approvals Section -->
            <section id="eoApprovalsSection" class="dashboard-section hidden">
                <div style="margin-bottom: 32px;">
                    <h1 style="font-size: 2rem; margin-bottom: 8px;">EO Approvals</h1>
                    <p class="text-muted">Review EO KTP/Profile documents and approve or reject.</p>
                </div>

                <div id="adminEOPending">
                    <div class="loading"><div class="spinner"></div></div>
                </div>
            </section>
        </main>
    </div>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/admin.js"></script>
</body>
</html>
