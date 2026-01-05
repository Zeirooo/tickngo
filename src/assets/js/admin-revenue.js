document.addEventListener('DOMContentLoaded', () => {
    loadRevenueByEvent();
});

async function loadRevenueByEvent() {
    const container = document.getElementById('adminRevenueByEvent');
    if (!container) return;

    showLoading(container);

    try {
        const response = await apiFetch('/admin/revenue/events');
        const rows = response.data || [];

        if (rows.length === 0) {
            container.innerHTML = `
                <div class="text-center" style="padding: 40px;">
                    <p class="text-muted">No paid revenue yet.</p>
                    <a href="/admin" class="btn btn-secondary mt-2"><i class="fas fa-arrow-left"></i> Back</a>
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
                            <th>Paid Orders</th>
                            <th>Tickets Sold</th>
                            <th class="text-right">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map(r => `
                            <tr>
                                <td>
                                    <a href="/event/${r.event_id}" style="font-weight:700;">
                                        ${escapeHtml(r.title)}
                                    </a>
                                </td>
                                <td><span class="badge" style="background: rgba(139,92,246,0.1); color: var(--accent-purple);">${escapeHtml(r.region || '-')}</span></td>
                                <td class="text-muted">${escapeHtml(r.creator_name || '-')}</td>
                                <td>${r.event_date ? formatDate(r.event_date, { weekday: undefined }) : '-'}</td>
                                <td>${parseInt(r.paid_orders || 0, 10)}</td>
                                <td>${parseInt(r.tickets_sold || 0, 10)}</td>
                                <td class="text-right" style="font-weight:800; color: var(--accent-cyan);">
                                    ${formatCurrency(r.revenue || 0)}
                                </td>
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
                <span>${escapeHtml(error.message || 'Failed to load revenue.')}</span>
            </div>
            <a href="/admin" class="btn btn-secondary mt-2"><i class="fas fa-arrow-left"></i> Back</a>
        `;
    }
}
