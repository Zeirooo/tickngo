/**
 * Tick'n Go - Event Organizer Dashboard JavaScript v3.0
 * Full CRUD support (Issue #9)
 */

let currentSection = 'myevents';
let ticketTypeCount = 0;
let editingEventId = null;

let eoEditModalReady = false; // NEW

// NEW: small helper to support multiple dashboard layouts / ids
function getEl(...ids) {
    for (const id of ids) {
        const el = document.getElementById(id);
        if (el) return el;
    }
    return null;
}

document.addEventListener('DOMContentLoaded', () => {
    // Sidebar navigation (works for both layouts)
    document.querySelectorAll('.sidebar-nav a[data-section]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const section = e.currentTarget.dataset.section;
            showSection(section);
        });
    });

    // Load events on entry if the container exists
    if (getEl('eoEvents', 'eoEventsList')) loadEOEvents();

    const createEventForm = document.getElementById('createEventForm');
    if (createEventForm) createEventForm.addEventListener('submit', handleCreateEvent);

    // Only init ticket type fields if the create form exists
    if (getEl('ticketTypesContainer')) addTicketTypeField();

    // NEW: remove "My Orders" from EO sidebar (EO should not see orders menu)
    removeEOSidebarOrdersLink();
});

function showSection(section) {
    currentSection = section;

    // Supports both: "eo-section" based layout and the older fixed sections
    document.querySelectorAll('.eo-section').forEach(s => s.classList.add('hidden'));
    const sectionEl = getEl(section + 'Section');
    if (sectionEl) sectionEl.classList.remove('hidden');

    document.querySelectorAll('.sidebar-nav a').forEach(a => a.classList.remove('active'));
    const activeLink = document.querySelector(`.sidebar-nav a[data-section="${section}"]`);
    if (activeLink) activeLink.classList.add('active');

    if (section === 'myevents' || section === 'eo-events') loadEOEvents();
    if (section === 'orders' || section === 'eo-orders') loadEOOrders();
    if (section === 'create') {
        editingEventId = null;
        resetCreateForm();
    }
}

function resetCreateForm() {
    const form = document.getElementById('createEventForm');
    if (form) form.reset();

    const ticketBox = getEl('ticketTypesContainer');
    if (ticketBox) ticketBox.innerHTML = '';
    ticketTypeCount = 0;

    if (ticketBox) addTicketTypeField();

    const title = document.getElementById('createFormTitle');
    if (title) title.textContent = 'Create New Event';

    const btn = document.getElementById('createFormSubmitBtn');
    if (btn) btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Event for Approval';
}

async function loadEOEvents() {
    const container = getEl('eoEvents', 'eoEventsList');
    if (!container) return;

    showLoading(container);

    try {
        const response = await apiFetch('/eo/events');
        const events = response.data || [];

        if (events.length === 0) {
            container.innerHTML = `
                <div class="text-center" style="padding: 60px;">
                    <i class="fas fa-calendar-plus" style="font-size: 4rem; color: var(--text-muted); margin-bottom: 24px;"></i>
                    <h3 style="margin-bottom: 12px;">No events yet</h3>
                    <p class="text-muted" style="margin-bottom: 24px;">Create your first event to start selling tickets!</p>
                    <button class="btn btn-primary" onclick="showSection('create')">
                        <i class="fas fa-plus"></i> Create Event
                    </button>
                </div>
            `;
            return;
        }

        container.innerHTML = `
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Region</th>
                            <th>Date</th>
                            <th>Tickets Sold</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${events.map(event => createEOEventRow(event)).join('')}
                    </tbody>
                </table>
            </div>
        `;
    } catch (error) {
        container.innerHTML = `
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>Failed to load events. ${escapeHtml(error.message || '')}</span>
            </div>
        `;
    }
}

function createEOEventRow(event) {
    const ticketTypes = event.ticket_types || [];
    const totalTickets = ticketTypes.reduce((sum, t) => sum + parseInt(t.total_quota || 0), 0);
    const soldTickets = ticketTypes.reduce((sum, t) => sum + (parseInt(t.total_quota || 0) - parseInt(t.available_stock || 0)), 0);
    const region = event.region || '-';
    const status = event.status || 'pending';
    
    let statusBadge = '';
    if (status === 'approved') {
        statusBadge = '<span class="badge badge-paid"><i class="fas fa-check"></i> Approved</span>';
    } else if (status === 'pending') {
        statusBadge = '<span class="badge badge-pending"><i class="fas fa-clock"></i> Pending</span>';
    } else {
        statusBadge = '<span class="badge badge-expired"><i class="fas fa-times"></i> Rejected</span>';
    }

    return `
        <tr>
            <td>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <img src="${escapeHtml(event.banner_image || 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=100')}" 
                         alt="" style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px;">
                    <div style="font-weight: 600;">${escapeHtml(event.title)}</div>
                </div>
            </td>
            <td><span class="badge" style="background: rgba(139,92,246,0.1); color: var(--accent-purple);">${escapeHtml(region)}</span></td>
            <td>${formatDate(event.event_date, { weekday: undefined })}</td>
            <td>
                <span style="color: var(--accent-cyan);">${soldTickets}</span> / ${totalTickets}
            </td>
            <td>${statusBadge}</td>
            <td>
                <button class="btn btn-ghost btn-sm" onclick="editEOEvent(${event.id})" title="Edit">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-ghost btn-sm" onclick="manageEOTickets(${event.id})" title="Tickets">
                    <i class="fas fa-ticket-alt"></i>
                </button>
                <button class="btn btn-ghost btn-sm" onclick="deleteEOEvent(${event.id})" title="Delete" style="color: var(--error);">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
}

function ensureEOEditModal() {
    if (eoEditModalReady) return;

    const overlay = document.createElement('div');
    overlay.id = 'eoEditEventModal';
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="eoEditEventTitle">
            <div class="modal-header">
                <h3 id="eoEditEventTitle">Edit Event</h3>
                <button class="modal-close" type="button" aria-label="Close" onclick="closeEOEditEventModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div id="eoEditEventError" class="alert alert-error hidden"></div>

                <form id="eoEditEventForm">
                    <div class="form-group">
                        <label class="form-label" for="eoEditTitle">Title</label>
                        <input id="eoEditTitle" class="form-input" type="text" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="eoEditDate">Event Date</label>
                        <input id="eoEditDate" class="form-input" type="datetime-local" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="eoEditVenue">Venue</label>
                        <input id="eoEditVenue" class="form-input" type="text" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="eoEditRegion">Region</label>
                        <input id="eoEditRegion" class="form-input" type="text" list="eoRegionList" placeholder="e.g., Jakarta, Bandung, Jogja" required>
                        <datalist id="eoRegionList">
                            <option value="Jakarta"></option>
                            <option value="Tangerang"></option>
                            <option value="Bandung"></option>
                            <option value="Jogja"></option>
                            <option value="Surabaya"></option>
                            <option value="Bali"></option>
                        </datalist>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="eoEditBanner">Banner Image URL</label>
                        <input id="eoEditBanner" class="form-input" type="url" placeholder="https://..." />
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="eoEditDescription">Description</label>
                        <textarea id="eoEditDescription" class="form-input" rows="5" placeholder="Describe your event..."></textarea>
                    </div>

                    <div class="modal-footer" style="padding: 0; border: 0;">
                        <button type="button" class="btn btn-secondary" onclick="closeEOEditEventModal()">Cancel</button>
                        <button id="eoEditSubmitBtn" type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);

    // close when clicking backdrop
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) closeEOEditEventModal();
    });

    const form = overlay.querySelector('#eoEditEventForm');
    form.addEventListener('submit', handleEOEditEventSubmit);

    eoEditModalReady = true;
}

function openEOEditEventModal(event) {
    ensureEOEditModal();

    const overlay = document.getElementById('eoEditEventModal');
    const err = document.getElementById('eoEditEventError');
    if (err) {
        err.classList.add('hidden');
        err.textContent = '';
    }

    // store editing id globally
    editingEventId = event.id;

    document.getElementById('eoEditTitle').value = event.title || '';
    document.getElementById('eoEditDate').value = (event.event_date || '').slice(0, 16);
    document.getElementById('eoEditVenue').value = event.venue || '';
    document.getElementById('eoEditRegion').value = event.region || '';
    document.getElementById('eoEditBanner').value = event.banner_image || '';
    document.getElementById('eoEditDescription').value = event.description || '';

    overlay.classList.add('active');
}

function closeEOEditEventModal() {
    const overlay = document.getElementById('eoEditEventModal');
    if (overlay) overlay.classList.remove('active');
    // keep editingEventId for the session; optional reset:
    // editingEventId = null;
}

async function handleEOEditEventSubmit(e) {
    e.preventDefault();
    if (!editingEventId) return;

    const btn = document.getElementById('eoEditSubmitBtn');
    const err = document.getElementById('eoEditEventError');

    const payload = {
        title: document.getElementById('eoEditTitle').value.trim(),
        event_date: document.getElementById('eoEditDate').value,
        venue: document.getElementById('eoEditVenue').value.trim(),
        region: document.getElementById('eoEditRegion').value.trim(),
        banner_image: document.getElementById('eoEditBanner').value.trim(),
        description: document.getElementById('eoEditDescription').value.trim(),
    };

    if (err) {
        err.classList.add('hidden');
        err.textContent = '';
    }

    if (!payload.title || !payload.event_date || !payload.venue || !payload.region) {
        if (err) {
            err.textContent = 'Please fill title, date, venue, and region.';
            err.classList.remove('hidden');
        }
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner" style="width:16px;height:16px;border-width:2px;"></span> Saving...';
    }

    try {
        // EO-owned update endpoint
        await apiFetch(`/eo/events/${editingEventId}`, {
            method: 'PATCH',
            body: JSON.stringify(payload),
        });

        showNotification('Event updated', 'success');
        closeEOEditEventModal();
        loadEOEvents();
    } catch (error) {
        if (err) {
            err.textContent = error.message || 'Failed to update event';
            err.classList.remove('hidden');
        } else {
            showAlert(error.message || 'Failed to update event', 'error');
        }
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
        }
    }
}

// CHANGED: edit button now opens the edit form modal (and uses EO endpoint)
async function editEOEvent(eventId) {
    try {
        // Prefer EO endpoint (handles EO-owned + pending)
        const response = await apiFetch(`/eo/events/${eventId}`);
        const event = response.data;

        // If your page still has the create form and you prefer editing there,
        // you can keep that flow; but modal works regardless:
        openEOEditEventModal(event);
    } catch (error) {
        showAlert('Failed to load event for editing', 'error');
    }
}

async function deleteEOEvent(eventId) {
    if (!confirm('Delete this event? This cannot be undone.')) return;
    
    try {
        await apiFetch(`/eo/events/${eventId}`, { method: 'DELETE' });
        showNotification('Event deleted', 'success');
        loadEOEvents();
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

async function loadEOOrders() {
    const container = getEl('eoOrders', 'eoOrdersList');
    if (!container) return;

    showLoading(container);

    try {
        const response = await apiFetch('/eo/orders');
        const orders = response.data || [];

        if (orders.length === 0) {
            container.innerHTML = `
                <div class="text-center" style="padding: 40px;">
                    <p class="text-muted">No orders for your events yet.</p>
                </div>
            `;
            return;
        }

        container.innerHTML = `
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Event</th>
                            <th>Ticket</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${orders.map(order => `
                            <tr>
                                <td style="font-family: monospace; font-size: 0.85rem;">${(order.id || '').substring(0, 8)}...</td>
                                <td>
                                    <div style="font-weight: 500;">${escapeHtml(order.user_name)}</div>
                                    <div class="text-muted" style="font-size: 0.85rem;">${escapeHtml(order.user_email)}</div>
                                </td>
                                <td>${escapeHtml(order.event_title)}</td>
                                <td>${escapeHtml(order.ticket_name)} x${order.quantity}</td>
                                <td style="font-weight: 600;">${formatCurrency(order.total_amount)}</td>
                                <td>${getStatusBadge(order.status)}</td>
                                <td class="text-muted" style="font-size: 0.85rem;">${formatDate(order.created_at, { weekday: undefined, year: undefined })}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    } catch (error) {
        container.innerHTML = `
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>Failed to load orders. ${escapeHtml(error.message || '')}</span>
            </div>
        `;
    }
}

function addTicketTypeField(name = '', price = '', quota = '', ticketId = '') {
    const container = document.getElementById('ticketTypesContainer');
    ticketTypeCount++;
    
    const div = document.createElement('div');
    div.className = 'ticket-type-field';
    div.id = `ticketType${ticketTypeCount}`;
    div.innerHTML = `
        <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 12px; margin-bottom: 16px; align-items: end;">
            <input type="hidden" name="ticket_id[]" value="${ticketId}">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Ticket Name</label>
                <input type="text" name="ticket_name[]" class="form-input" placeholder="e.g., VIP, Regular" value="${escapeHtml(name)}" required>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Price (IDR)</label>
                <input type="number" name="ticket_price[]" class="form-input" placeholder="500000" value="${price}" required>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Quota</label>
                <input type="number" name="ticket_quota[]" class="form-input" placeholder="1000" value="${quota}" required>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" onclick="removeTicketTypeField(${ticketTypeCount})" style="margin-bottom: 4px; color: var(--error);">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    container.appendChild(div);
}

function removeTicketTypeField(id) {
    const field = document.getElementById(`ticketType${id}`);
    if (field && document.querySelectorAll('.ticket-type-field').length > 1) {
        field.remove();
    }
}

async function handleCreateEvent(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitBtn = document.getElementById('createFormSubmitBtn');
    
    const ticketNames = form.querySelectorAll('input[name="ticket_name[]"]');
    const ticketPrices = form.querySelectorAll('input[name="ticket_price[]"]');
    const ticketQuotas = form.querySelectorAll('input[name="ticket_quota[]"]');
    
    const ticketTypes = [];
    for (let i = 0; i < ticketNames.length; i++) {
        if (ticketNames[i].value && ticketPrices[i].value && ticketQuotas[i].value) {
            ticketTypes.push({
                name: ticketNames[i].value,
                price: parseFloat(ticketPrices[i].value),
                total_quota: parseInt(ticketQuotas[i].value)
            });
        }
    }
    
    if (ticketTypes.length === 0) {
        showAlert('Please add at least one ticket type', 'warning');
        return;
    }
    
    const data = {
        title: form.querySelector('#newEventTitle').value,
        event_date: form.querySelector('#newEventDate').value,
        venue: form.querySelector('#newEventVenue').value,
        region: form.querySelector('#newEventRegion').value,
        description: form.querySelector('#newEventDescription').value,
        banner_image: form.querySelector('#newEventBanner').value,
        ticket_types: ticketTypes
    };
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:2px;"></span> Saving...';
    
    try {
        if (editingEventId) {
            // Update existing event
            await apiFetch(`/eo/events/${editingEventId}`, {
                method: 'PATCH',
                body: JSON.stringify(data),
            });
            showNotification('Event updated!', 'success');
        } else {
            // Create new event
            await apiFetch('/eo/events', {
                method: 'POST',
                body: JSON.stringify(data),
            });
            showNotification('Event submitted for approval!', 'success');
        }
        
        editingEventId = null;
        resetCreateForm();
        showSection('myevents');
    } catch (error) {
        showAlert(error.message, 'error');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = editingEventId ? '<i class="fas fa-save"></i> Save Changes' : '<i class="fas fa-paper-plane"></i> Submit Event for Approval';
    }
}

async function manageEOTickets(eventId) {
    try {
        const response = await apiFetch(`/events/${eventId}`);
        const event = response.data;

        document.getElementById('eoTicketEventId').value = eventId;
        document.getElementById('eoTicketModalTitle').textContent = `Tickets - ${event.title}`;

        const ticketsList = document.getElementById('eoTicketsList');
        const ticketTypes = event.ticket_types || [];
        
        if (ticketTypes.length === 0) {
            ticketsList.innerHTML = '<p class="text-muted">No ticket types yet.</p>';
        } else {
            ticketsList.innerHTML = ticketTypes.map(ticket => `
                <div class="ticket-type" style="cursor: default;">
                    <div class="ticket-info">
                        <h4>${escapeHtml(ticket.name)}</h4>
                        <span class="stock">Stock: ${ticket.available_stock} / ${ticket.total_quota}</span>
                    </div>
                    <div class="ticket-price">
                        ${formatCurrency(ticket.price)}
                        <button class="btn btn-ghost btn-sm" onclick="deleteEOTicket(${ticket.id})" style="margin-left: 8px; color: var(--error);">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `).join('');
        }

        document.getElementById('eoTicketModal').classList.add('active');
    } catch (error) {
        showAlert('Failed to load tickets', 'error');
    }
}

function closeEOTicketModal() {
    document.getElementById('eoTicketModal').classList.remove('active');
}

async function addEOTicketType() {
    const eventId = document.getElementById('eoTicketEventId').value;
    const name = document.getElementById('eoNewTicketName').value.trim();
    const price = parseFloat(document.getElementById('eoNewTicketPrice').value);
    const quota = parseInt(document.getElementById('eoNewTicketQuota').value);

    if (!name || !price || !quota) {
        showAlert('Please fill in all ticket fields', 'warning');
        return;
    }

    try {
        await apiFetch(`/eo/events/${eventId}/tickets`, {
            method: 'POST',
            body: JSON.stringify({
                name,
                price,
                total_quota: quota,
            }),
        });

        showNotification('Ticket type added!', 'success');
        manageEOTickets(eventId);
        
        document.getElementById('eoNewTicketName').value = '';
        document.getElementById('eoNewTicketPrice').value = '';
        document.getElementById('eoNewTicketQuota').value = '';
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

async function deleteEOTicket(ticketId) {
    if (!confirm('Delete this ticket type?')) return;
    
    try {
        await apiFetch(`/eo/tickets/${ticketId}`, { method: 'DELETE' });
        showNotification('Ticket type deleted', 'success');
        const eventId = document.getElementById('eoTicketEventId').value;
        manageEOTickets(eventId);
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

// NEW
function removeEOSidebarOrdersLink() {
    const links = document.querySelectorAll('.sidebar-nav a[data-section]');
    for (const a of links) {
        const section = (a.dataset.section || '').toLowerCase();
        if (section === 'orders' || section === 'eo-orders') {
            const li = a.closest('li');
            if (li) li.remove();

            // If currently on orders section, bounce back to myevents
            if (currentSection === 'orders' || currentSection === 'eo-orders') {
                currentSection = 'myevents';
                showSection('myevents');
            }
            break;
        }
    }
}