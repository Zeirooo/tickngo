/**
 * Tick'n Go - Main JavaScript v3.0
 * API utilities and common functions
 */

const API_BASE = '/api';

/**
 * Fetch wrapper with error handling
 */
async function apiFetch(endpoint, options = {}) {
	const method = (options.method || 'GET').toUpperCase();

	// CHANGED: for EO create-event always force multipart FormData
	if (method === 'POST' && endpoint === '/eo/events') {
		const fd = buildEOCreateEventFormData(options.body);
		const nextOptions = {
			...options,
			body: fd,
			headers: stripContentTypeHeader(options.headers || {}),
		};

		// NOTE: continue using the normal fetch logic below with nextOptions
		options = nextOptions;
	}

	const defaultOptions = {
		headers: {},
		credentials: 'include',
	};

	// CHANGED: default JSON header only when NOT sending FormData
	if (!(options.body instanceof FormData)) {
		defaultOptions.headers['Content-Type'] = 'application/json';
	}

	const config = {
		...defaultOptions,
		...options,
		headers: {
			...defaultOptions.headers,
			...(options.headers || {}),
		},
	};

	// CHANGED: if FormData, ensure no Content-Type is set
	if (config.body instanceof FormData) {
		config.headers = stripContentTypeHeader(config.headers);
	}

	try {
		const response = await fetch(`${API_BASE}${endpoint}`, config);
		const data = await response.json();

		if (!response.ok) {
			throw new Error(data.error || 'An error occurred');
		}

		return data;
	} catch (error) {
		console.error('API Error:', error);
		throw error;
	}
}

/**
 * Format currency (IDR)
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(amount);
}

/**
 * Format date
 */
function formatDate(dateString, options = {}) {
    const defaultOptions = {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    };
    return new Date(dateString).toLocaleDateString('id-ID', { ...defaultOptions, ...options });
}

/**
 * Format time
 */
function formatTime(dateString) {
    return new Date(dateString).toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

/**
 * Show alert message
 */
function showAlert(message, type = 'info', container = null) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;

    const targetContainer = container || document.querySelector('.alert-container') || document.body;
    targetContainer.insertBefore(alertDiv, targetContainer.firstChild);

    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

/**
 * Show notification toast
 */
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 16px 24px;
        background: ${type === 'success' ? 'rgba(34, 197, 94, 0.95)' : type === 'error' ? 'rgba(239, 68, 68, 0.95)' : 'rgba(59, 130, 246, 0.95)'};
        color: white;
        border-radius: 8px;
        display: flex;
        align-items: center;
        gap: 12px;
        z-index: 10000;
        animation: slideIn 0.3s ease;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

/**
 * Show loading spinner
 */
function showLoading(container) {
    if (container) {
        container.innerHTML = `
            <div class="loading">
                <div class="spinner"></div>
            </div>
        `;
    }
}

/**
 * Timer countdown
 */
function startCountdown(elementId, seconds, onExpire) {
    const element = document.getElementById(elementId);
    if (!element) return;

    let remaining = seconds;

    function updateTimer() {
        const minutes = Math.floor(remaining / 60);
        const secs = remaining % 60;
        element.textContent = `${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;

        if (remaining <= 0) {
            clearInterval(interval);
            if (onExpire) onExpire();
        }
        remaining--;
    }

    updateTimer();
    const interval = setInterval(updateTimer, 1000);

    return interval;
}

/**
 * Check authentication status
 */
async function checkAuth() {
    try {
        const response = await apiFetch('/auth/me');
        return response.user;
    } catch (error) {
        return null;
    }
}

/**
 * Update navbar based on auth status
 */
async function updateNavbar() {
    const user = await checkAuth();
    const navAuth = document.querySelector('.nav-auth');
    
    if (!navAuth) return;

    if (user) {
        let dashboardLink = '/dashboard';
        if (user.role === 'admin') dashboardLink = '/admin';
        else if (user.role === 'eo') dashboardLink = '/eo';
        
        navAuth.innerHTML = `
            <a href="${dashboardLink}" class="btn btn-secondary btn-sm">
                <i class="fas fa-user"></i> Dashboard
            </a>
            <button onclick="confirmLogout()" class="btn btn-ghost btn-sm">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        `;
    } else {
        navAuth.innerHTML = `
            <a href="/login" class="btn btn-ghost">Login</a>
            <a href="/register" class="btn btn-primary">Register</a>
        `;
    }
}

/**
 * Confirm logout (Issue #7)
 */
function confirmLogout() {
    const confirmed = confirm('Are you sure you want to logout?');
    if (confirmed) {
        logout();
    }
}

/**
 * Logout function
 */
async function logout() {
    try {
        await apiFetch('/auth/logout', { method: 'POST' });
        showNotification('Logged out successfully', 'success');
        setTimeout(() => {
            window.location.href = '/';
        }, 500);
    } catch (error) {
        showAlert('Logout failed', 'error');
    }
}

/**
 * Get status badge HTML
 */
function getStatusBadge(status) {
    const statusMap = {
        'PENDING': { class: 'badge-pending', icon: 'clock' },
        'PAID': { class: 'badge-paid', icon: 'check-circle' },
        'EXPIRED': { class: 'badge-expired', icon: 'times-circle' },
        'CANCELLED': { class: 'badge-cancelled', icon: 'ban' },
        'pending': { class: 'badge-pending', icon: 'clock' },
        'approved': { class: 'badge-paid', icon: 'check-circle' },
        'rejected': { class: 'badge-expired', icon: 'times-circle' },
    };

    const config = statusMap[status] || { class: 'badge-pending', icon: 'question' };
    return `<span class="badge ${config.class}"><i class="fas fa-${config.icon}"></i> ${status}</span>`;
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Inject EO Terms & Conditions into Create Event form (when view file isn't directly edited)
 */
function injectEOTermsIntoCreateEventForm() {
    const submitBtn = Array.from(document.querySelectorAll('button[type="submit"], .btn'))
        .find(b => (b.textContent || '').trim().toLowerCase().includes('submit event for approval'));
    if (!submitBtn) return;

    const form = submitBtn.closest('form');
    if (!form) return;

    // If old injected hidden exists (from previous version), remove it so it can't override anything.
    form.querySelectorAll('input[type="hidden"][name="terms_accepted"]').forEach(el => el.remove());

    // Avoid duplicates ONLY if we already have the real checkbox field.
    if (form.querySelector('input[type="checkbox"][name="terms_accepted"]')) return;

    const wrapper = document.createElement('div');
    wrapper.innerHTML = `
        <details class="tng-terms" style="margin-top:16px; margin-bottom:16px;">
            <summary class="btn btn-secondary btn-sm">
                <i class="fas fa-file-contract"></i>
                Terms & Conditions (EO)
            </summary>

            <div class="tng-terms-panel terms-and-conditions"
                 style="max-height: 400px; overflow-y: auto; padding: 20px; background: var(--bg-tertiary); border-radius: var(--radius-md); margin-top: 12px; margin-bottom: 16px;">
                <h3 style="margin-bottom: 16px;">Terms and Conditions for Event Organizers (v1.0)</h3>

                <p style="margin-bottom: 12px;">By creating an event on Tick'n Go, you (the "Event Organizer") agree to the following terms:</p>

                <h4 style="margin-top: 16px; margin-bottom: 8px;">1. Event Creation and Approval</h4>
                <p style="margin-bottom: 12px;">All events submitted by Event Organizers are subject to admin approval before going live on the platform.</p>

                <h4 style="margin-top: 16px; margin-bottom: 8px;">2. Platform Fees</h4>
                <p style="margin-bottom: 12px;">Tick'n Go charges a platform fee of 6% on each ticket sold, plus an additional 11% PPN (Value Added Tax) on the subtotal (ticket price + platform fee).</p>

                <h4 style="margin-top: 16px; margin-bottom: 8px;">3. Event Information</h4>
                <p style="margin-bottom: 12px;">You must provide accurate and complete event information including:</p>
                <ul style="margin-left: 20px; margin-bottom: 12px;">
                    <li>Event title, date, time, and venue</li>
                    <li>Event description and banner image</li>
                    <li>Valid SK (Surat Keputusan) document</li>
                    <li>Event proposal document</li>
                    <li>KTP of event responsible person</li>
                </ul>

                <h4 style="margin-top: 16px; margin-bottom: 8px;">4. Ticket Management</h4>
                <p style="margin-bottom: 12px;">You are responsible for setting appropriate ticket prices, quotas, and types. Once tickets are sold, you cannot modify ticket types or quotas that would affect existing orders.</p>

                <h4 style="margin-top: 16px; margin-bottom: 8px;">5. Cancellation Policy</h4>
                <p style="margin-bottom: 12px;">If you need to cancel or postpone an event, you must notify ticket holders and Tick'n Go admin at least 7 days in advance. You are responsible for issuing refunds to affected customers.</p>

                <h4 style="margin-top: 16px; margin-bottom: 8px;">6. Content Guidelines</h4>
                <p style="margin-bottom: 12px;">Events must not contain:</p>
                <ul style="margin-left: 20px; margin-bottom: 12px;">
                    <li>Illegal, harmful, or offensive content</li>
                    <li>Misleading or false information</li>
                    <li>Content that violates intellectual property rights</li>
                    <li>Discriminatory or hate speech</li>
                </ul>

                <h4 style="margin-top: 16px; margin-bottom: 8px;">7. Liability</h4>
                <p style="margin-bottom: 12px;">Tick'n Go acts as a ticketing platform only. You are solely responsible for the organization, execution, and safety of your events.</p>

                <h4 style="margin-top: 16px; margin-bottom: 8px;">8. Account Termination</h4>
                <p style="margin-bottom: 12px;">Tick'n Go reserves the right to suspend or terminate your Event Organizer account if you violate these terms or engage in fraudulent activities.</p>

                <h4 style="margin-top: 16px; margin-bottom: 8px;">9. Data Privacy</h4>
                <p style="margin-bottom: 12px;">You agree to handle customer data responsibly and in compliance with applicable data protection laws.</p>

                <h4 style="margin-top: 16px; margin-bottom: 8px;">10. Changes to Terms</h4>
                <p style="margin-bottom: 12px;">Tick'n Go may update these terms at any time. Continued use of the platform constitutes acceptance of updated terms.</p>

                <p style="margin-top: 20px; font-weight: 600;">Last updated: December 2025</p>
            </div>

            <!-- CHANGED: this is the submitted field; backend expects string "true" -->
            <label class="tng-terms-accept" style="display:flex; gap:10px; align-items:flex-start; margin: 0 0 16px;">
                <input type="checkbox" name="terms_accepted" value="true" required style="margin-top: 4px;">
                <span class="text-muted">I have read and agree to the Terms & Conditions for Event Organizers.</span>
            </label>
        </details>
    `.trim();

    const termsEl = wrapper.firstElementChild;

    // Insert inside the form so FormData(form) includes it
    form.insertBefore(termsEl, submitBtn);

    // NEW: guard submit/click (many EO pages submit via JS and bypass HTML required validation)
    const mustAccept = (e) => {
        const cb = form.querySelector('input[type="checkbox"][name="terms_accepted"]');
        if (!cb || !cb.checked) {
            e.preventDefault?.();
            e.stopPropagation?.();
            showAlert('You must accept the Terms and Conditions', 'error');
            return false;
        }
        return true;
    };

    // capture submit first
    form.addEventListener('submit', (e) => mustAccept(e), true);
    // also guard direct button click handlers
    submitBtn.addEventListener('click', (e) => mustAccept(e), true);
}

/**
 * Inject EO Required Documents into Create Event form
 */
function injectEORequiredDocsIntoCreateEventForm() {
    // Find submit button used in EO create-event form
    const submitBtn = Array.from(document.querySelectorAll('button[type="submit"], .btn'))
        .find(b => (b.textContent || '').trim().toLowerCase().includes('submit event for approval'));
    if (!submitBtn) return;

    const form = submitBtn.closest('form');
    if (!form) return;

    // Ensure form supports uploads
    if (!form.getAttribute('enctype')) form.setAttribute('enctype', 'multipart/form-data');

    // CHANGED: inject missing inputs (don’t bail out if only 1 exists)
    const hasSK = !!form.querySelector('input[name="sk_document"]');
    const hasProposal = !!form.querySelector('input[name="proposal_document"]');
    const hasKTP = !!form.querySelector('input[name="responsible_ktp"]');
    if (hasSK && hasProposal && hasKTP) return;

    const block = document.createElement('div');
    block.innerHTML = `
        <div class="card" style="margin-top:16px; margin-bottom:16px;">
            <div class="card-body">
                <h3 style="margin-bottom: 12px;"><i class="fas fa-file-upload"></i> Required Documents</h3>
                <p class="text-muted" style="margin-bottom: 16px;">
                    Upload SK document, event Proposal (PDF), and the KTP of the responsible person. Admin will review these before approval.
                </p>

                ${hasSK ? '' : `
                <div class="form-group">
                    <label class="form-label">SK Document</label>
                    <input type="file" name="sk_document" class="form-input" accept="application/pdf,image/*" required>
                    <small class="text-muted">PDF recommended. Image accepted.</small>
                </div>`}

                ${hasProposal ? '' : `
                <div class="form-group">
                    <label class="form-label">Event Proposal (PDF)</label>
                    <input type="file" name="proposal_document" class="form-input" accept="application/pdf" required>
                    <small class="text-muted">PDF only.</small>
                </div>`}

                ${hasKTP ? '' : `
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Responsible Person KTP</label>
                    <input type="file" name="responsible_ktp" class="form-input" accept="image/*,application/pdf" required>
                    <small class="text-muted">Image recommended (JPG/PNG). PDF also accepted.</small>
                </div>`}
            </div>
        </div>
    `.trim();

    form.insertBefore(block.firstElementChild, submitBtn);
}

// NEW: build a reliable FormData for EO create-event, even if the page submits JSON.
function buildEOCreateEventFormData(originalBody) {
	const fd = new FormData();

	// 1) Merge JSON body fields if caller sent JSON
	if (typeof originalBody === 'string') {
		try {
			const obj = JSON.parse(originalBody || '{}');
			Object.keys(obj || {}).forEach((k) => {
				const v = obj[k];
				if (v === undefined || v === null) return;
				fd.append(k, typeof v === 'object' ? JSON.stringify(v) : String(v));
			});
		} catch {
			// ignore
		}
	} else if (originalBody instanceof FormData) {
		// 2) Merge caller FormData fields
		for (const [k, v] of originalBody.entries()) fd.append(k, v);
	}

	// 3) Ensure required files are attached from DOM inputs (works even without a <form>)
	const requiredFileKeys = ['sk_document', 'proposal_document', 'responsible_ktp'];
	for (const key of requiredFileKeys) {
		const input = document.querySelector(`input[type="file"][name="${key}"]`);
		const file = input && input.files && input.files[0] ? input.files[0] : null;

		// If fd already has it, keep it; otherwise attach from the selected file
		if (!fd.has(key) && file) fd.append(key, file);
	}

	// 4) Ensure terms_accepted is always present as string ("true"/"false")
	const cb = document.querySelector('input[type="checkbox"][name="terms_accepted"]');
	if (!fd.has('terms_accepted')) {
		fd.append('terms_accepted', cb && cb.checked ? 'true' : 'false');
	} else {
		fd.set('terms_accepted', cb && cb.checked ? 'true' : 'false');
	}

	return fd;
}

// NEW: strip Content-Type header so browser sets multipart boundary
function stripContentTypeHeader(headers) {
	if (!headers) return headers;
	if (headers instanceof Headers) {
		headers.delete('Content-Type');
		headers.delete('content-type');
		return headers;
	}
	// plain object
	const h = { ...headers };
	delete h['Content-Type'];
	delete h['content-type'];
	return h;
}

// NEW: one robust fetch patch for EO create-event (covers pages that use raw fetch('/api/eo/events', ...))
function patchEOCreateEventFetch() {
	if (window.__tngPatchedEOCreateEventFetchOnce) return;
	window.__tngPatchedEOCreateEventFetchOnce = true;

	const originalFetch = window.fetch.bind(window);

	window.fetch = async (input, init = {}) => {
		try {
			const isReq = (typeof Request !== 'undefined') && (input instanceof Request);
			const url = typeof input === 'string' ? input : (isReq ? input.url : (input?.url || ''));
			const method = ((init && init.method) || (isReq ? input.method : 'GET') || 'GET').toUpperCase();

			if (method === 'POST' && url.includes('/api/eo/events')) {
				const fd = buildEOCreateEventFormData(init.body);

				const nextInit = {
					...init,
					body: fd,
					headers: stripContentTypeHeader(init.headers || {}),
				};

				// If caller used Request object, keep it but override init; otherwise use string URL.
				return originalFetch(input, nextInit);
			}
		} catch {
			// never block fetch
		}

		return originalFetch(input, init);
	};
}

// CHANGED: make old patch functions no-op wrappers (so your existing DOMContentLoaded calls stay fine)
function patchEOCreateEventTermsAccepted() {
	patchEOCreateEventFetch();
}
function patchEOCreateEventMultipart() {
	patchEOCreateEventFetch();
}

// NEW: inject EO analytics widget on /eo
async function injectEOAnalyticsWidget() {
    if (!window.location.pathname.startsWith('/eo')) return;

    // Try to place inside common layouts; fallback to body
    const host =
        document.querySelector('.main-content') ||
        document.querySelector('.main-inner') ||
        document.querySelector('.container') ||
        document.body;

    // Avoid duplicates
    if (document.getElementById('eoAnalyticsCard')) return;

    const card = document.createElement('div');
    card.id = 'eoAnalyticsCard';
    card.className = 'card';
    card.style.marginBottom = '24px';

    card.innerHTML = `
        <div class="card-body">
            <h2 style="margin-bottom: 10px;">Sales Analytics</h2>
            <p class="text-muted" style="margin-bottom: 16px;">
                Tickets sold and profit per event (profit = base ticket revenue, excludes platform fee & tax).
            </p>
            <div id="eoAnalyticsContent"></div>
        </div>
    `.trim();

    host.insertBefore(card, host.firstChild);

    const content = document.getElementById('eoAnalyticsContent');
    showLoading(content);

    try {
        const res = await apiFetch('/eo/analytics/events');
        const rows = res.data || [];

        if (!rows.length) {
            content.innerHTML = `<div class="text-muted">No events found.</div>`;
            return;
        }

        content.innerHTML = `
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Sold</th>
                            <th>EO Profit</th>
                            <th>Platform Fee</th>
                            <th>Tax</th>
                            <th>Gross</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map(r => {
                            const sold = Number(r.tickets_sold || 0);
                            const profit = Number(r.eo_profit || 0);
                            const fee = Number(r.platform_fee_total || 0);
                            const tax = Number(r.tax_total || 0);
                            const gross = Number(r.gross_total || 0);

                            return `
                                <tr>
                                    <td>
                                        <div style="font-weight:600;">${escapeHtml(r.event_title || '')}</div>
                                        <div class="text-muted" style="font-size:0.85rem;">
                                            ${formatDate(r.event_date, { weekday: undefined })} • ${escapeHtml(r.venue || '')}
                                        </div>
                                    </td>
                                    <td><span style="font-weight:700; color: var(--accent-cyan);">${sold}</span></td>
                                    <td style="font-weight:700;">${formatCurrency(profit)}</td>
                                    <td>${formatCurrency(fee)}</td>
                                    <td>${formatCurrency(tax)}</td>
                                    <td style="font-weight:700;">${formatCurrency(gross)}</td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            </div>
        `;
    } catch (e) {
        content.innerHTML = `
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>Failed to load EO analytics.</span>
            </div>
        `;
    }
}

/**
 * Initialize on DOM ready
 */
document.addEventListener('DOMContentLoaded', () => {
	updateNavbar();
	injectEOTermsIntoCreateEventForm();
	injectEORequiredDocsIntoCreateEventForm();
	patchEOCreateEventTermsAccepted();
	patchEOCreateEventMultipart();

    // NEW
    injectEOAnalyticsWidget();

	// CHANGED: both calls now just patch once via wrapper functions above
	patchEOCreateEventTermsAccepted();
	patchEOCreateEventMultipart();

	// Add CSS for notifications
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);
});