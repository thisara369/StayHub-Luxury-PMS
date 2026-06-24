<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StayHub Resort | Luxury Oceanfront Escape & Reservation Console</title>
    <meta name="description" content="Securely browse and book high-end, Deluxe, Suite, and Standard rooms with real-time dynamic pricing.">
    <!-- CSS Custom Styles -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- Floating Sticky Glass Header -->
    <header>
        <div class="container header-container">
            <a href="index.php" class="logo">
                🏢 Stay<span>Hub</span>
            </a>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="#catalog-section">Rooms & Suites</a>
                <a href="#insider-section">Amenities</a>
                <a href="dashboard.php">Staff Dashboard</a>
                
                <!-- Live Multi-Currency Converter Dropdown -->
                <select id="currency-select" class="currency-select" title="Switch Pricing Currency">
                    <option value="USD">USD ($)</option>
                    <option value="LKR">LKR (Rs.)</option>
                    <option value="EUR">EUR (€)</option>
                </select>
                
                <button id="theme-toggle" class="btn-theme" title="Toggle Theme">☀️</button>
            </div>
        </div>
    </header>

    <!-- Oversized Immersive Resort Hero Sector -->
    <section class="hero-sector">
        <div class="hero-geometric-background">
            <div class="geo-blob color-1"></div>
            <div class="geo-blob color-2"></div>
        </div>
        
        <div class="container hero-content" style="padding-bottom: 3rem;">
            <div class="hero-badge">✨ An Editorial Sanctuary</div>
            <h1>A Coastal Haven of Absolute Serenity</h1>
            <p>Indulge in a world-class sanctuary where architectural excellence meets tailored convenience. Find your perfect reservation in seconds.</p>
        </div>
    </section>
    
    <!-- Overlapping Booking Search Console -->
    <div class="floating-reservation-bar">
        <div class="res-field">
            <label for="hero-check-in">📅 Check-In</label>
            <input type="date" id="hero-check-in" class="res-control">
        </div>
        <div class="res-field">
            <label for="hero-check-out">📅 Check-Out</label>
            <input type="date" id="hero-check-out" class="res-control">
        </div>
        <div class="res-field">
            <label for="hero-type">👑 Room Class</label>
            <select id="hero-type" class="res-control">
                <option value="">All Tiers</option>
                <option value="Standard">Standard</option>
                <option value="Deluxe">Deluxe</option>
                <option value="Suite">Suite</option>
            </select>
        </div>
        <button id="hero-check-btn" class="btn btn-primary res-btn">
            Search Rooms
        </button>
    </div>

    <!-- Catalog Section -->
    <main id="catalog-section" class="container" style="padding-top: 7rem;">
        
        <div class="section-header text-center">
            <h2 id="catalog-title">Luxury Living Selections</h2>
            <p>Refine your search with live filters. Real-time seasonal multipliers will automatically calculate upon selecting calendar stay intervals.</p>
        </div>

        <!-- Advanced Filter Console -->
        <section class="advanced-filter-panel">
            <div class="advanced-filter-grid">
                <div class="form-group">
                    <label for="filter-type">Filter Room Type</label>
                    <select id="filter-type" class="form-control">
                        <option value="">All Tiers</option>
                        <option value="Standard">Standard</option>
                        <option value="Deluxe">Deluxe</option>
                        <option value="Suite">Suite</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="filter-max-price">Max Nightly Price</label>
                    <input type="number" id="filter-max-price" class="form-control" placeholder="No limit" min="0">
                </div>

                <div class="form-group">
                    <label for="filter-check-in">Check-In</label>
                    <input type="date" id="filter-check-in" class="form-control">
                </div>

                <div class="form-group">
                    <label for="filter-check-out">Check-Out</label>
                    <input type="date" id="filter-check-out" class="form-control">
                </div>
            </div>
            <div style="display:flex; justify-content:flex-end; margin-top:1.25rem;">
                <button id="reset-filters" class="btn btn-secondary">Clear Filters</button>
            </div>
        </section>

        <!-- Room Showcase Grid -->
        <section id="rooms-container" class="rooms-grid">
            <!-- Dynamically populated by app.js -->
        </section>

        <!-- Asymmetric Editorial Highlight Blocks -->
        <section id="insider-section" class="insider-section">
            <div class="section-header text-center" style="margin-bottom: 5rem;">
                <h2>Resort Highlights</h2>
                <p>Bespoke privileges designed to elevate your stay to an art form.</p>
            </div>
            
            <div class="highlight-container">
                <!-- Highlight 1: Ocean Infinity Pool -->
                <div class="highlight-row">
                    <div class="highlight-image-block pool"></div>
                    <div class="highlight-text">
                        <span class="highlight-tag">Wellness</span>
                        <h3>Infinite Ocean Pool</h3>
                        <p>Swim to the edge of the sky in our heated oceanfront infinity pool. Featuring panoramic sunset views, private cabanas, and a dedicated pool butler service serving premium organic mocktails.</p>
                    </div>
                </div>
                
                <!-- Highlight 2: Wellness Spa -->
                <div class="highlight-row">
                    <div class="highlight-image-block spa"></div>
                    <div class="highlight-text">
                        <span class="highlight-tag">Rejuvenate</span>
                        <h3>Heavenly Wellness Spa</h3>
                        <p>Discover an oasis of absolute calm. Our professional therapist crew offers tailored body therapies, hot basalt stone saunas, and indoor thermal mineral springs to restore your energy.</p>
                    </div>
                </div>
                
                <!-- Highlight 3: Rooftop Lounge -->
                <div class="highlight-row">
                    <div class="highlight-image-block lounge"></div>
                    <div class="highlight-text">
                        <span class="highlight-tag">Gastronomy</span>
                        <h3>Rooftop Bar & Lounge</h3>
                        <p>Savor Michelin-star culinary creations and artisan cocktails under the stars. Our rooftop lounge features alternating acoustic jazz nights and unmatched 360-degree ocean views.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonials Section -->
        <section class="testimonials-section">
            <div class="section-header text-center">
                <h2>Guest Testimonials</h2>
                <p>Hear from travelers who experienced the luxury of StayHub.</p>
            </div>
            
            <div class="testimonial-deck">
                <div class="testimonial-card">
                    <div class="stars">⭐⭐⭐⭐⭐</div>
                    <p>"An absolute masterpiece of design. The real-time pricing calculator is incredibly convenient and the Deluxe multipliers are fully justified by the level of service!"</p>
                    <div class="profile-block">
                        <div class="profile-avatar">EB</div>
                        <div>
                            <h4>Elon Barker</h4>
                            <span>Tech Executive</span>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <div class="stars">⭐⭐⭐⭐⭐</div>
                    <p>"StayHub's check-out and billing processes are lightning-fast. The staff dashboard toggling meant my room was ready immediately. Superb service!"</p>
                    <div class="profile-block">
                        <div class="profile-avatar">SM</div>
                        <div>
                            <h4>Sofia Moretti</h4>
                            <span>Fashion Designer</span>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <div class="stars">⭐⭐⭐⭐⭐</div>
                    <p>"A flawless booking interface. Checked in within minutes, the Wi-Fi is super fast, and the Suite's infinity pool access is simply spectacular."</p>
                    <div class="profile-block">
                        <div class="profile-avatar">DK</div>
                        <div>
                            <h4>David K.</h4>
                            <span>Capital Advisor</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Interactive FAQ Accordion Block -->
        <section class="faq-section">
            <div class="section-header text-center">
                <h2>Frequently Asked Questions</h2>
                <p>All you need to know about your luxury experience at StayHub.</p>
            </div>
            
            <div class="faq-accordion">
                <div class="faq-item">
                    <div class="faq-question">What are the standard Check-in and Check-out times?</div>
                    <div class="faq-answer">
                        Check-in is available starting at 3:00 PM, and check-out is scheduled by 12:00 PM noon. If you require early check-in or late check-out options, please reach out to our concierge desk in advance to arrange schedules.
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">How does seasonal peak pricing affect my stay?</div>
                    <div class="faq-answer">
                        During periods of high demand (such as the summer and winter holidays), certain room classes are subject to a rate multiplier to reflect peak occupancy seasons. This rate multiplier is applied night-by-night and will be fully detailed in your check-out quotation breakdown.
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">What is your reservation cancellation policy?</div>
                    <div class="faq-answer">
                        We offer complimentary cancellation up to 48 hours prior to your scheduled check-in date. Cancellations made within 48 hours of check-in may be subject to a fee equivalent to a one-night room rate.
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">Is secure guest parking available on site?</div>
                    <div class="faq-answer">
                        Yes! Complimentary valet parking and secure self-parking garages are fully available for all checked-in guests. We also provide modern electric vehicle (EV) charging stations free of charge.
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer style="background-color:var(--bg-secondary); border-top:1px solid var(--border-color); padding: 3rem 0; margin-top: 5rem;">
        <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1.5rem;">
            <div>
                <a href="index.php" class="logo" style="margin-bottom:0.5rem;">🏢 Stay<span>Hub</span></a>
                <p style="color:var(--text-muted); font-size:0.85rem;">Luxury Booking & Property Management Ecosystem</p>
            </div>
            <p style="color:var(--text-muted); font-size:0.85rem;">&copy; 2026 StayHub Inc. All rights reserved.</p>
        </div>
    </footer>

    <!-- Customer Booking Modal -->
    <div id="booking-modal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h2 style="font-size: 1.5rem; font-weight:700;">Secure Checkout</h2>
                <button class="modal-close">&times;</button>
            </div>
            
            <form id="confirm-booking-form">
                <div style="background-color: var(--bg-tertiary); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); margin-bottom: 1.5rem;">
                    <div style="font-size:0.8rem; text-transform:uppercase; font-weight:600; color:var(--text-secondary); letter-spacing:0.05em;">Chamber Reservation</div>
                    <div style="font-size:1.3rem; font-weight:800; color:var(--text-primary); margin-top:0.25rem;">
                        Room <span id="modal-room-number">-</span> (<span id="modal-room-type">-</span>)
                    </div>
                    <div style="font-size:0.9rem; color:var(--text-secondary); margin-top:0.25rem;">
                        Base Price: <span id="modal-base-price">0.00</span>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label for="guest-name">Full Name</label>
                    <input type="text" id="guest-name" class="form-control" required placeholder="John Doe">
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label for="guest-email">Email Address</label>
                    <input type="email" id="guest-email" class="form-control" required placeholder="john@example.com">
                </div>

                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label for="guest-phone">Phone Number</label>
                    <input type="tel" id="guest-phone" class="form-control" required placeholder="+1 (555) 012-3456">
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group">
                        <label for="booking-check-in">Check-In</label>
                        <input type="date" id="booking-check-in" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="booking-check-out">Check-Out</label>
                        <input type="date" id="booking-check-out" class="form-control" required>
                    </div>
                </div>

                <!-- Live Dynamic Pricing Breakdown Quote -->
                <div id="quote-breakdown">
                    <!-- Populated dynamically -->
                </div>

                <div class="modal-footer">
                    <button type="button" id="cancel-booking" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">Confirm Reservation</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notification Wrapper -->
    <div id="toast-container" class="toast-container"></div>

    <!-- Javascript Handlers -->
    <script src="assets/js/app.js"></script>
    <script>
        // FAQ Accordion Trigger
        document.addEventListener('DOMContentLoaded', () => {
            const faqQuestions = document.querySelectorAll('.faq-question');
            faqQuestions.forEach(q => {
                q.addEventListener('click', () => {
                    const item = q.parentElement;
                    const isActive = item.classList.contains('active');
                    
                    // Close all other accordions for a premium experience
                    document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('active'));
                    
                    if (!isActive) {
                        item.classList.add('active');
                    }
                });
            });
        });
    </script>
</body>
</html>
