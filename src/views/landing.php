<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Auth.php';

Auth::startSession();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tick'n Go - Your Gateway to Unforgettable Events</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="/" class="logo">Tick'n Go</a>
            <ul class="nav-links">
                <li><a href="#events">Events</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#footer">Support</a></li>
            </ul>
            <div class="nav-auth"></div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <span class="hero-badge">
                    <i class="fas fa-ticket-alt"></i>
                    Secure Ticketing Platform
                </span>
                <h1 class="hero-title">Your Gateway to Unforgettable Events</h1>
                <p class="hero-subtitle">
                    Discover concerts, festivals, tech conferences, and more. 
                    Book your tickets securely with QR code e-tickets and anti-scalping protection.
                </p>
                <div class="hero-actions">
                    <a href="#events" class="btn btn-primary btn-lg">
                        <i class="fas fa-search"></i> Browse Events
                    </a>
                    <a href="/register" class="btn btn-outline btn-lg">
                        <i class="fas fa-user-plus"></i> Sign Up Free
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Events Section -->
    <section id="events" class="section">
        <div class="container">
            <div style="text-align: center; margin-bottom: 48px;">
                <h2 style="font-size: 2.5rem; margin-bottom: 16px;">All Events</h2>
                <p class="text-muted">Explore events across Indonesia</p>
            </div>

            <!-- Filters -->
            <div style="display: flex; gap: 16px; max-width: 700px; margin: 0 auto 40px; flex-wrap: wrap;">
                <form id="searchForm" style="flex: 1; min-width: 200px;">
                    <div style="position: relative;">
                        <input type="text" class="form-input" placeholder="Search events..." style="padding-left: 48px;">
                        <i class="fas fa-search" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                    </div>
                </form>
                <div id="regionFilter" style="min-width: 150px;">
                    <!-- Will be populated by JS -->
                </div>
            </div>

            <div id="eventsGrid" class="events-grid">
                <div class="loading">
                    <div class="spinner"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="section" style="background: var(--bg-secondary);">
        <div class="container">
            <div style="text-align: center; margin-bottom: 48px;">
                <h2 style="font-size: 2.5rem; margin-bottom: 16px;">Why Tick'n Go?</h2>
                <p class="text-muted">Secure, fair, and easy ticket booking</p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px;">
                <div class="card">
                    <div class="card-body" style="text-align: center;">
                        <div style="width: 64px; height: 64px; background: rgba(139, 92, 246, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                            <i class="fas fa-shield-alt" style="font-size: 1.5rem; color: var(--accent-purple);"></i>
                        </div>
                        <h3 style="margin-bottom: 12px;">Anti-Scalping Protection</h3>
                        <p class="text-muted">NIK verification ensures fair ticket distribution.</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body" style="text-align: center;">
                        <div style="width: 64px; height: 64px; background: rgba(6, 182, 212, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                            <i class="fas fa-qrcode" style="font-size: 1.5rem; color: var(--accent-cyan);"></i>
                        </div>
                        <h3 style="margin-bottom: 12px;">QR Code E-Tickets</h3>
                        <p class="text-muted">Instant digital tickets with unique QR codes.</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body" style="text-align: center;">
                        <div style="width: 64px; height: 64px; background: rgba(236, 72, 153, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                            <i class="fas fa-lock" style="font-size: 1.5rem; color: var(--accent-pink);"></i>
                        </div>
                        <h3 style="margin-bottom: 12px;">Secure Checkout</h3>
                        <p class="text-muted">Stock locking prevents overselling.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- NEW: FAQ / "Have a question" section (acts like a page inside landing) -->
    <section id="faq" class="section" style="background: var(--bg-secondary);">
        <div class="container">
            <div style="text-align: center; margin-bottom: 48px;">
                <h2 style="font-size: 2.5rem; margin-bottom: 16px;">Have a question?</h2>
                <p class="text-muted">Quick answers to common questions.</p>
            </div>

            <div style="max-width: 900px; margin: 0 auto; display: grid; gap: 16px;">
                <details class="card" style="overflow: hidden;">
                    <summary class="card-body" style="cursor: pointer; display:flex; align-items:center; justify-content:space-between; gap:16px;">
                        <span style="font-weight: 700;">How do I buy tickets?</span>
                        <span class="text-muted" style="font-size: 0.9rem;">Click to expand</span>
                    </summary>
                    <div class="card-body" style="padding-top: 0;">
                        <p class="text-muted">
                            Open an event, choose a ticket type, set quantity, then proceed to checkout. You must add a payment method in your dashboard first.
                        </p>
                    </div>
                </details>

                <details class="card" style="overflow: hidden;">
                    <summary class="card-body" style="cursor: pointer; display:flex; align-items:center; justify-content:space-between; gap:16px;">
                        <span style="font-weight: 700;">How are fees and tax calculated?</span>
                        <span class="text-muted" style="font-size: 0.9rem;">Click to expand</span>
                    </summary>
                    <div class="card-body" style="padding-top: 0;">
                        <p class="text-muted">
                            Platform fee is 6% per ticket and tax is 11% per ticket (applied on ticket price + platform fee). The total shown at checkout includes both.
                        </p>
                    </div>
                </details>

                <details class="card" style="overflow: hidden;">
                    <summary class="card-body" style="cursor: pointer; display:flex; align-items:center; justify-content:space-between; gap:16px;">
                        <span style="font-weight: 700;">Where is my ticket after payment?</span>
                        <span class="text-muted" style="font-size: 0.9rem;">Click to expand</span>
                    </summary>
                    <div class="card-body" style="padding-top: 0;">
                        <p class="text-muted">
                            After payment is confirmed, your QR e-ticket is available in <strong>Dashboard → My Tickets</strong>. You can also download a PDF ticket.
                        </p>
                    </div>
                </details>

            <div style="text-align:center; margin-top: 28px;">
                <a href="https://mail.google.com/mail/?view=cm&fs=1&to=papijahat@gmail.com"
                   class="btn btn-primary"
                   target="_blank" rel="noopener">
                    <i class="fas fa-envelope"></i> Contact us
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="footer" class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <div class="logo">Tick'n Go</div>
                    <p>Your gateway to unforgettable events.</p>
                </div>

                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="#events">Browse Events</a></li>
                        <li><a href="/login">Login</a></li>
                        <li><a href="/register">Register</a></li>
                    </ul>
                </div>

                <div class="footer-links">
                    <h4>For Organizers</h4>
                    <ul>
                        <li><a href="/register">Create Account</a></li>
                        <li><a href="/eo">Dashboard</a></li>
                    </ul>
                </div>

                <div class="footer-links">
                    <h4>Support</h4>
                    <ul>
                        <li>
                            <a href="https://mail.google.com/mail/?view=cm&fs=1&to=papijahat@gmail.com"
                               target="_blank" rel="noopener">
                                Contact us
                            </a>
                        </li>
                        <li><a href="#faq">Have a question</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <div>&copy; 2025 Tick'n Go. All rights reserved.</div>
            </div>
        </div>
    </footer>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/events.js"></script>
</body>
</html>
