/**
 * Tick'n Go - Events JavaScript v3.0 (with region filter)
 */

let currentRegion = 'all';

document.addEventListener('DOMContentLoaded', () => {
    const eventsGrid = document.getElementById('eventsGrid');
    if (eventsGrid) {
        loadRegions();
        loadEvents();
    }

    const eventDetail = document.getElementById('eventDetail');
    if (eventDetail) {
        const eventId = getEventIdFromUrl();
        if (eventId) {
            loadEventDetail(eventId);
        }
    }

    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', handleSearch);
    }
});

function getEventIdFromUrl() {
    const pathParts = window.location.pathname.split('/');
    return pathParts[pathParts.length - 1] || new URLSearchParams(window.location.search).get('id');
}

/**
 * Load regions for filter
 */
async function loadRegions() {
    try {
        const response = await apiFetch('/events/regions');
        const regions = response.data || [];
        
        const filterContainer = document.getElementById('regionFilter');
        if (filterContainer && regions.length > 0) {
            filterContainer.innerHTML = `
                <select id="regionSelect" class="form-input form-select" onchange="filterByRegion(this.value)">
                    <option value="all">All Regions</option>
                    ${regions.map(r => `<option value="${escapeHtml(r)}">${escapeHtml(r)}</option>`).join('')}
                </select>
            `;
        }
    } catch (error) {
        console.log('Regions not available');
    }
}

/**
 * Filter events by region
 */
function filterByRegion(region) {
    currentRegion = region;
    loadEvents();
}

/**
 * Load all events
 */
async function loadEvents() {
    const container = document.getElementById('eventsGrid');
    showLoading(container);

    try {
        let url = '/events';
        if (currentRegion && currentRegion !== 'all') {
            url += `?region=${encodeURIComponent(currentRegion)}`;
        }
        
        const response = await apiFetch(url);
        const events = response.data || [];

        if (events.length === 0) {
            container.innerHTML = `
                <div class="text-center text-muted" style="grid-column: 1/-1; padding: 60px;">
                    <i class="fas fa-calendar-times" style="font-size: 3rem; margin-bottom: 16px;"></i>
                    <p>No events found${currentRegion !== 'all' ? ' in ' + currentRegion : ''}.</p>
                </div>
            `;
            return;
        }

        container.innerHTML = events.map(event => createEventCard(event)).join('');
    } catch (error) {
        container.innerHTML = `
            <div class="alert alert-error" style="grid-column: 1/-1;">
                <i class="fas fa-exclamation-circle"></i>
                <span>Failed to load events. Please refresh the page.</span>
            </div>
        `;
    }
}

/**
 * Create event card HTML
 */
function createEventCard(event) {
    const eventDate = new Date(event.event_date);
    const day = eventDate.getDate();
    const month = eventDate.toLocaleDateString('en-US', { month: 'short' });
    const region = event.region || '';

    return `
        <div class="card event-card">
            <a href="/event/${event.id}">
                <div style="position: relative;">
                    <img src="${escapeHtml(event.banner_image || 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=600')}" 
                         alt="${escapeHtml(event.title)}" class="card-img">
                    <div class="event-date-badge">
                        <span class="day">${day}</span>
                        <span class="month">${month}</span>
                    </div>
                    ${region ? `<div class="event-region-badge">${escapeHtml(region)}</div>` : ''}
                </div>
                <div class="card-body">
                    <h3 class="card-title">${escapeHtml(event.title)}</h3>
                    <div class="event-meta">
                        <span><i class="fas fa-map-marker-alt"></i> ${escapeHtml(event.venue)}</span>
                    </div>
                    <div class="event-meta">
                        <span><i class="fas fa-clock"></i> ${formatTime(event.event_date)}</span>
                    </div>
                    <div class="event-price">
                        <span class="from">Click for details</span>
                        <span class="price"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </div>
            </a>
        </div>
    `;
}

async function loadEventDetail(eventId) {
    const container = document.getElementById('eventDetail');
    showLoading(container);

    try {
        const response = await apiFetch(`/events/${eventId}`);
        const event = response.data;

        if (!event) throw new Error('Event not found');

        // NEW: fallback if show() returns no ticket_types
        if (!Array.isArray(event.ticket_types) || event.ticket_types.length === 0) {
            try {
                const tRes = await apiFetch(`/events/${eventId}/tickets`);
                event.ticket_types = tRes.data || [];
            } catch (_) {
                event.ticket_types = event.ticket_types || [];
            }
        }

        container.innerHTML = createEventDetailHTML(event);

        if (event.ticket_types && event.ticket_types.length > 0) {
            initTicketSelection(event.ticket_types);
        }
    } catch (error) {
        container.innerHTML = `
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>Event not found or failed to load.</span>
            </div>
            <a href="/" class="btn btn-secondary mt-3">
                <i class="fas fa-arrow-left"></i> Back to Events
            </a>
        `;
    }
}

// NEW: pricing helper (fee 6% per ticket, tax 11% per ticket on (base + fee))
function calcOrderPricing(unitBasePrice, qty) {
    const base = Number(unitBasePrice || 0);
    const q = Number(qty || 0);

    const subtotal = base * q;
    const fee = (base * 0.06) * q;
    const tax = ((base + (base * 0.06)) * 0.11) * q;
    const total = subtotal + fee + tax;

    return { subtotal, fee, tax, total };
}

function createEventDetailHTML(event) {
    const ticketTypes = event.ticket_types || [];
    const lowestPrice = ticketTypes.length > 0
        ? Math.min(...ticketTypes.map(t => parseFloat(t.price)))
        : 0;

    // NEW: initial breakdown shown before selection updates (assume qty=1)
    const initial = calcOrderPricing(lowestPrice, 1);

    const region = event.region || '';
    const organizer = event.creator_name || '';

    return `
        <div class="event-banner" style="margin-bottom: 40px;">
            <img src="${escapeHtml(event.banner_image || 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=1200')}" 
                 alt="${escapeHtml(event.title)}" 
                 style="width: 100%; height: 400px; object-fit: cover; border-radius: var(--radius-lg);">
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 380px; gap: 40px;" class="event-detail-grid">
            <div class="event-info">
                <h1 style="font-size: 2.5rem; margin-bottom: 10px;">${escapeHtml(event.title)}</h1>

                ${organizer ? `
                    <div class="text-muted" style="margin-bottom: 12px;">
                        <i class="fas fa-user-tie"></i> Organized by <span style="color: var(--text-primary); font-weight: 600;">${escapeHtml(organizer)}</span>
                    </div>
                ` : ''}

                ${region ? `<span class="badge badge-region" style="margin-bottom: 16px;"><i class="fas fa-map"></i> ${escapeHtml(region)}</span>` : ''}
                
                <div style="display: flex; flex-wrap: wrap; gap: 24px; margin: 24px 0 32px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 48px; height: 48px; background: rgba(139, 92, 246, 0.1); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-calendar" style="color: var(--accent-purple); font-size: 1.25rem;"></i>
                        </div>
                        <div>
                            <div class="text-muted" style="font-size: 0.85rem;">Date</div>
                            <div style="font-weight: 600;">${formatDate(event.event_date)}</div>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 48px; height: 48px; background: rgba(139, 92, 246, 0.1); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-clock" style="color: var(--accent-purple); font-size: 1.25rem;"></i>
                        </div>
                        <div>
                            <div class="text-muted" style="font-size: 0.85rem;">Time</div>
                            <div style="font-weight: 600;">${formatTime(event.event_date)} WIB</div>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 48px; height: 48px; background: rgba(139, 92, 246, 0.1); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-map-marker-alt" style="color: var(--accent-purple); font-size: 1.25rem;"></i>
                        </div>
                        <div>
                            <div class="text-muted" style="font-size: 0.85rem;">Venue</div>
                            <div style="font-weight: 600;">${escapeHtml(event.venue)}</div>
                        </div>
                    </div>
                </div>
                
                <div class="event-description">
                    <h3 style="margin-bottom: 16px;">About This Event</h3>
                    <p style="color: var(--text-secondary); line-height: 1.8;">
                        ${escapeHtml(event.description || 'No description available.')}
                    </p>
                </div>
            </div>
            
            <div class="ticket-selection">
                <div class="order-summary" style="position: sticky; top: 100px;">
                    <h3>Select Tickets</h3>
                    
                    ${ticketTypes.length > 0 ? `
                        <div id="ticketTypes" class="ticket-types">
                            ${ticketTypes.map(ticket => createTicketTypeHTML(ticket)).join('')}
                        </div>
                        
                        <div style="margin-top: 24px;">
                            <label class="form-label">Quantity</label>
                            <div class="quantity-selector">
                                <button type="button" class="quantity-btn" onclick="decreaseQuantity()">-</button>
                                <span id="quantityValue" class="quantity-value">1</span>
                                <button type="button" class="quantity-btn" onclick="increaseQuantity()">+</button>
                            </div>
                        </div>

                        <!-- NEW: breakdown -->
                        <div class="summary-row" style="margin-top: 20px;">
                            <span>Subtotal</span>
                            <span id="subtotalPrice">${formatCurrency(initial.subtotal)}</span>
                        </div>
                        <div class="summary-row">
                            <span>Platform Fee (6%)</span>
                            <span id="platformFee">${formatCurrency(initial.fee)}</span>
                        </div>
                        <div class="summary-row">
                            <span>Tax (11%)</span>
                            <span id="taxAmount">${formatCurrency(initial.tax)}</span>
                        </div>

                        <div class="summary-row total" style="margin-top: 16px;">
                            <span>Total</span>
                            <span id="totalPrice" class="value">${formatCurrency(initial.total)}</span>
                        </div>
                        
                        <button id="checkoutBtn" class="btn btn-primary btn-block btn-lg" style="margin-top: 24px;" onclick="proceedToCheckout(${event.id})">
                            <i class="fas fa-ticket-alt"></i> Buy Tickets
                        </button>
                    ` : `
                        <div class="alert alert-warning" style="margin-top: 24px;">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>No tickets available for this event yet.</span>
                        </div>
                    `}
                </div>
            </div>
        </div>
        
        <style>
            @media (max-width: 900px) {
                .event-detail-grid {
                    grid-template-columns: 1fr !important;
                }
            }
            .badge-region {
                display: inline-block;
                padding: 4px 12px;
                background: rgba(139, 92, 246, 0.15);
                color: var(--accent-purple);
                border-radius: 20px;
                font-size: 0.85rem;
            }
            .event-region-badge {
                position: absolute;
                top: 12px;
                left: 12px;
                background: rgba(0,0,0,0.7);
                color: white;
                padding: 4px 10px;
                border-radius: 4px;
                font-size: 0.75rem;
            }
        </style>
    `;
}

function createTicketTypeHTML(ticket) {
    const availableStock = parseInt(ticket.available_stock) || 0;
    const isSoldOut = availableStock <= 0;
    const isLowStock = availableStock <= 50 && !isSoldOut;

    return `
        <div class="ticket-type ${isSoldOut ? 'sold-out' : ''}" 
             data-ticket-id="${ticket.id}" 
             data-price="${ticket.price}"
             onclick="${isSoldOut ? '' : `selectTicket(${ticket.id}, ${ticket.price})`}">
            <div class="ticket-info">
                <h4>${escapeHtml(ticket.name)}</h4>
                <span class="stock ${isLowStock ? 'low' : ''}">
                    ${isSoldOut ? 'SOLD OUT' : (isLowStock ? `Only ${availableStock} left!` : `${availableStock} available`)}
                </span>
            </div>
            <div class="ticket-price">${formatCurrency(ticket.price)}</div>
        </div>
    `;
}

let selectedTicket = null;
let quantity = 1;

function initTicketSelection(tickets) {
    const availableTicket = tickets.find(t => parseInt(t.available_stock) > 0);
    if (availableTicket) {
        selectTicket(availableTicket.id, availableTicket.price);
    }
}

function selectTicket(ticketId, price) {
    document.querySelectorAll('.ticket-type').forEach(el => el.classList.remove('selected'));
    
    const ticketEl = document.querySelector(`[data-ticket-id="${ticketId}"]`);
    if (ticketEl && !ticketEl.classList.contains('sold-out')) {
        ticketEl.classList.add('selected');
        selectedTicket = { id: ticketId, price: parseFloat(price) };
        updateTotal();
    }
}

function increaseQuantity() {
    if (quantity < 10) {
        quantity++;
        document.getElementById('quantityValue').textContent = quantity;
        updateTotal();
    }
}

function decreaseQuantity() {
    if (quantity > 1) {
        quantity--;
        document.getElementById('quantityValue').textContent = quantity;
        updateTotal();
    }
}

function updateTotal() {
    if (selectedTicket) {
        const p = calcOrderPricing(selectedTicket.price, quantity);

        const subtotalEl = document.getElementById('subtotalPrice');
        const feeEl = document.getElementById('platformFee');
        const taxEl = document.getElementById('taxAmount');
        const totalEl = document.getElementById('totalPrice');

        if (subtotalEl) subtotalEl.textContent = formatCurrency(p.subtotal);
        if (feeEl) feeEl.textContent = formatCurrency(p.fee);
        if (taxEl) taxEl.textContent = formatCurrency(p.tax);
        if (totalEl) totalEl.textContent = formatCurrency(p.total);
    }
}

async function proceedToCheckout(eventId) {
    if (!selectedTicket) {
        showAlert('Please select a ticket type', 'warning');
        return;
    }

    const user = await checkAuth();
    if (!user) {
        window.location.href = `/login?redirect=/event/${eventId}`;
        return;
    }

    const btn = document.getElementById('checkoutBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:2px;"></span> Processing...';

    try {
        const response = await apiFetch('/orders/checkout', {
            method: 'POST',
            body: JSON.stringify({
                ticket_type_id: selectedTicket.id,
                quantity: quantity,
            }),
        });

        window.location.href = `/payment?order_id=${response.data.id}`;
    } catch (error) {
        // Check if it's no payment method error
        if (error.message.includes('payment method')) {
            showAlert('Please add a payment method in your dashboard before purchasing tickets.', 'warning');
            setTimeout(() => {
                window.location.href = '/dashboard?tab=payment';
            }, 2000);
        } else {
            showAlert(error.message, 'error');
        }
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-ticket-alt"></i> Buy Tickets';
    }
}

async function handleSearch(e) {
    e.preventDefault();
    const input = e.target.querySelector('input');
    const query = input ? input.value.trim() : '';
    
    if (query.length < 2) {
        showAlert('Please enter at least 2 characters', 'warning');
        return;
    }

    const container = document.getElementById('eventsGrid');
    showLoading(container);

    try {
        let url = `/events/search?q=${encodeURIComponent(query)}`;
        if (currentRegion && currentRegion !== 'all') {
            url += `&region=${encodeURIComponent(currentRegion)}`;
        }
        
        const response = await apiFetch(url);
        const events = response.data || [];

        if (events.length === 0) {
            container.innerHTML = `
                <div class="text-center text-muted" style="grid-column: 1/-1; padding: 60px;">
                    <i class="fas fa-search" style="font-size: 3rem; margin-bottom: 16px;"></i>
                    <p>No events found for "${escapeHtml(query)}"</p>
                </div>
            `;
            return;
        }

        container.innerHTML = events.map(event => createEventCard(event)).join('');
    } catch (error) {
        showAlert('Search failed. Please try again.', 'error');
    }
}