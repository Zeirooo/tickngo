<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Auth.php';
require_once __DIR__ . '/../../models/PaymentMethod.php';

if (!Auth::isLoggedIn()) {
    header('Location: /login?redirect=/dashboard');
    exit;
}

$user = Auth::getUser();

if ($user['role'] === 'admin') {
    header('Location: /admin');
    exit;
}
if ($user['role'] === 'eo') {
    header('Location: /eo');
    exit;
}

// Get payment method
$paymentMethodModel = new PaymentMethod();
$paymentMethod = $paymentMethodModel->getByUserId($user['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - Tick'n Go</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <a href="/" class="sidebar-logo">Tick'n Go</a>
            
            <ul class="sidebar-nav">
                <li>
                    <a href="/dashboard" class="active">
                        <i class="fas fa-ticket-alt"></i>
                        <span>My Tickets</span>
                    </a>
                </li>
                <li>
                    <a href="/">
                        <i class="fas fa-calendar"></i>
                        <span>Browse Events</span>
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
                    <div style="font-weight: 600; margin-bottom: 4px;"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <div class="text-muted" style="font-size: 0.85rem;"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <div style="margin-bottom: 32px;">
                <h1 style="font-size: 2rem; margin-bottom: 8px;">My Dashboard</h1>
                <p class="text-muted">Manage your tickets and payment methods.</p>
            </div>

            <div class="alert-container"></div>

            <!-- Stats Cards (Issue #6) -->
            <div class="stats-grid" style="margin-bottom: 32px;">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-shopping-cart"></i></div>
                    <div id="userStatTotalOrders" class="value">-</div>
                    <div class="label">Total Orders</div>
                </div>
                <div class="stat-card">
                    <div class="icon" style="background: rgba(34, 197, 94, 0.1);"><i class="fas fa-check-circle" style="color: var(--success);"></i></div>
                    <div id="userStatPaidOrders" class="value">-</div>
                    <div class="label">Paid Orders</div>
                </div>
                <div class="stat-card">
                    <div class="icon" style="background: rgba(245, 158, 11, 0.1);"><i class="fas fa-clock" style="color: var(--warning);"></i></div>
                    <div id="userStatPendingOrders" class="value">-</div>
                    <div class="label">Pending Orders</div>
                </div>
            </div>

            <!-- Payment Method Section (Issue #3) -->
            <div class="card" style="margin-bottom: 32px;" id="paymentMethodSection">
                <div class="card-body">
                    <h3 style="margin-bottom: 16px;"><i class="fas fa-credit-card"></i> Payment Method</h3>
                    
                    <?php if ($paymentMethod): ?>
                    <div class="payment-card-display" style="display: flex; align-items: center; justify-content: space-between; padding: 16px; background: var(--bg-tertiary); border-radius: var(--radius-md);">
                        <div style="display: flex; align-items: center; gap: 16px;">
                            <div style="width: 50px; height: 32px; background: linear-gradient(135deg, #1a237e, #0d47a1); border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                <i class="fab fa-cc-visa" style="color: white; font-size: 1.5rem;"></i>
                            </div>
                            <div>
                                <div style="font-weight: 600;"><?php echo htmlspecialchars($paymentMethod['card_number_masked']); ?></div>
                                <div class="text-muted" style="font-size: 0.85rem;"><?php echo htmlspecialchars($paymentMethod['cardholder_name']); ?> • Expires <?php echo htmlspecialchars($paymentMethod['expiry_date']); ?></div>
                            </div>
                        </div>
                        <button class="btn btn-ghost btn-sm" onclick="deletePaymentMethod(<?php echo $paymentMethod['id']; ?>)" style="color: var(--error);">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-warning" style="margin-bottom: 16px;">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>Please add a payment method to purchase tickets.</span>
                    </div>
                    <form id="paymentMethodForm" onsubmit="savePaymentMethod(event)">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div class="form-group" style="grid-column: 1/-1;">
                                <label class="form-label">Card Number</label>
                                <input type="text" name="card_number" class="form-input" placeholder="1234 5678 9012 3456" maxlength="19" oninput="formatCardNumber(this)" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Cardholder Name</label>
                                <input type="text" name="cardholder_name" class="form-input" placeholder="JOHN DOE" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Expiry Date</label>
                                <input type="text" name="expiry_date" class="form-input" placeholder="MM/YY" maxlength="5" oninput="formatExpiry(this)" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" style="margin-top: 16px;">
                            <i class="fas fa-save"></i> Save Card
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Orders Section -->
            <h3 style="margin-bottom: 16px;"><i class="fas fa-ticket-alt"></i> My Tickets</h3>
            <div id="userOrders">
                <div class="loading">
                    <div class="spinner"></div>
                </div>
            </div>
        </main>
    </div>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/orders.js"></script>
</body>
</html>
