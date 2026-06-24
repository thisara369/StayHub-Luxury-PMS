// assets/js/app.js

document.addEventListener('DOMContentLoaded', () => {
    // Theme Switcher Logic
    const themeToggleBtn = document.getElementById('theme-toggle');
    const currentTheme = localStorage.getItem('theme') || 'dark';
    
    document.documentElement.setAttribute('data-theme', currentTheme);
    updateThemeIcon(currentTheme);
    
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const theme = document.documentElement.getAttribute('data-theme');
            const newTheme = theme === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        });
    }

    function updateThemeIcon(theme) {
        if (!themeToggleBtn) return;
        themeToggleBtn.innerHTML = theme === 'light' ? '🌙' : '☀️';
    }

    // Global Storefront State & Currency Configuration
    let selectedRoomId = null;
    let selectedRoomBasePrice = 0.00;
    
    let currentCurrency = 'USD';
    const currencyRates = {
        'USD': { symbol: '$', rate: 1.0 },
        'LKR': { symbol: 'Rs. ', rate: 300.0 },
        'EUR': { symbol: '€', rate: 0.92 }
    };
    
    // DOM Elements
    const roomsContainer = document.getElementById('rooms-container');
    const filterType = document.getElementById('filter-type');
    const filterMaxPrice = document.getElementById('filter-max-price');
    const filterCheckIn = document.getElementById('filter-check-in');
    const filterCheckOut = document.getElementById('filter-check-out');
    const resetFiltersBtn = document.getElementById('reset-filters');

    // Hero Search Console Elements
    const heroCheckIn = document.getElementById('hero-check-in');
    const heroCheckOut = document.getElementById('hero-check-out');
    const heroType = document.getElementById('hero-type');
    const heroCheckBtn = document.getElementById('hero-check-btn');
    
    // Currency Selector Selector
    const currencySelector = document.getElementById('currency-select');
    
    // Booking Modal Elements
    const bookingModal = document.getElementById('booking-modal');
    const modalRoomNumber = document.getElementById('modal-room-number');
    const modalRoomType = document.getElementById('modal-room-type');
    const modalBasePrice = document.getElementById('modal-base-price');
    const modalCloseBtn = document.querySelector('.modal-close');
    const cancelBookingBtn = document.getElementById('cancel-booking');
    const confirmBookingForm = document.getElementById('confirm-booking-form');
    
    // Quote Estimator
    const quoteCheckIn = document.getElementById('booking-check-in');
    const quoteCheckOut = document.getElementById('booking-check-out');
    const quoteBreakdown = document.getElementById('quote-breakdown');

    // Currency Switcher Listener
    if (currencySelector) {
        // Restore from storage if saved
        const savedCurrency = localStorage.getItem('currency') || 'USD';
        currencySelector.value = savedCurrency;
        currentCurrency = savedCurrency;
        
        currencySelector.addEventListener('change', (e) => {
            currentCurrency = e.target.value;
            localStorage.setItem('currency', currentCurrency);
            // Refresh rooms catalog list and calculation quote without page refresh
            fetchRooms();
            if (selectedRoomId) {
                // Update modal base price label
                const rateInfo = currencyRates[currentCurrency];
                const convertedBase = selectedRoomBasePrice * rateInfo.rate;
                modalBasePrice.textContent = `${rateInfo.symbol}${convertedBase.toFixed(2)}`;
                calculateLiveEstimate();
            }
        });
    }

    // Sync Hero search console with filters and scroll
    if (heroCheckBtn) {
        heroCheckBtn.addEventListener('click', () => {
            if (heroCheckIn.value) filterCheckIn.value = heroCheckIn.value;
            if (heroCheckOut.value) filterCheckOut.value = heroCheckOut.value;
            if (heroType.value) filterType.value = heroType.value;
            
            fetchRooms();
            
            const targetSection = document.getElementById('catalog-section');
            if (targetSection) {
                targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }
    
    // Fetch and render rooms
    async function fetchRooms() {
        roomsContainer.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: var(--text-secondary); padding: 3rem;">Loading luxury chambers...</div>';
        
        const params = new URLSearchParams();
        if (filterType.value) params.append('type', filterType.value);
        if (filterMaxPrice.value) params.append('max_price', filterMaxPrice.value);
        if (filterCheckIn.value) params.append('check_in', filterCheckIn.value);
        if (filterCheckOut.value) params.append('check_out', filterCheckOut.value);
        
        try {
            const response = await fetch(`api/rooms.php?${params.toString()}`);
            const result = await response.json();
            
            if (result.success) {
                renderRooms(result.data);
            } else {
                roomsContainer.innerHTML = `<div style="grid-column: 1/-1; text-align: center; color: var(--color-occupied); padding: 3rem;">${result.error}</div>`;
            }
        } catch (error) {
            console.error('Error fetching rooms:', error);
            roomsContainer.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: var(--color-occupied); padding: 3rem;">Failed to load rooms. Please try again.</div>';
        }
    }

    function renderRooms(rooms) {
        if (rooms.length === 0) {
            roomsContainer.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: var(--text-secondary); padding: 4rem;">No matching luxury rooms found for the selected dates or criteria.</div>';
            return;
        }
        
        const rateInfo = currencyRates[currentCurrency];
        
        roomsContainer.innerHTML = rooms.map(room => {
            // Map cleaning state to styling status classes
            let statusClass = 'status-available';
            let statusText = 'Available';
            if (room.cleaning_status === 'Dirty') {
                statusClass = 'status-dirty';
                statusText = 'Maintenance';
            } else if (room.cleaning_status === 'In Progress') {
                statusClass = 'status-inprogress';
                statusText = 'In Progress';
            }

            // Recalculate price in selected currency
            const convertedPrice = parseFloat(room.base_price) * rateInfo.rate;

            return `
                <div class="room-card" data-room-id="${room.id}">
                    <div class="room-image-placeholder" style="background-image: url('${room.image_url || 'assets/images/room-' + room.type.toLowerCase() + '.jpg'}'); background-size: cover; background-position: center;">
                        <div class="room-glass-overlay">
                            <span class="room-badge">${room.type}</span>
                        </div>
                    </div>
                    <div class="room-details">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                            <h3 style="margin-bottom:0;">Room ${room.room_number}</h3>
                            <span class="status-pill ${statusClass}">${statusText}</span>
                        </div>
                        
                        <!-- Upgraded Luxury Amenity Pills -->
                        <div class="room-amenities">
                            <span class="amenity-badge">🌐 Wi-Fi</span>
                            <span class="amenity-badge">🏊 Pool</span>
                            <span class="amenity-badge">🍳 Breakfast</span>
                            <span class="amenity-badge">🛏️ King Bed</span>
                        </div>
                        
                        <div class="room-meta">
                            <div class="room-price">${rateInfo.symbol}${convertedPrice.toFixed(2)} <span>/ night</span></div>
                            <button class="btn btn-primary book-btn" 
                                    data-id="${room.id}" 
                                    data-number="${room.room_number}" 
                                    data-type="${room.type}" 
                                    data-price="${room.base_price}">
                                Reserve Suite
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
        
        // Add click events to book buttons
        document.querySelectorAll('.book-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const roomData = e.target.dataset;
                openBookingModal(roomData);
            });
        });
    }

    // Modal Control
    function openBookingModal(roomData) {
        selectedRoomId = roomData.id;
        selectedRoomBasePrice = parseFloat(roomData.price);
        
        const rateInfo = currencyRates[currentCurrency];
        const convertedBase = selectedRoomBasePrice * rateInfo.rate;
        
        modalRoomNumber.textContent = roomData.number;
        modalRoomType.textContent = roomData.type;
        modalBasePrice.textContent = `${rateInfo.symbol}${convertedBase.toFixed(2)}`;
        
        // Pre-fill check in/out dates if they were set in main filter
        if (filterCheckIn.value) quoteCheckIn.value = filterCheckIn.value;
        if (filterCheckOut.value) quoteCheckOut.value = filterCheckOut.value;
        
        calculateLiveEstimate();
        
        bookingModal.classList.add('active');
    }

    function closeBookingModal() {
        bookingModal.classList.remove('active');
        confirmBookingForm.reset();
        quoteBreakdown.innerHTML = '';
        selectedRoomId = null;
    }

    if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeBookingModal);
    if (cancelBookingBtn) cancelBookingBtn.addEventListener('click', closeBookingModal);
    
    // Live Cost Estimate Calculation
    async function calculateLiveEstimate() {
        const checkInVal = quoteCheckIn.value;
        const checkOutVal = quoteCheckOut.value;
        
        if (!selectedRoomId || !checkInVal || !checkOutVal || checkInVal >= checkOutVal) {
            quoteBreakdown.innerHTML = '';
            return;
        }
        
        quoteBreakdown.innerHTML = '<div style="color: var(--text-muted); font-size: 0.9rem;">Calculating seasonal rate estimate...</div>';
        
        try {
            // Fetch live quote from billing API (Always in base currency USD)
            const response = await fetch(`api/billing.php?action=quote&room_id=${selectedRoomId}&check_in=${checkInVal}&check_out=${checkOutVal}`);
            const result = await response.json();
            
            if (result.success) {
                const data = result.data;
                const rateInfo = currencyRates[currentCurrency];
                
                let breakdownHTML = `
                    <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: 1rem;">
                        <h4 style="font-size: 0.95rem; margin-bottom: 0.5rem; color: var(--text-primary);">Price Breakdown (${currentCurrency}):</h4>
                        <ul style="list-style: none; padding-left: 0; font-size: 0.85rem; color: var(--text-secondary);">
                `;
                
                data.nights_breakdown.forEach(night => {
                    const multText = night.multiplier > 1 ? ` (Seasonal Peak x${night.multiplier})` : '';
                    // Convert night rate
                    const convertedNightPrice = parseFloat(night.price) * rateInfo.rate;
                    breakdownHTML += `
                        <li style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                            <span>${night.date}${multText}</span>
                            <span>${rateInfo.symbol}${convertedNightPrice.toFixed(2)}</span>
                        </li>
                    `;
                });
                
                // Convert subtotal cost
                const convertedSubtotal = parseFloat(data.room_cost_subtotal) * rateInfo.rate;
                
                breakdownHTML += `
                        </ul>
                        <div style="display: flex; justify-content: space-between; margin-top: 0.75rem; font-weight: 700; font-size: 1.05rem; border-top: 1px dashed var(--border-color); padding-top: 0.5rem;">
                            <span>Estimated Total (${data.nights_count} nights):</span>
                            <span style="color: var(--accent-color);">${rateInfo.symbol}${convertedSubtotal.toFixed(2)}</span>
                        </div>
                    </div>
                `;
                
                quoteBreakdown.innerHTML = breakdownHTML;
            } else {
                quoteBreakdown.innerHTML = `<div style="color: var(--color-occupied); font-size: 0.85rem;">Error: ${result.error}</div>`;
            }
        } catch (error) {
            console.error('Error fetching quote:', error);
            quoteBreakdown.innerHTML = '<div style="color: var(--color-occupied); font-size: 0.85rem;">Error loading cost breakdown.</div>';
        }
    }
    
    quoteCheckIn.addEventListener('change', calculateLiveEstimate);
    quoteCheckOut.addEventListener('change', calculateLiveEstimate);

    // Form submission
    if (confirmBookingForm) {
        confirmBookingForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const payload = {
                room_id: parseInt(selectedRoomId),
                name: document.getElementById('guest-name').value,
                email: document.getElementById('guest-email').value,
                phone: document.getElementById('guest-phone').value,
                check_in: quoteCheckIn.value,
                check_out: quoteCheckOut.value
            };
            
            try {
                const response = await fetch('api/bookings.php?action=create', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('success', `Booking confirmed! Reservation ID: ${result.booking_id}`);
                    closeBookingModal();
                    fetchRooms(); // Refresh rooms view
                } else {
                    showToast('error', result.error);
                }
            } catch (error) {
                console.error('Booking submission error:', error);
                showToast('error', 'Network error. Please try again.');
            }
        });
    }

    // Toast Notification System
    function showToast(type, message) {
        const container = document.getElementById('toast-container');
        if (!container) return;
        
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <span>${message}</span>
            <button style="background:none; border:none; color:inherit; cursor:pointer; font-size:1.1rem; font-weight:700; margin-left:1rem;" onclick="this.parentElement.remove()">×</button>
        `;
        
        container.appendChild(toast);
        
        setTimeout(() => {
            if (toast.parentElement) {
                toast.style.animation = 'slideOut 0.3s ease forwards';
                toast.addEventListener('animationend', () => toast.remove());
            }
        }, 5000);
    }

    // Filter listeners
    if (filterType) filterType.addEventListener('change', fetchRooms);
    if (filterMaxPrice) filterMaxPrice.addEventListener('input', debounce(fetchRooms, 300));
    if (filterCheckIn) filterCheckIn.addEventListener('change', fetchRooms);
    if (filterCheckOut) filterCheckOut.addEventListener('change', fetchRooms);
    
    if (resetFiltersBtn) {
        resetFiltersBtn.addEventListener('click', () => {
            filterType.value = '';
            filterMaxPrice.value = '';
            filterCheckIn.value = '';
            filterCheckOut.value = '';
            fetchRooms();
        });
    }
    
    // Debouncer for pricing slider
    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }

    // Initialize Page
    fetchRooms();
});
