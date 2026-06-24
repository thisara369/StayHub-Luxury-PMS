// assets/js/admin.js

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

    // State Variables
    let allRooms = [];
    let allBookings = [];
    let activeBookingIdForBilling = null;

    // DOM Elements
    const rosterContainer = document.getElementById('roster-container');
    const billingModal = document.getElementById('billing-modal');
    const modalCloseBtn = billingModal.querySelector('.modal-close');
    const addChargeForm = document.getElementById('add-charge-form');
    
    // Billing Modal Fields
    const billGuestName = document.getElementById('bill-guest-name');
    const billRoomDetails = document.getElementById('bill-room-details');
    const billPeriod = document.getElementById('bill-period');
    const invoiceRows = document.getElementById('invoice-rows');
    const grandTotalVal = document.getElementById('grand-total-val');

    // Report utilities buttons
    const exportCsvBtn = document.getElementById('export-csv-btn');
    const printReportBtn = document.getElementById('print-report-btn');

    if (exportCsvBtn) {
        exportCsvBtn.addEventListener('click', exportCSVReport);
    }
    if (printReportBtn) {
        printReportBtn.addEventListener('click', () => {
            window.print();
        });
    }

    // Fetch initial data
    async function loadDashboardData() {
        try {
            // Fetch rooms
            const roomsResponse = await fetch('api/rooms.php');
            const roomsResult = await roomsResponse.json();
            
            // Fetch bookings (now includes extra_charges sub-array)
            const bookingsResponse = await fetch('api/bookings.php');
            const bookingsResult = await bookingsResponse.json();
            
            if (roomsResult.success && bookingsResult.success) {
                allRooms = roomsResult.data;
                allBookings = bookingsResult.data;
                
                // Calculate and update metrics ribbon
                updateTelemetryKPIs();
                
                // Render matrix layout
                renderRosterMatrix();
            } else {
                showToast('error', 'Failed to fetch dashboard data.');
            }
        } catch (error) {
            console.error('Error loading dashboard:', error);
            showToast('error', 'Dashboard network connection error.');
        }
    }

    // Calculate dynamic telemetry metrics
    function updateTelemetryKPIs() {
        let totalRevenue = 0.00;
        let activeGuests = 0;
        let housekeepingQueue = 0;
        
        // 1. Housekeeping queue
        allRooms.forEach(room => {
            if (room.cleaning_status === 'Dirty' || room.cleaning_status === 'In Progress') {
                housekeepingQueue++;
            }
        });
        
        // 2. Active checked-in guests & revenue aggregation
        allBookings.forEach(b => {
            if (b.status !== 'Cancelled') {
                // Add base room stay revenue
                totalRevenue += parseFloat(b.total_paid);
                
                // Add guest extra charges
                if (b.extra_charges && b.extra_charges.length > 0) {
                    b.extra_charges.forEach(charge => {
                        totalRevenue += parseFloat(charge.amount);
                    });
                }
            }
            if (b.status === 'Checked_In') {
                activeGuests++;
            }
        });
        
        // 3. Occupancy rate calculation (Checked_In rooms count / Total rooms)
        let occupiedRoomsCount = 0;
        allRooms.forEach(room => {
            const isOccupied = allBookings.some(b => 
                parseInt(b.room_id) === parseInt(room.id) && b.status === 'Checked_In'
            );
            if (isOccupied) occupiedRoomsCount++;
        });
        
        const occupancyRate = allRooms.length > 0 ? (occupiedRoomsCount / allRooms.length) * 100 : 0;
        
        // Update dashboard DOM nodes
        const kpiRevenue = document.getElementById('kpi-revenue');
        const kpiOccupancy = document.getElementById('kpi-occupancy');
        const kpiHousekeeping = document.getElementById('kpi-housekeeping');
        const kpiActiveGuests = document.getElementById('kpi-active-guests');
        
        if (kpiRevenue) kpiRevenue.textContent = '$' + totalRevenue.toFixed(2);
        if (kpiOccupancy) kpiOccupancy.textContent = occupancyRate.toFixed(0) + '%';
        if (kpiHousekeeping) kpiHousekeeping.textContent = housekeepingQueue;
        if (kpiActiveGuests) kpiActiveGuests.textContent = activeGuests;
    }

    // Client-Side CSV Report Generation
    function exportCSVReport() {
        let csv = 'StayHub Operations & Intelligence Report\n';
        csv += 'Generated: ' + new Date().toLocaleString() + '\n\n';
        
        // Section 1: Room Inventory
        csv += '1. ROOM INVENTORY STATUS\n';
        csv += 'Room Number,Room Type,Base Price (USD),Cleaning Status,Occupancy Status\n';
        allRooms.forEach(room => {
            const activeBooking = allBookings.find(b => 
                parseInt(b.room_id) === parseInt(room.id) && b.status === 'Checked_In'
            );
            const occupancy = activeBooking ? `Occupied (Patron: ${activeBooking.guest_name})` : 'Available';
            csv += `"${room.room_number}","${room.type}","${room.base_price}","${room.cleaning_status}","${occupancy}"\n`;
        });
        
        // Section 2: Active Ledger details
        csv += '\n2. ACTIVE GUEST LEDGER & BILLING ACCOUNT\n';
        csv += 'Booking ID,Room,Guest Name,Email,Phone,Check-In,Check-Out,Status,Stay Cost (USD),Extra Charges (USD),Grand Total (USD)\n';
        allBookings.forEach(b => {
            let extraChargesTotal = 0.00;
            if (b.extra_charges) {
                b.extra_charges.forEach(c => extraChargesTotal += parseFloat(c.amount));
            }
            const grandTotal = parseFloat(b.total_paid) + extraChargesTotal;
            csv += `"${b.id}","${b.room_number}","${b.guest_name}","${b.guest_email}","${b.guest_phone}","${b.check_in_date}","${b.check_out_date}","${b.status}","${b.total_paid}","${extraChargesTotal.toFixed(2)}","${grandTotal.toFixed(2)}"\n`;
        });
        
        // Trigger download
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.setAttribute('href', url);
        link.setAttribute('download', 'stayhub_operations_report_' + new Date().toISOString().slice(0, 10) + '.csv');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        showToast('success', 'CSV Operations Report downloaded successfully.');
    }

    function renderRosterMatrix() {
        rosterContainer.innerHTML = '';
        
        allRooms.forEach(room => {
            // Find active check-in for this room
            const activeBooking = allBookings.find(b => 
                parseInt(b.room_id) === parseInt(room.id) && b.status === 'Checked_In'
            );
            
            // Determine state & color styling
            let cardState = 'state-available';
            let statusText = 'Available';
            let statusClass = 'available';
            
            if (activeBooking) {
                cardState = 'state-occupied';
                statusText = 'Occupied';
                statusClass = 'occupied';
            } else if (room.cleaning_status === 'Dirty') {
                cardState = 'state-dirty';
                statusText = 'Dirty';
                statusClass = 'dirty';
            } else if (room.cleaning_status === 'In Progress') {
                cardState = 'state-inprogress';
                statusText = 'In Progress';
                statusClass = 'inprogress';
            }
            
            const card = document.createElement('div');
            card.className = `admin-card ${cardState}`;
            
            // Core Card Header
            let cardHTML = `
                <div class="admin-card-header">
                    <div>
                        <span class="room-num">Room ${room.room_number}</span>
                        <div style="font-size: 0.8rem; color: var(--text-secondary);">${room.type} ($${parseFloat(room.base_price).toFixed(2)}/n)</div>
                    </div>
                    <span class="status-indicator ${statusClass}">${statusText}</span>
                </div>
            `;
            
            // Guest Details & Assigned Extra Charges inside Card (If occupied)
            if (activeBooking) {
                cardHTML += `
                    <div class="guest-info-block">
                        <div class="guest-name">👤 ${activeBooking.guest_name}</div>
                        <div class="guest-dates">📅 ${activeBooking.check_in_date} to ${activeBooking.check_out_date}</div>
                    </div>
                `;
                
                // Extra charges list render
                let chargesHTML = '';
                if (activeBooking.extra_charges && activeBooking.extra_charges.length > 0) {
                    chargesHTML = `
                        <div class="roster-card-charges">
                            <div class="roster-card-charges-title">
                                <span>Extra Charges Ledger</span>
                                <button class="btn-add-charge-quick" data-booking-id="${activeBooking.id}" title="Quick Add Service">+</button>
                            </div>
                            <ul class="roster-card-charges-list">
                    `;
                    activeBooking.extra_charges.forEach(charge => {
                        chargesHTML += `
                            <li class="roster-card-charge-item">
                                <span>• ${charge.description}</span>
                                <span>$${parseFloat(charge.amount).toFixed(2)}</span>
                            </li>
                        `;
                    });
                    chargesHTML += `
                            </ul>
                        </div>
                    `;
                } else {
                    chargesHTML = `
                        <div class="roster-card-charges">
                            <div class="roster-card-charges-title">
                                <span>No Extras Charged</span>
                                <button class="btn-add-charge-quick" data-booking-id="${activeBooking.id}" title="Quick Add Service">+</button>
                            </div>
                        </div>
                    `;
                }
                cardHTML += chargesHTML;
            } else {
                // Check if there is an upcoming booking (Confirmed)
                const upcomingBooking = allBookings.find(b => 
                    parseInt(b.room_id) === parseInt(room.id) && b.status === 'Confirmed'
                );
                
                if (upcomingBooking) {
                    cardHTML += `
                        <div class="guest-info-block" style="background-color: rgba(99, 102, 241, 0.05); border: 1px dashed var(--border-color);">
                            <div class="guest-name" style="color: var(--accent-color);">Arriving: ${upcomingBooking.guest_name}</div>
                            <div class="guest-dates">📅 ${upcomingBooking.check_in_date} to ${upcomingBooking.check_out_date}</div>
                        </div>
                    `;
                } else {
                    cardHTML += `
                        <div style="font-size: 0.85rem; color: var(--text-muted); font-style: italic; padding: 0.5rem 0;">No guest stays scheduled</div>
                    `;
                }
            }
            
            // Actions Section
            cardHTML += `<div style="display:flex; gap:0.5rem; margin-top:auto; padding-top:0.75rem; border-top:1px solid var(--border-color);">`;
            
            if (activeBooking) {
                // If occupied: Checkout, View Bill
                cardHTML += `
                    <button class="btn btn-secondary btn-checkout" data-booking-id="${activeBooking.id}" style="padding:0.4rem 0.8rem; flex:1; font-size:0.8rem;">Check Out</button>
                    <button class="btn btn-primary btn-bill" data-booking-id="${activeBooking.id}" style="padding:0.4rem 0.8rem; flex:1; font-size:0.8rem;">Invoice</button>
                `;
            } else {
                // If unoccupied, cleaning controls
                let nextStatus = 'Dirty';
                let actionLabel = 'Mark Clean';
                
                if (room.cleaning_status === 'Clean') {
                    nextStatus = 'Dirty';
                    actionLabel = '🧼 Mark Dirty';
                } else if (room.cleaning_status === 'Dirty') {
                    nextStatus = 'In Progress';
                    actionLabel = '🔄 Start Cleaning';
                } else if (room.cleaning_status === 'In Progress') {
                    nextStatus = 'Clean';
                    actionLabel = '✅ Finish Cleaning';
                }
                
                cardHTML += `
                    <button class="btn btn-secondary btn-cleaning" data-room-id="${room.id}" data-next-status="${nextStatus}" style="padding:0.4rem 0.8rem; flex:1; font-size:0.8rem;">
                        ${actionLabel}
                    </button>
                `;
                
                // If Confirmed guest is arriving, show Checkin action
                const upcomingBooking = allBookings.find(b => 
                    parseInt(b.room_id) === parseInt(room.id) && b.status === 'Confirmed'
                );
                if (upcomingBooking) {
                    cardHTML += `
                        <button class="btn btn-primary btn-checkin" data-booking-id="${upcomingBooking.id}" style="padding:0.4rem 0.8rem; flex:1; font-size:0.8rem;">Check In</button>
                    `;
                }
            }
            
            cardHTML += `</div>`;
            card.innerHTML = cardHTML;
            rosterContainer.appendChild(card);
        });
        
        attachEventListeners();
    }

    function attachEventListeners() {
        // Toggle cleaning status
        document.querySelectorAll('.btn-cleaning').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                const roomId = e.currentTarget.dataset.roomId;
                const nextStatus = e.currentTarget.dataset.nextStatus;
                
                try {
                    const response = await fetch('api/rooms.php?action=update_cleaning', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ room_id: parseInt(roomId), cleaning_status: nextStatus })
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        showToast('success', result.message);
                        loadDashboardData();
                    } else {
                        showToast('error', result.error);
                    }
                } catch (error) {
                    console.error('Error updating cleaning state:', error);
                }
            });
        });

        // Check in guest
        document.querySelectorAll('.btn-checkin').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                const bookingId = e.currentTarget.dataset.bookingId;
                try {
                    const response = await fetch(`api/bookings.php?action=check_in&booking_id=${bookingId}`, {
                        method: 'POST'
                    });
                    const result = await response.json();
                    if (result.success) {
                        showToast('success', result.message);
                        loadDashboardData();
                    } else {
                        showToast('error', result.error);
                    }
                } catch (error) {
                    console.error('Error checking in:', error);
                }
            });
        });

        // Check out guest
        document.querySelectorAll('.btn-checkout').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                const bookingId = e.currentTarget.dataset.bookingId;
                if (!confirm('Are you sure you want to check out this guest? This will auto-mark the room as Dirty.')) return;
                
                try {
                    const response = await fetch(`api/bookings.php?action=check_out&booking_id=${bookingId}`, {
                        method: 'POST'
                    });
                    const result = await response.json();
                    if (result.success) {
                        showToast('success', result.message);
                        loadDashboardData();
                    } else {
                        showToast('error', result.error);
                    }
                } catch (error) {
                    console.error('Error checking out:', error);
                }
            });
        });

        // View bill / Invoice modal
        document.querySelectorAll('.btn-bill').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const bookingId = e.currentTarget.dataset.bookingId;
                openBillingModal(bookingId);
            });
        });

        // Quick add charge button directly on card
        document.querySelectorAll('.btn-add-charge-quick').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation(); // Avoid triggering card click if any
                const bookingId = e.currentTarget.dataset.bookingId;
                
                const desc = prompt("Enter extra charge description (e.g. Room Service: Club Sandwich):");
                if (desc === null) return; // User cancelled
                
                if (desc.trim() === '') {
                    alert('Description cannot be empty.');
                    return;
                }
                
                const amountVal = prompt("Enter price amount in USD ($):");
                if (amountVal === null) return;
                
                const amount = parseFloat(amountVal);
                if (isNaN(amount) || amount <= 0) {
                    alert('Please enter a valid positive numeric amount.');
                    return;
                }
                
                try {
                    const response = await fetch(`api/extra_charges.php?booking_id=${bookingId}`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ description: desc.trim(), amount: amount })
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        showToast('success', result.message);
                        loadDashboardData(); // Refresh UI matrix and telemetry ribbon
                    } else {
                        showToast('error', result.error);
                    }
                } catch (error) {
                    console.error('Error adding charge quickly:', error);
                }
            });
        });
    }

    // Billing / Invoice Details Modal
    async function openBillingModal(bookingId) {
        activeBookingIdForBilling = bookingId;
        
        try {
            const response = await fetch(`api/billing.php?booking_id=${bookingId}`);
            const result = await response.json();
            
            if (result.success) {
                const invoice = result.data;
                const booking = allBookings.find(b => parseInt(b.id) === parseInt(bookingId));
                
                billGuestName.textContent = booking ? booking.guest_name : 'Guest';
                billRoomDetails.textContent = `Room ${invoice.room_number} (${invoice.room_billing.room_type})`;
                billPeriod.textContent = `${invoice.check_in_date} to ${invoice.check_out_date}`;
                
                // Construct Rows
                let rowsHTML = '';
                
                // Room charges
                invoice.room_billing.nights_breakdown.forEach(night => {
                    const multText = night.multiplier > 1 ? ` (Peak Holiday surcharge x${night.multiplier})` : '';
                    rowsHTML += `
                        <tr>
                            <td>Night of ${night.date}${multText}</td>
                            <td>$${parseFloat(night.price).toFixed(2)}</td>
                        </tr>
                    `;
                });
                
                // Extra charges
                if (invoice.extra_charges.length > 0) {
                    rowsHTML += `<tr><th colspan="2" style="background-color:var(--bg-tertiary);">Extra Services & Room Service</th></tr>`;
                    invoice.extra_charges.forEach(charge => {
                        rowsHTML += `
                            <tr>
                                <td>${charge.description} (${charge.created_at})</td>
                                <td>$${parseFloat(charge.amount).toFixed(2)}</td>
                            </tr>
                        `;
                    });
                }
                
                invoiceRows.innerHTML = rowsHTML;
                grandTotalVal.textContent = parseFloat(invoice.grand_total).toFixed(2);
                
                billingModal.classList.add('active');
            } else {
                showToast('error', result.error);
            }
        } catch (error) {
            console.error('Error fetching invoice details:', error);
        }
    }

    function closeBillingModal() {
        billingModal.classList.remove('active');
        addChargeForm.reset();
        activeBookingIdForBilling = null;
    }

    if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeBillingModal);
    
    // Add extra room service charge via modal form
    if (addChargeForm) {
        addChargeForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!activeBookingIdForBilling) return;
            
            const payload = {
                description: document.getElementById('charge-desc').value,
                amount: parseFloat(document.getElementById('charge-amount').value)
            };
            
            try {
                const response = await fetch(`api/extra_charges.php?booking_id=${activeBookingIdForBilling}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                
                if (result.success) {
                    showToast('success', result.message);
                    // Reload modal to reflect new charge
                    openBillingModal(activeBookingIdForBilling);
                    // Refresh data behind matrix in case cost changes total paid display
                    loadDashboardData();
                } else {
                    showToast('error', result.error);
                }
            } catch (error) {
                console.error('Error adding extra charge:', error);
            }
        });
    }

    // Tab Navigation Logic
    const tabRosterBtn = document.getElementById('tab-btn-roster');
    const tabStaffBtn = document.getElementById('tab-btn-staff');
    const tabInventoryBtn = document.getElementById('tab-btn-inventory');
    
    const rosterTabContent = document.getElementById('roster-tab-content');
    const staffTabContent = document.getElementById('staff-tab-content');
    const inventoryTabContent = document.getElementById('inventory-tab-content');

    function deactivateAllTabs() {
        if (tabRosterBtn) tabRosterBtn.classList.remove('active');
        if (tabStaffBtn) tabStaffBtn.classList.remove('active');
        if (tabInventoryBtn) tabInventoryBtn.classList.remove('active');
        
        if (rosterTabContent) rosterTabContent.style.display = 'none';
        if (staffTabContent) staffTabContent.style.display = 'none';
        if (inventoryTabContent) inventoryTabContent.style.display = 'none';
    }

    if (tabRosterBtn) {
        tabRosterBtn.addEventListener('click', (e) => {
            e.preventDefault();
            deactivateAllTabs();
            tabRosterBtn.classList.add('active');
            if (rosterTabContent) rosterTabContent.style.display = 'block';
        });
    }

    if (tabStaffBtn) {
        tabStaffBtn.addEventListener('click', (e) => {
            e.preventDefault();
            deactivateAllTabs();
            tabStaffBtn.classList.add('active');
            if (staffTabContent) staffTabContent.style.display = 'block';
            loadStaffData();
        });
    }

    if (tabInventoryBtn) {
        tabInventoryBtn.addEventListener('click', (e) => {
            e.preventDefault();
            deactivateAllTabs();
            tabInventoryBtn.classList.add('active');
            if (inventoryTabContent) inventoryTabContent.style.display = 'block';
            loadInventoryData();
        });
    }

    // Staff Database Operations
    let allStaff = [];

    async function loadStaffData() {
        try {
            const response = await fetch('api/admins.php');
            const result = await response.json();
            if (result.success) {
                allStaff = result.data;
                renderStaffTable(allStaff);
            } else {
                showToast('error', result.error || 'Failed to fetch staff accounts.');
            }
        } catch (error) {
            console.error('Error fetching staff:', error);
            showToast('error', 'Staff roster network connection error.');
        }
    }

    function renderStaffTable(staffList) {
        const tbody = document.getElementById('staff-table-body');
        if (!tbody) return;

        tbody.innerHTML = '';

        staffList.forEach(staff => {
            // Determine active/inactive shift status
            let shiftStatusText = '';
            if (staff.role === 'Super_Admin') {
                shiftStatusText = '🟢 Active (Unrestricted)';
            } else {
                const now = new Date();
                const currentTime = now.getHours().toString().padStart(2, '0') + ':' + 
                                    now.getMinutes().toString().padStart(2, '0') + ':' + 
                                    now.getSeconds().toString().padStart(2, '0');
                const start = staff.shift_start;
                const end = staff.shift_end;

                let inShift = false;
                if (start <= end) {
                    inShift = (currentTime >= start && currentTime <= end);
                } else {
                    inShift = (currentTime >= start || currentTime <= end);
                }

                shiftStatusText = inShift ? '🟢 Active (In Shift)' : '🔴 Off Duty';
            }

            // Role badge color scheme
            let badgeStyle = '';
            let roleDisplay = staff.role.replace('_', ' ');
            if (staff.role === 'Super_Admin') {
                badgeStyle = 'background: rgba(139, 92, 246, 0.15); color: #8b5cf6; border: 1px solid #8b5cf6;';
            } else if (staff.role === 'Manager') {
                badgeStyle = 'background: rgba(13, 148, 136, 0.15); color: #0d9488; border: 1px solid #0d9488;';
            } else if (staff.role === 'Receptionist') {
                badgeStyle = 'background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid #10b981;';
            } else if (staff.role === 'Housekeeping') {
                badgeStyle = 'background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid #f59e0b;';
            }

            // Staff actions accessibility mapping
            const isSelf = parseInt(staff.id) === parseInt(window.adminUser.id);
            const isManager = window.adminUser.role === 'Manager';
            const targetIsAdminOrManager = staff.role === 'Super_Admin' || staff.role === 'Manager';

            const canEdit = !(isManager && targetIsAdminOrManager);
            const canDelete = !isSelf && !(isManager && targetIsAdminOrManager);

            let actionButtonsHTML = '';
            if (canEdit) {
                actionButtonsHTML += `<button class="btn btn-secondary btn-edit-staff" data-id="${staff.id}" style="padding: 0.35rem 0.75rem; font-size: 0.75rem; margin-right: 0.5rem;">Edit</button>`;
            } else {
                actionButtonsHTML += `<button class="btn btn-secondary" style="padding: 0.35rem 0.75rem; font-size: 0.75rem; margin-right: 0.5rem; opacity: 0.5; cursor: not-allowed;" disabled>Locked</button>`;
            }

            if (canDelete) {
                actionButtonsHTML += `<button class="btn btn-secondary btn-delete-staff" data-id="${staff.id}" style="padding: 0.35rem 0.75rem; font-size: 0.75rem; border-color: rgba(239, 68, 68, 0.4); color: #ef4444;">Decommission</button>`;
            } else {
                actionButtonsHTML += `<button class="btn btn-secondary" style="padding: 0.35rem 0.75rem; font-size: 0.75rem; opacity: 0.5; cursor: not-allowed;" disabled>Locked</button>`;
            }

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td style="padding: 1rem; font-weight: 600; color: var(--text-primary);">${escapeHtml(staff.username)}</td>
                <td style="padding: 1rem;"><span style="display: inline-block; border-radius: 4px; padding: 2px 8px; font-size: 0.8rem; font-weight: 700; ${badgeStyle}">${roleDisplay}</span></td>
                <td style="padding: 1rem; font-family: monospace;">${staff.shift_start.substring(0, 5)} - ${staff.shift_end.substring(0, 5)}</td>
                <td style="padding: 1rem; font-size: 0.9rem;">${shiftStatusText}</td>
                <td style="padding: 1rem; text-align: right; padding-right: 1.75rem;">${actionButtonsHTML}</td>
            `;

            tbody.appendChild(tr);
        });

        attachStaffEventListeners();
    }

    function escapeHtml(text) {
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Modal Operations
    const staffModal = document.getElementById('staff-modal');
    const staffForm = document.getElementById('staff-form');
    const addStaffBtn = document.getElementById('add-staff-btn');

    if (addStaffBtn) {
        addStaffBtn.addEventListener('click', () => {
            openStaffModal();
        });
    }

    function openStaffModal(staffId = null) {
        const titleEl = document.getElementById('staff-modal-title');
        const idInput = document.getElementById('staff-id');
        const usernameInput = document.getElementById('staff-username');
        const passwordInput = document.getElementById('staff-password');
        const passwordLabel = document.getElementById('staff-password-label');
        const passwordHelp = document.getElementById('staff-password-help');
        const roleSelect = document.getElementById('staff-role');
        const shiftStartInput = document.getElementById('staff-shift-start');
        const shiftEndInput = document.getElementById('staff-shift-end');

        // Render allowed roles select dynamically
        roleSelect.innerHTML = '';
        if (window.adminUser.role === 'Super_Admin') {
            roleSelect.innerHTML += '<option value="Super_Admin">Super Admin</option>';
            roleSelect.innerHTML += '<option value="Manager">Manager</option>';
        }
        roleSelect.innerHTML += '<option value="Receptionist">Receptionist</option>';
        roleSelect.innerHTML += '<option value="Housekeeping">Housekeeping</option>';

        if (staffId) {
            titleEl.textContent = 'Edit Staff Member';
            const staff = allStaff.find(s => parseInt(s.id) === parseInt(staffId));
            if (!staff) return;

            idInput.value = staff.id;
            usernameInput.value = staff.username;
            usernameInput.disabled = true;

            passwordInput.required = false;
            passwordHelp.style.display = 'block';
            passwordLabel.textContent = 'Password (Optional)';
            passwordInput.placeholder = '•••••••• (Leave blank to keep current)';
            passwordInput.value = '';

            roleSelect.value = staff.role;
            roleSelect.disabled = (parseInt(staff.id) === parseInt(window.adminUser.id));

            shiftStartInput.value = staff.shift_start.substring(0, 5);
            shiftEndInput.value = staff.shift_end.substring(0, 5);
        } else {
            titleEl.textContent = 'Add Staff Member';
            idInput.value = '';
            usernameInput.value = '';
            usernameInput.disabled = false;

            passwordInput.required = true;
            passwordHelp.style.display = 'none';
            passwordLabel.textContent = 'Password';
            passwordInput.placeholder = '••••••••';
            passwordInput.value = '';

            roleSelect.value = 'Receptionist';
            roleSelect.disabled = false;

            shiftStartInput.value = '08:00';
            shiftEndInput.value = '16:00';
        }

        if (staffModal) staffModal.classList.add('active');
    }

    if (staffForm) {
        staffForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const id = document.getElementById('staff-id').value;
            const isEdit = id !== '';

            const payload = {
                role: document.getElementById('staff-role').value,
                shift_start: document.getElementById('staff-shift-start').value + ':00',
                shift_end: document.getElementById('staff-shift-end').value + ':00'
            };

            if (isEdit) {
                payload.id = parseInt(id);
                const password = document.getElementById('staff-password').value;
                if (password.trim() !== '') {
                    payload.password = password;
                }
            } else {
                payload.username = document.getElementById('staff-username').value;
                payload.password = document.getElementById('staff-password').value;
            }

            const action = isEdit ? 'update' : 'create';

            try {
                const response = await fetch(`api/admins.php?action=${action}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();

                if (result.success) {
                    showToast('success', result.message);
                    if (staffModal) staffModal.classList.remove('active');
                    loadStaffData();
                } else {
                    showToast('error', result.error || 'Operation failed.');
                }
            } catch (error) {
                console.error('Error saving staff:', error);
                showToast('error', 'Staff action network connection error.');
            }
        });
    }

    function attachStaffEventListeners() {
        document.querySelectorAll('.btn-edit-staff').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const staffId = e.currentTarget.dataset.id;
                openStaffModal(staffId);
            });
        });

        document.querySelectorAll('.btn-delete-staff').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                const staffId = e.currentTarget.dataset.id;
                if (!confirm('Are you sure you want to decommission (delete) this staff member? This is irreversible.')) return;

                try {
                    const response = await fetch('api/admins.php?action=delete', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: parseInt(staffId) })
                    });
                    const result = await response.json();

                    if (result.success) {
                        showToast('success', result.message);
                        loadStaffData();
                    } else {
                        showToast('error', result.error || 'Failed to delete staff member.');
                    }
                } catch (error) {
                    console.error('Error deleting staff:', error);
                    showToast('error', 'Staff delete network connection error.');
                }
            });
        });
    }

    // Rooms Inventory Operations (NEW)
    async function loadInventoryData() {
        try {
            const response = await fetch('api/rooms.php');
            const result = await response.json();
            
            if (result.success) {
                renderInventoryTable(result.data);
            } else {
                showToast('error', result.error || 'Failed to fetch inventory.');
            }
        } catch (error) {
            console.error('Error fetching inventory:', error);
            showToast('error', 'Inventory roster network connection error.');
        }
    }

    function renderInventoryTable(roomsList) {
        const tbody = document.getElementById('inventory-table-body');
        if (!tbody) return;
        
        tbody.innerHTML = '';
        
        roomsList.forEach(room => {
            let statusClass = 'available';
            let statusText = 'Available';
            
            if (room.cleaning_status === 'Dirty') {
                statusClass = 'dirty';
                statusText = 'Dirty';
            } else if (room.cleaning_status === 'In Progress') {
                statusClass = 'inprogress';
                statusText = 'In Progress';
            } else if (room.cleaning_status === 'Occupied') {
                statusClass = 'occupied';
                statusText = 'Occupied';
            }
            
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td style="padding: 1rem; font-weight: 700; color: var(--text-primary);">Room ${escapeHtml(room.room_number)}</td>
                <td style="padding: 1rem;"><span style="display: inline-block; border-radius: 4px; padding: 2px 8px; font-size: 0.8rem; font-weight: 700; background: var(--bg-tertiary); color: var(--text-secondary);">${escapeHtml(room.type)}</span></td>
                <td style="padding: 1rem; font-family: monospace; font-weight: 600;">$${parseFloat(room.base_price).toFixed(2)}</td>
                <td style="padding: 1rem;"><span class="status-indicator ${statusClass}">${statusText}</span></td>
                <td style="padding: 1rem; color: var(--text-secondary); font-size: 0.85rem;"><code>${escapeHtml(room.image_url || '')}</code></td>
            `;
            tbody.appendChild(tr);
        });
    }

    const roomModal = document.getElementById('room-modal');
    const roomForm = document.getElementById('room-form');
    const addRoomBtn = document.getElementById('add-room-btn');

    if (addRoomBtn && roomModal) {
        addRoomBtn.addEventListener('click', () => {
            document.getElementById('room-number-input').value = '';
            document.getElementById('room-class-input').value = 'Standard';
            document.getElementById('room-price-input').value = '';
            document.getElementById('room-image-input').value = '';
            roomModal.classList.add('active');
        });
    }

    if (roomForm) {
        roomForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const payload = {
                room_number: document.getElementById('room-number-input').value.trim(),
                room_class: document.getElementById('room-class-input').value,
                price_per_night: parseFloat(document.getElementById('room-price-input').value),
                image_url: document.getElementById('room-image-input').value.trim()
            };
            
            try {
                const response = await fetch('api/rooms.php?action=create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('success', result.message);
                    if (roomModal) roomModal.classList.remove('active');
                    roomForm.reset();
                    loadInventoryData();
                    loadDashboardData(); // Refresh occupancy roster matrix
                } else {
                    showToast('error', result.error || 'Failed to create room.');
                }
            } catch (error) {
                console.error('Error creating room:', error);
                showToast('error', 'Room creation network connection error.');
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
        }, 4000);
    }

    // Load initially
    loadDashboardData();
});
