/**
 * Tick'n Go - Checkout JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('checkoutContainer');
    if (container && eventId) {
        loadCheckoutData(eventId, ticketId);
    }
});

/**
 * Load checkout data
 */
async function loadCheckoutData(eventId, ticketId) {
    const container = document.getElementById('checkoutContainer');
    showLoading(container);

    try {
        const response = await apiFetch(`/events/${eventId}`);
        const event = response.data;

        if (!event) {
            throw new Error('Event not found');
        }

        // Find the selected ticket type
        let selectedTicket = null;
        if (ticketId && event.ticket_types) {
            selectedTicket = event.ticket_types.find(t => t.id == ticketId);
        }
        if (!selectedTicket && event.ticket_types && event.ticket_types.length > 0) {
            selectedTicket = event.ticket_types.find(t => parseInt(t.available_stock) > 0);
        }

        container.innerHTML = createCheckoutHTML(event, selectedTicket);

        // Initialize ticket selection if we have a selected ticket
        if (selectedTicket) {
            selectCheckoutTicket(selectedTicket.id, selectedTicket.price);
        }
    } catch (error) {
        container.innerHTML = `
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>Failed to load checkout data: ${error.message}</span>
            </div>
            <a href="/" class="btn btn-secondary mt-3">
                <i class="fas fa-arrow-left"></i> Back to Events
            </a>
        `;
    }
}

/**
 * Create checkout HTML
 */
function createCheckoutHTML(event, selectedTicket) {
    const ticketTypes = event.ticket_types || [];
    const availableTickets = ticketTypes.filter(t => parseInt(t.available_stock) > 0);

    if (availableTickets.length === 0) {
        return `
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <span>No tickets available for this event.</span>
            </div>
            <a href="/event/${event.id}" class="btn btn-secondary mt-3">
                <i class="fas fa-arrow-left"></i> Back to Event
            </a>
        `;
    }

    const defaultPrice = selectedTicket ? selectedTicket.price : availableTickets[0].price;

    return `
        <div style="max-width: 800px; margin: 0 auto;">
            <div style="display: grid; grid-template-columns: 1fr 350px; gap: 40px;" class="checkout-grid">
                <div>
                    <div class="card">
                        <div style="display: flex; gap: 16px; padding: 24px;">
                            <img src="${escapeHtml(event.banner_image || 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=200')}" 
                                 alt="" style="width: 120px; height: 80px; object-fit: cover; border-radius: 8px;">
                            <div>
                                <h3 style="margin-bottom: 8px;">${escapeHtml(event.title)}</h3>
                                <div class="text-muted" style="font-size: 0.9rem;">
                                    <i class="fas fa-calendar"></i> ${formatDate(event.event_date)}
                                </div>
                                <div class="text-muted" style="font-size: 0.9rem;">
                                    <i class="fas fa-map-marker-alt"></i> ${escapeHtml(event.venue)}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card" style="margin-top: 24px;">
                        <div class="card-body">
                            <h4 style="margin-bottom: 16px;">Select Ticket Type</h4>
                            <div id="checkoutTicketTypes" class="ticket-types">
                                ${availableTickets.map(ticket => createCheckoutTicketHTML(ticket, selectedTicket)).join('')}
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="order-summary" style="position: sticky; top: 100px;">
                        <h3>Order Summary</h3>

                        <div style="margin-top: 16px;">
                            <label class="form-label">Quantity</label>
                            <div class="quantity-selector">
                                <button type="button" class="quantity-btn" onclick="decreaseCheckoutQuantity()">-</button>
                                <span id="checkoutQuantity" class="quantity-value">1</span>
                                <button type="button" class="quantity-btn" onclick="increaseCheckoutQuantity()">+</button>
                            </div>
                        </div>

                        <div class="summary-row" style="margin-top: 24px;">
                            <span>Ticket</span>
                            <span id="selectedTicketName">-</span>
                        </div>
                        <div class="summary-row">
                            <span>Price per ticket</span>
                            <span id="selectedTicketPrice">${formatCurrency(defaultPrice)}</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total</span>
                            <span id="checkoutTotal" class="value">${formatCurrency(defaultPrice)}</span>
                        </div>

                        <button id="proceedPaymentBtn" class="btn btn-primary btn-block btn-lg" style="margin-top: 24px;" onclick="proceedToPayment(${event.id})">
                            <i class="fas fa-credit-card"></i> Proceed to Payment
                        </button>

                        <a href="/event/${event.id}" class="btn btn-ghost btn-block" style="margin-top: 12px;">
                            <i class="fas fa-arrow-left"></i> Back to Event
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <style>
            @media (max-width: 900px) {
                .checkout-grid {
                    grid-template-columns: 1fr !important;
                }
            }
        </style>
    `;
}

/**
 * Create checkout ticket type HTML
 */
function createCheckoutTicketHTML(ticket, selectedTicket) {
    const isSelected = selectedTicket && selectedTicket.id == ticket.id;
    const isSoldOut = parseInt(ticket.available_stock) <= 0;
    const isLowStock = parseInt(ticket.available_stock) <= 50 && !isSoldOut;

    return `
        <div class="ticket-type ${isSelected ? 'selected' : ''} ${isSoldOut ? 'sold-out' : ''}" 
             data-ticket-id="${ticket.id}" 
             data-price="${ticket.price}"
             data-name="${escapeHtml(ticket.name)}"
             onclick="${isSoldOut ? '' : `selectCheckoutTicket(${ticket.id}, ${ticket.price}, '${escapeHtml(ticket.name)}')`}">
            <div class="ticket-info">
                <h4>${escapeHtml(ticket.name)}</h4>
                <span class="stock ${isLowStock ? 'low' : ''}">
                    ${isSoldOut ? 'SOLD OUT' : (isLowStock ? `Only ${ticket.available_stock} left!` : `${ticket.available_stock} available`)}
                </span>
            </div>
            <div class="ticket-price">${formatCurrency(ticket.price)}</div>
        </div>
    `;
}

// Checkout state
let checkoutSelectedTicket = null;
let checkoutQuantity = 1;

/**
 * Select a ticket type in checkout
 */
function selectCheckoutTicket(ticketId, price, name) {
    document.querySelectorAll('#checkoutTicketTypes .ticket-type').forEach(el => el.classList.remove('selected'));
    
    const ticketEl = document.querySelector(`#checkoutTicketTypes [data-ticket-id="${ticketId}"]`);
    if (ticketEl && !ticketEl.classList.contains('sold-out')) {
        ticketEl.classList.add('selected');
        checkoutSelectedTicket = { 
            id: ticketId, 
            price: parseFloat(price),
            name: name || ticketEl.dataset.name
        };
        updateCheckoutSummary();
    }
}

/**
 * Increase checkout quantity
 */
function increaseCheckoutQuantity() {
    if (checkoutQuantity < 10) {
        checkoutQuantity++;
        document.getElementById('checkoutQuantity').textContent = checkoutQuantity;
        updateCheckoutSummary();
    }
}

/**
 * Decrease checkout quantity
 */
function decreaseCheckoutQuantity() {
    if (checkoutQuantity > 1) {
        checkoutQuantity--;
        document.getElementById('checkoutQuantity').textContent = checkoutQuantity;
        updateCheckoutSummary();
    }
}

/**
 * Update checkout summary
 */
function updateCheckoutSummary() {
    if (checkoutSelectedTicket) {
        const total = checkoutSelectedTicket.price * checkoutQuantity;
        
        const nameEl = document.getElementById('selectedTicketName');
        const priceEl = document.getElementById('selectedTicketPrice');
        const totalEl = document.getElementById('checkoutTotal');
        
        if (nameEl) nameEl.textContent = checkoutSelectedTicket.name || '-';
        if (priceEl) priceEl.textContent = formatCurrency(checkoutSelectedTicket.price);
        if (totalEl) totalEl.textContent = formatCurrency(total);
    }
}

/**
 * Proceed to payment
 */
async function proceedToPayment(eventId) {
    if (!checkoutSelectedTicket) {
        showAlert('Please select a ticket type', 'warning');
        return;
    }

    const btn = document.getElementById('proceedPaymentBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:2px;"></span> Processing...';

    try {
        const response = await apiFetch('/orders/checkout', {
            method: 'POST',
            body: JSON.stringify({
                ticket_type_id: checkoutSelectedTicket.id,
                quantity: checkoutQuantity,
            }),
        });

        // Redirect to payment page
        window.location.href = `/payment?order_id=${response.data.id}`;
    } catch (error) {
        showAlert(error.message, 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-credit-card"></i> Proceed to Payment';
    }
}
