<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Auth.php';

if (!Auth::isLoggedIn()) {
    header('Location: /login');
    exit;
}

$orderId = $_GET['order_id'] ?? null;
if (!$orderId) {
    header('Location: /dashboard');
    exit;
}

$user = Auth::getUser();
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
    <nav class="navbar">
        <div class="container">
            <a href="/" class="logo">Tick'n Go</a>
            <div class="nav-auth">
                <span class="text-muted">Hi, <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?></span>
            </div>
        </div>
    </nav>

    <main style="padding-top: 100px; min-height: 100vh;">
        <div class="container">
            <div class="alert-container"></div>
            
            <div id="paymentContainer" style="max-width: 600px; margin: 0 auto;">
                <div class="loading">
                    <div class="spinner"></div>
                </div>
            </div>
        </div>
    </main>

    <script src="/assets/js/app.js"></script>
    <script>
        const orderId = '<?php echo htmlspecialchars($orderId); ?>';
        let countdownInterval;
        
        document.addEventListener('DOMContentLoaded', () => {
            loadOrderDetails();
        });
        
        async function loadOrderDetails() {
            const container = document.getElementById('paymentContainer');
            
            try {
                const response = await apiFetch(`/orders/${orderId}`);
                const order = response.data;
                
                if (!order) {
                    throw new Error('Order not found');
                }
                
                if (order.status === 'PAID') {
                    container.innerHTML = createPaidHTML(order);
                    return;
                }
                
                if (order.status !== 'PENDING') {
                    container.innerHTML = createExpiredHTML(order);
                    return;
                }
                
                container.innerHTML = createPaymentHTML(order);
                
                // Start countdown
                const remaining = order.remaining_seconds || 0;
                if (remaining > 0) {
                    countdownInterval = startCountdown('countdown', remaining, () => {
                        showAlert('Order expired. Please try again.', 'error');
                        setTimeout(() => window.location.href = '/dashboard', 2000);
                    });
                }
            } catch (error) {
                container.innerHTML = `
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>${error.message}</span>
                    </div>
                    <a href="/dashboard" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                `;
            }
        }
        
        function createPaymentHTML(order) {
            return `
                <div class="card">
                    <div class="card-body" style="text-align: center;">
                        <div style="width: 80px; height: 80px; background: rgba(245, 158, 11, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                            <i class="fas fa-hourglass-half" style="font-size: 2rem; color: var(--warning);"></i>
                        </div>
                        
                        <h2 style="margin-bottom: 8px;">Complete Your Payment</h2>
                        <p class="text-muted" style="margin-bottom: 24px;">Please complete payment within the time limit.</p>
                        
                        <div style="background: var(--bg-tertiary); padding: 24px; border-radius: var(--radius-md); margin-bottom: 24px;">
                            <div style="font-size: 3rem; font-weight: 700; color: var(--warning);" id="countdown">10:00</div>
                            <div class="text-muted">Time Remaining</div>
                        </div>
                        
                        <div style="text-align: left; margin-bottom: 24px;">
                            <div class="summary-row">
                                <span>Event</span>
                                <span style="font-weight: 600;">${escapeHtml(order.event_title)}</span>
                            </div>
                            <div class="summary-row">
                                <span>Ticket</span>
                                <span>${escapeHtml(order.ticket_name)} x${order.quantity}</span>
                            </div>
                            <div class="summary-row total">
                                <span>Total Amount</span>
                                <span class="value">${formatCurrency(order.total_amount)}</span>
                            </div>
                        </div>
                        
                        <p class="text-muted" style="font-size: 0.85rem; margin-bottom: 24px;">
                            <i class="fas fa-info-circle"></i>
                            This is a simulated payment. Click the button below to confirm.
                        </p>
                        
                        <button id="confirmPaymentBtn" class="btn btn-primary btn-block btn-lg" onclick="confirmPayment()">
                            <i class="fas fa-check-circle"></i> Confirm Payment
                        </button>
                        
                        <button class="btn btn-ghost btn-block" onclick="cancelPayment()" style="margin-top: 12px;">
                            <i class="fas fa-times"></i> Cancel Order
                        </button>
                    </div>
                </div>
            `;
        }
        
        function createPaidHTML(order) {
            return `
                <div class="card">
                    <div class="card-body" style="text-align: center;">
                        <div style="width: 80px; height: 80px; background: rgba(34, 197, 94, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                            <i class="fas fa-check-circle" style="font-size: 2rem; color: var(--success);"></i>
                        </div>
                        
                        <h2 style="margin-bottom: 8px;">Payment Successful!</h2>
                        <p class="text-muted" style="margin-bottom: 24px;">Your ticket has been confirmed.</p>
                        
                        <div style="text-align: left; margin-bottom: 24px;">
                            <div class="summary-row">
                                <span>Event</span>
                                <span style="font-weight: 600;">${escapeHtml(order.event_title)}</span>
                            </div>
                            <div class="summary-row">
                                <span>Ticket</span>
                                <span>${escapeHtml(order.ticket_name)} x${order.quantity}</span>
                            </div>
                            <div class="summary-row">
                                <span>Status</span>
                                <span class="badge badge-paid"><i class="fas fa-check-circle"></i> PAID</span>
                            </div>
                        </div>
                        
                        <a href="/ticket?order_id=${order.id}" class="btn btn-primary btn-block btn-lg">
                            <i class="fas fa-qrcode"></i> View Your Ticket
                        </a>
                        
                        <a href="/dashboard" class="btn btn-ghost btn-block" style="margin-top: 12px;">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
            `;
        }
        
        function createExpiredHTML(order) {
            return `
                <div class="card">
                    <div class="card-body" style="text-align: center;">
                        <div style="width: 80px; height: 80px; background: rgba(239, 68, 68, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                            <i class="fas fa-times-circle" style="font-size: 2rem; color: var(--error);"></i>
                        </div>
                        
                        <h2 style="margin-bottom: 8px;">Order ${order.status}</h2>
                        <p class="text-muted" style="margin-bottom: 24px;">This order is no longer valid.</p>
                        
                        <a href="/" class="btn btn-primary btn-block">
                            <i class="fas fa-search"></i> Browse Events
                        </a>
                        
                        <a href="/dashboard" class="btn btn-ghost btn-block" style="margin-top: 12px;">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
            `;
        }
        
        async function confirmPayment() {
            const btn = document.getElementById('confirmPaymentBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:2px;"></span> Processing...';
            
            try {
                const response = await apiFetch(`/payment/confirm/${orderId}`, { method: 'POST' });
                
                if (countdownInterval) {
                    clearInterval(countdownInterval);
                }
                
                // Show success notification (Issue #6)
                showNotification('Payment Successful! Your ticket is ready.', 'success');
                
                // Reload to show success state
                setTimeout(() => loadOrderDetails(), 500);
            } catch (error) {
                showAlert(error.message, 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle"></i> Confirm Payment';
            }
        }
        
        async function cancelPayment() {
            if (!confirm('Are you sure you want to cancel this order?')) {
                return;
            }
            
            try {
                await apiFetch(`/orders/${orderId}/cancel`, { method: 'POST' });
                
                if (countdownInterval) {
                    clearInterval(countdownInterval);
                }
                
                showNotification('Order cancelled', 'success');
                setTimeout(() => window.location.href = '/dashboard', 1000);
            } catch (error) {
                showAlert(error.message, 'error');
            }
        }
    </script>
</body>
</html>