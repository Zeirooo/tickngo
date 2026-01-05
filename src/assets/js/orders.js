/**
 * Tick'n Go - Orders JavaScript v3.0 (with stats)
 */

document.addEventListener('DOMContentLoaded', () => {
    const userOrders = document.getElementById('userOrders');
    if (userOrders) {
        loadUserStats();
        loadUserOrders();

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('tab') === 'payment') {
            showPaymentMethodSection();
        }
    }

    // NEW: Payment page
    const paymentContainer = document.getElementById('paymentContainer');
    if (paymentContainer) {
        const orderId = new URLSearchParams(window.location.search).get('order_id');
        if (orderId) loadOrderForPayment(orderId);
        else paymentContainer.innerHTML = `<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><span>Missing order_id.</span></div>`;
    }

    // NEW: Ticket page
    const ticketContainer = document.getElementById('ticketContainer');
    if (ticketContainer) {
        const orderId = new URLSearchParams(window.location.search).get('order_id') || getOrderIdFromUrl();
        if (orderId) loadTicket(orderId);
        else ticketContainer.innerHTML = `<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><span>Missing order_id.</span></div>`;
    }
});

// NEW: supports /ticket/{id} or /ticket?order_id=...
function getOrderIdFromUrl() {
    const pathParts = window.location.pathname.split('/').filter(Boolean);
    const last = pathParts[pathParts.length - 1];
    if (last && last !== 'ticket' && last !== 'payment') return last;
    return null;
}

/**
 * Load user statistics (Issue #6)
 */
async function loadUserStats() {
    try {
        const response = await apiFetch('/user/stats');
        const stats = response.data;
        
        const totalEl = document.getElementById('userStatTotalOrders');
        const paidEl = document.getElementById('userStatPaidOrders');
        const pendingEl = document.getElementById('userStatPendingOrders');
        
        if (totalEl) totalEl.textContent = stats.total_orders || 0;
        if (paidEl) paidEl.textContent = stats.paid_count || 0;
        if (pendingEl) pendingEl.textContent = stats.pending_count || 0;
    } catch (error) {
        console.error('Failed to load stats:', error);
    }
}

/**
 * Load user's orders
 */
async function loadUserOrders() {
    const container = document.getElementById('userOrders');
    showLoading(container);

    try {
        const response = await apiFetch('/orders');
        const orders = response.data || [];

        if (orders.length === 0) {
            container.innerHTML = `
                <div class="empty-state" style="text-align: center; padding: 60px;">
                    <div style="font-size: 4rem; margin-bottom: 24px;"><i class="fas fa-ticket-alt" style="color: var(--text-muted);"></i></div>
                    <h3 style="margin-bottom: 12px;">No tickets yet</h3>
                    <p class="text-muted" style="margin-bottom: 24px;">Browse events and get your first ticket!</p>
                    <a href="/" class="btn btn-primary">
                        <i class="fas fa-search"></i> Browse Events
                    </a>
                </div>
            `;
            return;
        }

        container.innerHTML = `
            <div class="orders-list">
                ${orders.map(order => createOrderCard(order)).join('')}
            </div>
        `;
    } catch (error) {
        container.innerHTML = `
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>Failed to load orders. Please try again.</span>
            </div>
        `;
    }
}

/**
 * Create order card HTML
 */
function createOrderCard(order) {
    const isPending = order.status === 'PENDING';
    const isPaid = order.status === 'PAID';
    const isExpired = order.status === 'EXPIRED' || order.status === 'CANCELLED';

    let statusClass = '';
    if (isPending) statusClass = 'order-pending';
    else if (isPaid) statusClass = 'order-paid';
    else statusClass = 'order-expired';

    return `
        <div class="order-card ${statusClass}">
            <div class="order-card-header">
                <div class="order-event">
                    <img src="${escapeHtml(order.banner_image || 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=100')}" 
                         alt="" class="order-event-img">
                    <div class="order-event-info">
                        <h4>${escapeHtml(order.event_title)}</h4>
                        <div class="text-muted" style="font-size: 0.85rem;">
                            <i class="fas fa-calendar"></i> ${formatDate(order.event_date, { weekday: undefined })}
                        </div>
                        <div class="text-muted" style="font-size: 0.85rem;">
                            <i class="fas fa-map-marker-alt"></i> ${escapeHtml(order.venue)}
                        </div>
                    </div>
                </div>
                <div class="order-status">
                    ${getStatusBadge(order.status)}
                </div>
            </div>
            
            <div class="order-card-body">
                <div class="order-details">
                    <div class="detail-item">
                        <span class="label">Ticket</span>
                        <span class="value">${escapeHtml(order.ticket_name)} x${order.quantity}</span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Total</span>
                        <span class="value" style="font-weight: 700; color: var(--accent-cyan);">${formatCurrency(order.total_amount)}</span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Order ID</span>
                        <span class="value" style="font-family: monospace; font-size: 0.8rem;">${order.id.substring(0, 8)}...</span>
                    </div>
                </div>
                
                <div class="order-actions">
                    ${isPending ? `
                        <a href="/payment?order_id=${order.id}" class="btn btn-primary btn-sm">
                            <i class="fas fa-credit-card"></i> Complete Payment
                        </a>
                        <button class="btn btn-ghost btn-sm" onclick="cancelOrder('${order.id}', ${order.event_id || 'null'})">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    ` : ''}
                    ${isPaid ? `
                        <a href="/ticket?order_id=${order.id}" class="btn btn-primary btn-sm">
                            <i class="fas fa-qrcode"></i> View Ticket
                        </a>
                    ` : ''}
                    ${isExpired ? `
                        <span class="text-muted" style="font-size: 0.85rem;">This order has ${order.status.toLowerCase()}</span>
                    ` : ''}
                </div>
            </div>
        </div>
    `;
}

/**
 * Cancel order
 * - If called from payment page (or eventId provided), stop timer and redirect back to event detail.
 */
async function cancelOrder(orderId, eventId = null) {
    if (!confirm('Are you sure you want to cancel this order?')) return;

    try {
        await apiFetch(`/orders/${orderId}/cancel`, { method: 'POST' });

        // NEW: stop payment countdown if running
        if (paymentCountdownInterval) {
            clearInterval(paymentCountdownInterval);
            paymentCountdownInterval = null;
        }

        // If we know the event, go back to event page (payment UX)
        if (eventId) {
            window.location.href = `/event/${encodeURIComponent(eventId)}`;
            return;
        }

        // fallback: original dashboard behavior
        showNotification('Order cancelled successfully', 'success');
        loadUserStats();
        loadUserOrders();
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

/**
 * Show payment method section
 */
function showPaymentMethodSection() {
    const paymentSection = document.getElementById('paymentMethodSection');
    if (paymentSection) {
        paymentSection.classList.remove('hidden');
        paymentSection.scrollIntoView({ behavior: 'smooth' });
    }
}

/**
 * Load payment method
 */
async function loadPaymentMethod() {
    try {
        const response = await apiFetch('/user/payment-method');
        return response.data;
    } catch (error) {
        return null;
    }
}

/**
 * Save payment method
 */
async function savePaymentMethod(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    
    const data = {
        card_number: form.card_number.value.replace(/\s/g, ''),
        cardholder_name: form.cardholder_name.value.trim(),
        expiry_date: form.expiry_date.value.trim(),
        card_type: 'VISA'
    };
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner" style="width:16px;height:16px;border-width:2px;"></span> Saving...';
    
    try {
        await apiFetch('/user/payment-method', {
            method: 'POST',
            body: JSON.stringify(data)
        });
        
        showNotification('Payment method saved successfully!', 'success');
        form.reset();
        
        // Refresh payment method display
        setTimeout(() => {
            window.location.reload();
        }, 1000);
    } catch (error) {
        showAlert(error.message, 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save"></i> Save Card';
    }
}

/**
 * Delete payment method
 */
async function deletePaymentMethod(id) {
    if (!confirm('Are you sure you want to remove this payment method?')) {
        return;
    }
    
    try {
        await apiFetch(`/user/payment-method/${id}`, { method: 'DELETE' });
        showNotification('Payment method removed', 'success');
        setTimeout(() => window.location.reload(), 500);
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

/**
 * Format card input
 */
function formatCardNumber(input) {
    let value = input.value.replace(/\D/g, '');
    value = value.replace(/(\d{4})/g, '$1 ').trim();
    input.value = value.substring(0, 19);
}

function formatExpiry(input) {
    let value = input.value.replace(/\D/g, '');
    if (value.length >= 2) {
        value = value.substring(0, 2) + '/' + value.substring(2, 4);
    }
    input.value = value;
}

/**
 * Load order for payment page
 */
let paymentCountdownInterval = null; // NEW

async function loadOrderForPayment(orderId) {
    const container = document.getElementById('paymentContainer');
    showLoading(container);

    try {
        const response = await apiFetch(`/orders/${orderId}`);
        const order = response.data;

        if (order.status !== 'PENDING') {
            if (order.status === 'PAID') {
                window.location.href = `/ticket?order_id=${encodeURIComponent(orderId)}`;
                return;
            }
            container.innerHTML = `
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>This order is ${escapeHtml(order.status)} and can’t be paid.</span>
                </div>
                <a href="/dashboard" class="btn btn-secondary">Back to Dashboard</a>
            `;
            return;
        }

        container.innerHTML = createPaymentPageHTML(order);

        if (order.remaining_seconds > 0) {
            // NEW: store interval so cancel can stop it
            paymentCountdownInterval = startCountdown('paymentTimer', order.remaining_seconds, () => {
                showAlert('Payment time expired. Please create a new order.', 'error');
                setTimeout(() => (window.location.href = '/dashboard'), 1200);
            });
        }
    } catch (error) {
        container.innerHTML = `
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>${escapeHtml(error.message || 'Failed to load order.')}</span>
            </div>
            <a href="/dashboard" class="btn btn-secondary">Back to Dashboard</a>
        `;
    }
}

function createPaymentPageHTML(order) {
    // NEW: fallback compute if backend fields are missing
    const unit = Number(order.base_price || order.ticket_price || 0);
    const qty = Number(order.quantity || 0);

    const platformFee = (order.platform_fee !== undefined && order.platform_fee !== null)
        ? Number(order.platform_fee)
        : (unit * 0.06) * qty;

    const taxAmount = (order.tax_amount !== undefined && order.tax_amount !== null)
        ? Number(order.tax_amount)
        : ((unit + (unit * 0.06)) * 0.11) * qty;

    const subtotal = unit * qty;

    return `
        <div style="max-width: 640px; margin: 0 auto;">
            <div class="order-summary">
                <div class="timer">
                    <div class="timer-label">Complete payment within</div>
                    <div id="paymentTimer" class="timer-value">--:--</div>
                </div>

                <h3 style="margin-bottom: 18px;">Order Summary</h3>

                <div style="display:flex; gap:16px; margin-bottom:20px; padding-bottom:20px; border-bottom:1px solid var(--border-color);">
                    <img src="${escapeHtml(order.banner_image || '')}"
                         alt=""
                         style="width:110px;height:76px;object-fit:cover;border-radius:8px;background:var(--bg-tertiary);">
                    <div>
                        <h4 style="margin-bottom:6px;">${escapeHtml(order.event_title)}</h4>
                        <div class="text-muted" style="font-size:0.9rem;">${formatDate(order.event_date)}</div>
                        <div class="text-muted" style="font-size:0.9rem;"><i class="fas fa-map-marker-alt"></i> ${escapeHtml(order.venue)}</div>
                    </div>
                </div>

                <div class="summary-row"><span>Ticket</span><span>${escapeHtml(order.ticket_name)}</span></div>
                <div class="summary-row"><span>Quantity</span><span>${order.quantity}x</span></div>
                <div class="summary-row"><span>Price</span><span>${formatCurrency(order.ticket_price)}</span></div>

                <!-- NEW: breakdown -->
                <div class="summary-row"><span>Subtotal</span><span>${formatCurrency(subtotal)}</span></div>
                <div class="summary-row"><span>Platform Fee (6%)</span><span>${formatCurrency(platformFee)}</span></div>
                <div class="summary-row"><span>Tax (11%)</span><span>${formatCurrency(taxAmount)}</span></div>

                <div class="summary-row total"><span>Total</span><span class="value">${formatCurrency(order.total_amount)}</span></div>

                <button id="confirmPaymentBtn"
                        class="btn btn-primary btn-block btn-lg"
                        style="margin-top:22px;"
                        onclick="confirmPayment('${order.id}')">
                    <i class="fas fa-credit-card"></i> Confirm Payment
                </button>

                <button class="btn btn-ghost btn-block" style="margin-top:10px;" onclick="cancelOrder('${order.id}', ${order.event_id || 'null'})">
                    Cancel Order
                </button>
            </div>
        </div>
    `;
}

/**
 * Confirm payment for payment page
 */
async function confirmPayment(orderId) {
    const btn = document.getElementById('confirmPaymentBtn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:2px;"></span> Processing...';
    }

    try {
        await apiFetch(`/payment/confirm/${orderId}`, { method: 'POST' });
        showNotification('Payment successful. Redirecting to ticket...', 'success');
        setTimeout(() => {
            window.location.href = `/ticket?order_id=${encodeURIComponent(orderId)}`;
        }, 700);
    } catch (error) {
        showAlert(error.message || 'Payment failed', 'error');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-credit-card"></i> Confirm Payment';
        }
    }
}

/**
 * Load ticket
 */
let currentTicketOrder = null; // NEW

async function loadTicket(orderId) {
    const container = document.getElementById('ticketContainer');
    showLoading(container);

    try {
        const response = await apiFetch(`/orders/${orderId}`);
        const order = response.data;

        if (order.status !== 'PAID') {
            container.innerHTML = `
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Ticket not available. Order status: ${escapeHtml(order.status)}</span>
                </div>
                <a href="/dashboard" class="btn btn-secondary mt-2">Back to Dashboard</a>
            `;
            return;
        }

        currentTicketOrder = order; // NEW
        container.innerHTML = createTicketHTML(order);
    } catch (error) {
        container.innerHTML = `
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>${escapeHtml(error.message || 'Failed to load ticket.')}</span>
            </div>
            <a href="/dashboard" class="btn btn-secondary mt-2">Back to Dashboard</a>
        `;
    }
}

// NEW: helper to fetch an image and convert to dataURL for jsPDF
async function loadImageAsDataURL(url) {
    const res = await fetch(url, { credentials: 'include' });
    if (!res.ok) throw new Error('Failed to load image');
    const blob = await res.blob();
    return await new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = reject;
        reader.readAsDataURL(blob);
    });
}

// NEW: download current ticket as PDF
async function downloadTicketPDF(orderId) {
    try {
        const order = (currentTicketOrder && currentTicketOrder.id === orderId)
            ? currentTicketOrder
            : (await apiFetch(`/orders/${orderId}`)).data;

        const jsPDF = window.jspdf?.jsPDF;
        if (!jsPDF) {
            showAlert('PDF generator not loaded. Please refresh and try again.', 'error');
            return;
        }

        const doc = new jsPDF({ unit: 'pt', format: 'a4' });
        const margin = 48;

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(18);
        doc.text('Tick\'n Go - E-Ticket', margin, 72);

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(12);
        doc.text(`Event: ${order.event_title || '-'}`, margin, 104);
        doc.text(`Organizer (EO): ${order.creator_name || '-'}`, margin, 124);
        doc.text(`Date: ${formatDate(order.event_date, { weekday: 'short' })}`, margin, 144);
        doc.text(`Time: ${formatTime(order.event_date)} WIB`, margin, 164);
        doc.text(`Venue: ${order.venue || '-'}`, margin, 184);
        doc.text(`Ticket: ${order.ticket_name || '-'}  (Qty: ${order.quantity || 0})`, margin, 204);
        doc.text(`Order ID: ${order.id || '-'}`, margin, 224);

        // QR image (best-effort)
        const qrUrl = order.qr_image || (`/storage/qr/${order.id}.png`);
        try {
            const dataUrl = await loadImageAsDataURL(qrUrl);
            // place on right side
            doc.addImage(dataUrl, 'PNG', 370, 110, 170, 170);
        } catch (_) {
            // If image cannot be loaded, include token text as fallback
            if (order.qr_code_token) {
                doc.setFontSize(10);
                doc.text(`QR Token: ${order.qr_code_token}`, margin, 252);
            }
        }

        doc.setFontSize(10);
        doc.text('Show this ticket at the venue entrance.', margin, 780);

        doc.save(`ticket-${(order.id || 'order').toString().slice(0, 8)}.pdf`);
    } catch (error) {
        showAlert(error.message || 'Failed to generate PDF', 'error');
    }
}

function createTicketHTML(order) {
    const organizer = order.creator_name || '-';

    return `
        <div style="max-width: 520px; margin: 0 auto;">
            <div class="card" style="overflow: visible;">
                <div style="background: var(--gradient-purple); padding: 22px; text-align: center;">
                    <h2 style="margin-bottom: 6px;">E‑Ticket</h2>
                    <p style="opacity: 0.85;">${escapeHtml(order.event_title)}</p>
                </div>

                <div class="qr-container">
                    <img src="${escapeHtml(order.qr_image || ('/storage/qr/' + order.id + '.png'))}"
                         alt="QR Code"
                         onerror="this.src='https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(order.qr_code_token || '')}'">
                    <div style="margin-top: 12px; color: #333; font-family: monospace; font-size: 0.85rem;">
                        ${escapeHtml(order.qr_code_token || '')}
                    </div>
                </div>

                <div class="card-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div><div class="text-muted" style="font-size:0.85rem;">Date</div><div style="font-weight:600;">${formatDate(order.event_date, { weekday: 'short' })}</div></div>
                        <div><div class="text-muted" style="font-size:0.85rem;">Time</div><div style="font-weight:600;">${formatTime(order.event_date)} WIB</div></div>
                        <div><div class="text-muted" style="font-size:0.85rem;">Venue</div><div style="font-weight:600;">${escapeHtml(order.venue)}</div></div>
                        <div><div class="text-muted" style="font-size:0.85rem;">Organizer (EO)</div><div style="font-weight:600;">${escapeHtml(organizer)}</div></div>
                        <div><div class="text-muted" style="font-size:0.85rem;">Ticket</div><div style="font-weight:600;">${escapeHtml(order.ticket_name)}</div></div>
                        <div><div class="text-muted" style="font-size:0.85rem;">Qty</div><div style="font-weight:600;">${order.quantity}</div></div>
                        <div><div class="text-muted" style="font-size:0.85rem;">Order ID</div><div style="font-weight:600;font-size:0.85rem;">${escapeHtml((order.id || '').substring(0, 8))}...</div></div>
                    </div>
                </div>
            </div>

            <div class="alert alert-info" style="margin-top: 18px;">
                <i class="fas fa-info-circle"></i>
                <span>Show this QR code at the entrance.</span>
            </div>

            <div style="display:flex; gap:12px; margin-top: 18px;">
                <!-- CHANGED: Print -> Download PDF -->
                <button class="btn btn-secondary btn-block" onclick="downloadTicketPDF('${order.id}')">
                    <i class="fas fa-file-pdf"></i> Download PDF
                </button>
                <a href="/dashboard" class="btn btn-ghost btn-block"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>
    `;
}
