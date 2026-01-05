<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Auth.php';

if (!Auth::isLoggedIn()) {
    header('Location: /login?redirect=/eo');
    exit;
}

$user = Auth::getUser();

if ($user['role'] === 'admin') {
    header('Location: /admin');
    exit;
}
if ($user['role'] === 'user') {
    header('Location: /dashboard');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Organizer Dashboard - Tick'n Go</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <a href="/" class="sidebar-logo">Tick'n Go</a>
            
            <ul class="sidebar-nav">
                <li>
                    <a href="#" class="active" data-section="myevents">
                        <i class="fas fa-calendar"></i>
                        <span>My Events</span>
                    </a>
                </li>
                <li>
                    <a href="#" data-section="create">
                        <i class="fas fa-plus-circle"></i>
                        <span>Create Event</span>
                    </a>
                </li>
                <li>
                    <a href="#" data-section="orders">
                        <i class="fas fa-shopping-cart"></i>
                        <span>My Orders</span>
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
                    <div class="badge badge-pending" style="margin-bottom: 8px;">Event Organizer</div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <div class="text-muted" style="font-size: 0.85rem;"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <div class="alert-container"></div>

            <!-- My Events Section -->
            <section id="myeventsSection" class="eo-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
                    <div>
                        <h1 style="font-size: 2rem; margin-bottom: 8px;">My Events</h1>
                        <p class="text-muted">Manage your created events.</p>
                    </div>
                    <button class="btn btn-primary" onclick="showSection('create')">
                        <i class="fas fa-plus"></i> Create New Event
                    </button>
                </div>

                <div id="eoEvents">
                    <div class="loading"><div class="spinner"></div></div>
                </div>
            </section>

            <!-- Create Event Section -->
            <section id="createSection" class="eo-section hidden">
                <div style="margin-bottom: 32px;">
                    <h1 id="createFormTitle" style="font-size: 2rem; margin-bottom: 8px;">Create New Event</h1>
                    <p class="text-muted">Fill in the details to create a new event. Events require admin approval before going live.</p>
                </div>

                <div class="card" style="max-width: 800px;">
                    <div class="card-body">
                        <form id="createEventForm">
                            <div class="form-group">
                                <label class="form-label" for="newEventTitle">Event Title *</label>
                                <input type="text" id="newEventTitle" name="title" class="form-input" placeholder="Enter event title" required>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                <div class="form-group">
                                    <label class="form-label" for="newEventDate">Event Date & Time *</label>
                                    <input type="datetime-local" id="newEventDate" name="event_date" class="form-input" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="newEventRegion">Region *</label>
                                    <select id="newEventRegion" name="region" class="form-input form-select">
                                        <option value="Jakarta">Jakarta</option>
                                        <option value="Jogja">Jogja</option>
                                        <option value="Bandung">Bandung</option>
                                        <option value="Surabaya">Surabaya</option>
                                        <option value="Bali">Bali</option>
                                        <option value="Tangerang">Tangerang</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="newEventVenue">Venue *</label>
                                <input type="text" id="newEventVenue" name="venue" class="form-input" placeholder="Enter venue" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="newEventDescription">Description</label>
                                <textarea id="newEventDescription" name="description" class="form-input" rows="4" placeholder="Describe your event..."></textarea>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="newEventBanner">Banner Image URL</label>
                                <input type="url" id="newEventBanner" name="banner_image" class="form-input" placeholder="https://...">
                            </div>

                            <hr style="border-color: var(--border-color); margin: 24px 0;">

                            <h4 style="margin-bottom: 16px;">Ticket Types</h4>
                            <div id="ticketTypesContainer"></div>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="addTicketTypeField()" style="margin-bottom: 24px;">
                                <i class="fas fa-plus"></i> Add Ticket Type
                            </button>

                            <button type="submit" id="createFormSubmitBtn" class="btn btn-primary btn-block btn-lg">
                                <i class="fas fa-paper-plane"></i> Submit Event for Approval
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <!-- Orders Section -->
            <section id="ordersSection" class="eo-section hidden">
                <div style="margin-bottom: 32px;">
                    <h1 style="font-size: 2rem; margin-bottom: 8px;">Orders for My Events</h1>
                    <p class="text-muted">View orders for your events.</p>
                </div>

                <div id="eoOrders">
                    <div class="loading"><div class="spinner"></div></div>
                </div>
            </section>
        </main>
    </div>

    <!-- Ticket Modal -->
    <div id="eoTicketModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3 id="eoTicketModalTitle">Manage Tickets</h3>
                <button class="modal-close" onclick="closeEOTicketModal()">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="eoTicketEventId">
                
                <div id="eoTicketsList" class="ticket-types" style="margin-bottom: 24px;"></div>

                <h4 style="margin-bottom: 16px;">Add New Ticket Type</h4>
                <div class="form-group">
                    <label class="form-label">Ticket Name</label>
                    <input type="text" id="eoNewTicketName" class="form-input" placeholder="e.g., VIP, Regular">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label class="form-label">Price (IDR)</label>
                        <input type="number" id="eoNewTicketPrice" class="form-input" placeholder="500000">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Total Quota</label>
                        <input type="number" id="eoNewTicketQuota" class="form-input" placeholder="1000">
                    </div>
                </div>
                <button type="button" class="btn btn-primary btn-block" onclick="addEOTicketType()">
                    <i class="fas fa-plus"></i> Add Ticket Type
                </button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeEOTicketModal()">Close</button>
            </div>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/eo.js"></script>
</body>
</html>
