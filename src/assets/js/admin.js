/**
 * Tick'n Go - Admin Dashboard JavaScript v3.0
 * Improved structure per Issue #8
 */

let currentSection = 'dashboard';
let adminEventsFilter = 'all'; // NEW

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.sidebar-nav a[data-section]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const section = e.currentTarget.dataset.section;
            showSection(section);
        });
    });

    initAdminStatCardLinks(); // NEW
    loadDashboardStats();
});

// CHANGED: allow silent updates (used by stat-card clicks)
function setAdminEventsFilter(filter, silent = false) {
    adminEventsFilter = (filter === 'pending') ? 'pending' : 'all';
    updateAdminEventsFilterUI();
    if (!silent) loadAdminEvents();
}

// NEW
function initAdminStatCardLinks() {
    const cards = document.querySelectorAll('.stat-card[data-nav]');
    cards.forEach(card => {
        const activate = () => handleAdminNav(card.dataset.nav || '');
        card.addEventListener('click', activate);
        card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                activate();
            }
        });
    });
}

// NEW
function handleAdminNav(nav) {
    if (!nav) return;

    // revenue page
    if (nav === 'revenue') {
        window.location.href = '/admin-revenue';
        return;
    }

    // users section
    if (nav === 'users') {
        showSection('users');
        return;
    }

    // events filters
    if (nav.startsWith('events:')) {
        const filter = nav.split(':')[1] || 'all';
        setAdminEventsFilter(filter, true);
        showSection('events');
        return;
    }

    // orders with status filter (or all)
    if (nav.startsWith('orders:')) {
        const status = nav.split(':')[1] || '';
        showSection('orders');

        const select = document.getElementById('orderStatusFilter');
        if (select) select.value = status;

        loadAdminOrders();
        return;
    }
}

// NEW: called from admin.php buttons
function setAdminEventsFilter(filter) {
    adminEventsFilter = (filter === 'pending') ? 'pending' : 'all';
    updateAdminEventsFilterUI();
    loadAdminEvents();
}

// NEW
function updateAdminEventsFilterUI() {
    const allBtn = document.getElementById('adminEventsFilterAll');
    const pendingBtn = document.getElementById('adminEventsFilterPending');
    if (!allBtn || !pendingBtn) return;

    allBtn.classList.toggle('active', adminEventsFilter === 'all');
    pendingBtn.classList.toggle('active', adminEventsFilter === 'pending');
}

function showSection(section) {
    currentSection = section;

    document.querySelectorAll('.dashboard-section').forEach(s => s.classList.add('hidden'));
    const sectionEl = document.getElementById(section + 'Section');
    if (sectionEl) sectionEl.classList.remove('hidden');

    document.querySelectorAll('.sidebar-nav a').forEach(a => a.classList.remove('active'));
    const activeLink = document.querySelector(`.sidebar-nav a[data-section="${section}"]`);
    if (activeLink) activeLink.classList.add('active');

    if (section === 'dashboard') loadDashboardStats();
    if (section === 'events') {
        updateAdminEventsFilterUI();
        loadAdminEvents();
    }
    if (section === 'orders') loadAdminOrders();
    if (section === 'users') loadAdminUsers();

    // NEW
    if (section === 'eoApprovals') loadPendingEOApprovals();
}

// NEW
async function loadPendingEOApprovals() {
    const container = document.getElementById('adminEOPending');
    showLoading(container);

    try {
        const res = await apiFetch('/admin/eo/pending');
        const rows = res.data || [];

        if (rows.length === 0) {
            container.innerHTML = `
                <div class="text-center" style="padding: 40px;">
                    <p class="text-muted">No pending EO registrations.</p>
                </div>
            `;
            return;
        }

        container.innerHTML = `
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>EO</th>
                            <th>Registered</th>
                            <th>EO Profile</th>
                            <th>KTP</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map(u => createEOPendingRow(u)).join('')}
                    </tbody>
                </table>
            </div>
        `;
    } catch (error) {
        container.innerHTML = `
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>Failed to load pending EO registrations.</span>
            </div>
        `;
    }
}

// NEW
function createEOPendingRow(u) {
    const profile = u.eo_profile_doc ? `<a href="${escapeHtml(u.eo_profile_doc)}" target="_blank" rel="noopener">View</a>` : '<span class="text-muted">-</span>';
    const ktp = u.ktp_doc ? `<a href="${escapeHtml(u.ktp_doc)}" target="_blank" rel="noopener">View</a>` : '<span class="text-muted">-</span>';

    return `
        <tr>
            <td>
                <div style="font-weight: 600;">${escapeHtml(u.full_name || '')}</div>
                <div class="text-muted" style="font-size: 0.85rem;">${escapeHtml(u.email || '')}</div>
            </td>
            <td class="text-muted" style="font-size: 0.85rem;">${formatDate(u.created_at, { weekday: undefined })}</td>
            <td>${profile}</td>
            <td>${ktp}</td>
            <td>
                <button class="btn btn-ghost btn-sm" style="color: var(--success);" title="Approve"
                        onclick="approveEOAdmin(${u.id})">
                    <i class="fas fa-check"></i>
                </button>
                <button class="btn btn-ghost btn-sm" style="color: var(--warning);" title="Reject"
                        onclick="rejectEOAdmin(${u.id})">
                    <i class="fas fa-times"></i>
                </button>
            </td>
        </tr>
    `;
}

// NEW
async function approveEOAdmin(userId) {
    if (!confirm('Approve this EO account?')) return;
    try {
        await apiFetch(`/admin/eo/${userId}/approve`, { method: 'POST' });
        showNotification('EO approved', 'success');
        loadPendingEOApprovals();
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

// NEW
async function rejectEOAdmin(userId) {
    if (!confirm('Reject this EO account?')) return;
    try {
        await apiFetch(`/admin/eo/${userId}/reject`, { method: 'POST' });
        showNotification('EO rejected', 'success');
        loadPendingEOApprovals();
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

async function loadDashboardStats() {
    try {
        const response = await apiFetch('/admin/dashboard');
        const data = response.data;

        document.getElementById('totalEvents').textContent = data.total_events || 0;
        document.getElementById('pendingEvents').textContent = data.pending_events || 0;
        document.getElementById('totalUsers').textContent = data.total_users || 0;
        document.getElementById('totalOrders').textContent = data.orders?.total_orders || 0;
        document.getElementById('totalRevenue').textContent = formatCurrency(data.orders?.total_revenue || 0);
        document.getElementById('paidOrders').textContent = data.orders?.paid_count || 0;
        document.getElementById('pendingOrders').textContent = data.orders?.pending_count || 0;
        document.getElementById('expiredOrders').textContent = data.orders?.expired_count || 0;
    } catch (error) {
        console.error('Failed to load dashboard stats:', error);
        showAlert('Failed to load dashboard statistics', 'error');
    }
}

async function loadAdminEvents() {
    const container = document.getElementById('adminEvents');
    showLoading(container);

    try {
        const url = (adminEventsFilter === 'pending')
            ? '/admin/events/pending'
            : '/admin/events';

        const response = await apiFetch(url);
        const events = response.data || [];

        if (events.length === 0) {
            container.innerHTML = `
                <div class="text-center" style="padding: 40px;">
                    <p class="text-muted">No events found.</p>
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
                            <th>Creator</th>
                            <th>Date</th>
                            <th>Docs</th> <!-- NEW -->
                            <th>Tickets</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${events.map(event => createAdminEventRow(event)).join('')}
                    </tbody>
                </table>
            </div>
        `;
    } catch (error) {
        container.innerHTML = `
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>Failed to load events.</span>
            </div>
        `;
    }
}

function createAdminEventRow(event) {
    const ticketTypes = event.ticket_types || [];
    const totalTickets = ticketTypes.reduce((sum, t) => sum + parseInt(t.total_quota || 0), 0);
    const soldTickets = ticketTypes.reduce((sum, t) => sum + (parseInt(t.total_quota || 0) - parseInt(t.available_stock || 0)), 0);
    const creatorName = event.creator_name || 'Admin';
    const region = event.region || '-';
    const status = event.status || 'approved';

    let statusBadge = '';
    if (status === 'pending') {
        statusBadge = '<span class="badge badge-pending"><i class="fas fa-clock"></i> Pending</span>';
    } else if (status === 'approved') {
        statusBadge = '<span class="badge badge-paid"><i class="fas fa-check"></i> Approved</span>';
    } else {
        statusBadge = '<span class="badge badge-expired"><i class="fas fa-times"></i> Rejected</span>';
    }

    const proposalLink = event.proposal_document
        ? `<a href="${escapeHtml(event.proposal_document)}" target="_blank" rel="noopener">Proposal</a>`
        : `<span class="text-muted">Proposal: -</span>`;

    const ktpLink = event.responsible_ktp
        ? `<a href="${escapeHtml(event.responsible_ktp)}" target="_blank" rel="noopener">KTP</a>`
        : `<span class="text-muted">KTP: -</span>`;

    // Optional (if you still keep SK in your flow)
    const skLink = event.sk_document
        ? `<a href="${escapeHtml(event.sk_document)}" target="_blank" rel="noopener">SK</a>`
        : '';

    const docsHtml = `
        <div style="display:flex; flex-direction:column; gap:6px;">
            <div>${proposalLink}</div>
            <div>${ktpLink}</div>
            ${skLink ? `<div>${skLink}</div>` : ''}
        </div>
    `;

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
            <td class="text-muted">${escapeHtml(creatorName)}</td>
            <td>${formatDate(event.event_date, { weekday: undefined })}</td>

            <!-- NEW -->
            <td>${docsHtml}</td>

            <td>
                <span style="color: var(--accent-cyan);">${soldTickets}</span> / ${totalTickets}
            </td>
            <td>${statusBadge}</td>
            <td>
                ${status === 'pending' ? `
                    <button class="btn btn-ghost btn-sm"
                            onclick="approveEventAdmin(${event.id})"
                            title="Approve"
                            style="color: var(--success);">
                        <i class="fas fa-check"></i>
                    </button>
                    <button class="btn btn-ghost btn-sm"
                            onclick="rejectEventAdmin(${event.id})"
                            title="Reject"
                            style="color: var(--warning);">
                        <i class="fas fa-times"></i>
                    </button>
                ` : ''}

                <!-- Only Delete allowed for Admin (always available) -->
                <button class="btn btn-ghost btn-sm"
                        onclick="deleteEventAdmin(${event.id})"
                        title="Delete"
                        style="color: var(--error);">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
}

// NEW: approve/reject (moderation only)
async function approveEventAdmin(eventId) {
    if (!confirm('Approve this event?')) return;
    try {
        await apiFetch(`/admin/events/${eventId}/approve`, { method: 'POST' });
        showNotification('Event approved', 'success');
        loadAdminEvents();
        loadDashboardStats();
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

async function rejectEventAdmin(eventId) {
    if (!confirm('Reject this event?')) return;
    try {
        await apiFetch(`/admin/events/${eventId}/reject`, { method: 'POST' });
        showNotification('Event rejected', 'success');
        loadAdminEvents();
        loadDashboardStats();
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

async function deleteEventAdmin(eventId) {
    if (!confirm('Delete this event? This action cannot be undone.')) return;
    try {
        await apiFetch(`/admin/events/${eventId}`, { method: 'DELETE' });
        showNotification('Event deleted', 'success');
        loadAdminEvents();
        loadDashboardStats();
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

async function loadAdminOrders() {
    const container = document.getElementById('adminOrders');
    showLoading(container);

    try {
        const statusFilter = document.getElementById('orderStatusFilter');
        const status = statusFilter ? statusFilter.value : '';
        const url = status ? `/admin/orders?status=${status}` : '/admin/orders';
        const response = await apiFetch(url);
        const orders = response.data || [];

        if (orders.length === 0) {
            container.innerHTML = `
                <div class="text-center" style="padding: 40px;">
                    <p class="text-muted">No orders found.</p>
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
                <span>Failed to load orders.</span>
            </div>
        `;
    }
}

// Issue #10: Remove role column from users
async function loadAdminUsers() {
    const container = document.getElementById('adminUsers');
    showLoading(container);

    try {
        const response = await apiFetch('/admin/users');
        const users = response.data || [];

        if (users.length === 0) {
            container.innerHTML = `
                <div class="text-center" style="padding: 40px;">
                    <p class="text-muted">No users found.</p>
                </div>
            `;
            return;
        }

        container.innerHTML = `
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Registered</th>
                            <th>Total Orders</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${users.map(user => `
                            <tr>
                                <td>${user.id}</td>
                                <td style="font-weight: 500;">${escapeHtml(user.full_name)}</td>
                                <td>${escapeHtml(user.email)}</td>
                                <td class="text-muted" style="font-size: 0.85rem;">${formatDate(user.created_at, { weekday: undefined })}</td>
                                <td>${user.total_orders || 0}</td>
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
                <span>Failed to load users.</span>
            </div>
        `;
    }
}

function filterOrders() {
    loadAdminOrders();
}