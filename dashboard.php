<?php
// dashboard.php

require_once __DIR__ . '/middleware/auth_middleware.php';

// Enforce authentication check at the view layer
checkAdminAuth();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StayHub | Staff Control Center</title>
    <!-- Google Fonts Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <script>
        window.adminUser = {
            id: <?php echo json_encode($_SESSION['admin_id'] ?? 0); ?>,
            username: <?php echo json_encode($_SESSION['admin_user'] ?? ''); ?>,
            role: <?php echo json_encode($_SESSION['admin_role'] ?? ''); ?>
        };
    </script>

    <!-- Header navigation -->
    <header>
        <div class="container header-container">
            <a href="index.php" class="logo">
                🏢 Stay<span>Hub</span> <small style="font-size:0.75rem; font-weight:400; color:var(--text-muted); margin-left:0.5rem;">[Staff Console]</small>
            </a>
            <div class="nav-links">
                <a href="index.php">Rooms</a>
                <a href="#" id="tab-btn-roster" class="active">Roster Matrix</a>
                <?php if (isset($_SESSION['admin_role']) && ($_SESSION['admin_role'] === 'Super_Admin' || $_SESSION['admin_role'] === 'Manager')): ?>
                    <a href="#" id="tab-btn-inventory">Rooms Inventory</a>
                    <a href="#" id="tab-btn-staff">Staff Management</a>
                <?php endif; ?>
                <button id="logout-btn" class="btn btn-secondary" style="padding:0.4rem 0.8rem; font-size:0.8rem;">Logout</button>
                <button id="theme-toggle" class="btn-theme" title="Toggle Theme">☀️</button>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container" style="padding-top: 3rem;">
        
        <!-- Tab 1: Roster Matrix -->
        <div id="roster-tab-content">
            <section class="page-intro">
                <h1>Property Occupancy Control Center</h1>
                <p>Real-time room occupancy states, quick cleaning toggles, and consolidated guest checkout billing. Status Codes: 🟢 Clean/Available | 🔴 Occupied | 🟡 Dirty / In Progress</p>
            </section>

            <!-- Executive Analytics KPI Ribbon -->
            <section class="telemetry-ribbon">
                <div class="kpi-card revenue-card">
                    <span class="kpi-title">💵 Total Revenue</span>
                    <div id="kpi-revenue" class="kpi-value">$0.00</div>
                    <span class="kpi-desc">Stay cost + Extra services</span>
                </div>
                
                <div class="kpi-card">
                    <span class="kpi-title">📈 Occupancy Rate</span>
                    <div id="kpi-occupancy" class="kpi-value">0%</div>
                    <span class="kpi-desc">Occupied rooms / Total chambers</span>
                </div>
                
                <div class="kpi-card">
                    <span class="kpi-title">🧼 Housekeeping Queue</span>
                    <div id="kpi-housekeeping" class="kpi-value">0</div>
                    <span class="kpi-desc">Chambers Dirty or In Progress</span>
                </div>
                
                <div class="kpi-card">
                    <span class="kpi-title">👤 Active Patrons</span>
                    <div id="kpi-active-guests" class="kpi-value">0</div>
                    <span class="kpi-desc">Currently checked-in guests</span>
                </div>
            </section>

            <!-- Operational Utilities & Report Generator Engine -->
            <section class="utilities-panel">
                <div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.25rem;">Operations Reporting Engine</h3>
                    <p style="color: var(--text-secondary); font-size: 0.85rem;">Compile guest occupancy metrics and inventory status logs into downloadable sheets.</p>
                </div>
                <div class="utilities-actions">
                    <button id="export-csv-btn" class="btn btn-secondary" style="font-size: 0.8rem; padding: 0.5rem 1rem;">📊 Export CSV Report</button>
                    <button id="print-report-btn" class="btn btn-primary" style="font-size: 0.8rem; padding: 0.5rem 1rem;">🖨️ Print Operations Report</button>
                </div>
            </section>

            <!-- Roster Grid Matrix -->
            <section id="roster-container" class="admin-grid">
                <!-- Dynamically populated by admin.js -->
            </section>
        </div>

        <!-- Tab 2: Staff & Access Control -->
        <?php if (isset($_SESSION['admin_role']) && ($_SESSION['admin_role'] === 'Super_Admin' || $_SESSION['admin_role'] === 'Manager')): ?>
        <div id="staff-tab-content" style="display: none;">
            <section class="page-intro">
                <h1>Staff & Access Control Roster</h1>
                <p>Manage employee profiles, shift limitations, and application authorization controls. Managers can configure Receptionists and Housekeepers; Super Admins hold full system authority.</p>
            </section>

            <section class="utilities-panel" style="margin-top: 1.5rem; margin-bottom: 2.5rem;">
                <div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.25rem;">Staff Accounts Operations</h3>
                    <p style="color: var(--text-secondary); font-size: 0.85rem;">Create new staff records, update shift bounds, or decommission employee access keys.</p>
                </div>
                <div class="utilities-actions">
                    <button id="add-staff-btn" class="btn btn-primary" style="font-size: 0.8rem; padding: 0.5rem 1rem;">➕ Add Staff Member</button>
                </div>
            </section>

            <!-- Staff table container -->
            <div style="background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: var(--radius-md); overflow-x: auto; box-shadow: var(--shadow-sm); margin-bottom: 4rem;">
                <table class="invoice-table" style="margin: 0; width: 100%;">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Role Badge</th>
                            <th>Shift Duration</th>
                            <th>Shift Status</th>
                            <th style="text-align: right; padding-right: 1.75rem;">Administrative Actions</th>
                        </tr>
                    </thead>
                    <tbody id="staff-table-body">
                        <!-- Populated dynamically by admin.js -->
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tab 3: Rooms Inventory -->
        <?php if (isset($_SESSION['admin_role']) && ($_SESSION['admin_role'] === 'Super_Admin' || $_SESSION['admin_role'] === 'Manager')): ?>
        <div id="inventory-tab-content" style="display: none;">
            <section class="page-intro">
                <h1>Rooms Inventory Management</h1>
                <p>Add new chambers, update nightly base rates, and customize showcase image paths for the storefront.</p>
            </section>

            <section class="utilities-panel" style="margin-top: 1.5rem; margin-bottom: 2.5rem;">
                <div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.25rem;">Inventory Control Operations</h3>
                    <p style="color: var(--text-secondary); font-size: 0.85rem;">Introduce new suites or modify base pricing matrix configurations.</p>
                </div>
                <div class="utilities-actions">
                    <button id="add-room-btn" class="btn btn-primary" style="font-size: 0.8rem; padding: 0.5rem 1rem;">➕ Add New Room</button>
                </div>
            </section>

            <!-- Rooms table container -->
            <div style="background-color: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: var(--radius-md); overflow-x: auto; box-shadow: var(--shadow-sm); margin-bottom: 4rem;">
                <table class="invoice-table" style="margin: 0; width: 100%;">
                    <thead>
                        <tr>
                            <th>Room Number</th>
                            <th>Class/Tier</th>
                            <th>Nightly Price (USD)</th>
                            <th>Cleaning/Availability Status</th>
                            <th>Showcase Image Path</th>
                        </tr>
                    </thead>
                    <tbody id="inventory-table-body">
                        <!-- Populated dynamically by admin.js -->
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </main>

    <!-- Consolidated Billing / Invoice Modal -->
    <div id="billing-modal" class="modal-overlay">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2 style="font-size: 1.5rem; font-weight:800;">Consolidated Invoice</h2>
                <button class="modal-close" onclick="document.getElementById('billing-modal').classList.remove('active')">&times;</button>
            </div>
            
            <div style="background-color: var(--bg-tertiary); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; display:grid; grid-template-columns: 1fr 1fr; gap:0.5rem; font-size:0.9rem;">
                <div>
                    <span style="color:var(--text-secondary); font-size:0.8rem; text-transform:uppercase;">Guest Name</span>
                    <div id="bill-guest-name" style="font-weight:700; color:var(--text-primary);">-</div>
                </div>
                <div>
                    <span style="color:var(--text-secondary); font-size:0.8rem; text-transform:uppercase;">Room Info</span>
                    <div id="bill-room-details" style="font-weight:700; color:var(--text-primary);">-</div>
                </div>
                <div style="grid-column: 1 / -1; margin-top:0.5rem; border-top:1px solid var(--border-color); padding-top:0.5rem;">
                    <span style="color:var(--text-secondary); font-size:0.8rem; text-transform:uppercase;">Stay Period</span>
                    <div id="bill-period" style="font-weight:700; color:var(--text-primary);">-</div>
                </div>
            </div>

            <!-- Billing Details -->
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Item Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody id="invoice-rows">
                    <!-- Populated dynamically -->
                </tbody>
                <tfoot>
                    <tr class="invoice-total-row">
                        <td>Grand Total Due</td>
                        <td style="color:var(--accent-color);">$<span id="grand-total-val">0.00</span></td>
                    </tr>
                </tfoot>
            </table>

            <!-- Add Room Service Charge Form -->
            <form id="add-charge-form" style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 2px dashed var(--border-color);">
                <h4 style="font-size:1rem; font-weight:700; margin-bottom:0.75rem;">Add Room Service / Extras</h4>
                <div style="display:grid; grid-template-columns: 2fr 1fr auto; gap: 0.75rem; align-items: flex-end;">
                    <div class="form-group">
                        <label for="charge-desc" style="font-size:0.75rem;">Service Description</label>
                        <input type="text" id="charge-desc" class="form-control" placeholder="e.g. Spa Treatment" required>
                    </div>
                    <div class="form-group">
                        <label for="charge-amount" style="font-size:0.75rem;">Cost ($)</label>
                        <input type="number" id="charge-amount" class="form-control" placeholder="0.00" step="0.01" min="0" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="height:38px; padding:0 1rem;">Add Charge</button>
                </div>
            </form>
            
            <div class="modal-footer" style="margin-top:1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('billing-modal').classList.remove('active')">Close Window</button>
            </div>
        </div>
    </div>

    <!-- Add/Edit Staff Modal -->
    <div id="staff-modal" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2 id="staff-modal-title" style="font-size: 1.5rem; font-weight:800;">Add Staff Member</h2>
                <button class="modal-close" onclick="document.getElementById('staff-modal').classList.remove('active')">&times;</button>
            </div>
            
            <form id="staff-form">
                <input type="hidden" id="staff-id" value="">
                
                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="staff-username" style="font-size: 0.85rem; font-weight:600; margin-bottom:0.4rem; display:block;">Username</label>
                    <input type="text" id="staff-username" class="form-control" placeholder="e.g. receptionist_jane" required style="width:100%; padding:0.6rem; background:var(--bg-primary); border:1px solid var(--border-color); color:var(--text-primary); border-radius:var(--radius-sm);">
                </div>
                
                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="staff-password" id="staff-password-label" style="font-size: 0.85rem; font-weight:600; margin-bottom:0.4rem; display:block;">Password</label>
                    <input type="password" id="staff-password" class="form-control" placeholder="••••••••" required style="width:100%; padding:0.6rem; background:var(--bg-primary); border:1px solid var(--border-color); color:var(--text-primary); border-radius:var(--radius-sm);">
                    <small id="staff-password-help" style="color: var(--text-muted); font-size: 0.75rem; display: none; margin-top:0.25rem;">Leave blank to keep existing password.</small>
                </div>
                
                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="staff-role" style="font-size: 0.85rem; font-weight:600; margin-bottom:0.4rem; display:block;">Role</label>
                    <select id="staff-role" class="form-control" style="width:100%; padding:0.6rem; background-color: var(--bg-primary); color: var(--text-primary); border: 1px solid var(--border-color); border-radius: var(--radius-sm); outline: none;" required>
                        <!-- Options populated dynamically -->
                    </select>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label for="staff-shift-start" style="font-size: 0.85rem; font-weight:600; margin-bottom:0.4rem; display:block;">Shift Start</label>
                        <input type="time" id="staff-shift-start" class="form-control" required value="08:00" style="width:100%; padding:0.6rem; background:var(--bg-primary); border:1px solid var(--border-color); color:var(--text-primary); border-radius:var(--radius-sm);">
                    </div>
                    <div class="form-group">
                        <label for="staff-shift-end" style="font-size: 0.85rem; font-weight:600; margin-bottom:0.4rem; display:block;">Shift End</label>
                        <input type="time" id="staff-shift-end" class="form-control" required value="16:00" style="width:100%; padding:0.6rem; background:var(--bg-primary); border:1px solid var(--border-color); color:var(--text-primary); border-radius:var(--radius-sm);">
                    </div>
                </div>
                
                <div class="modal-footer" style="margin-top:1.5rem;">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('staff-modal').classList.remove('active')">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="staff-submit-btn">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Room Modal -->
    <div id="room-modal" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2 style="font-size: 1.5rem; font-weight:800;">Add New Room</h2>
                <button class="modal-close" onclick="document.getElementById('room-modal').classList.remove('active')">&times;</button>
            </div>
            
            <form id="room-form">
                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="room-number-input" style="font-size: 0.85rem; font-weight:600; margin-bottom:0.4rem; display:block;">Room Number</label>
                    <input type="text" id="room-number-input" class="form-control" placeholder="e.g. 303" required style="width:100%; padding:0.6rem; background:var(--bg-primary); border:1px solid var(--border-color); color:var(--text-primary); border-radius:var(--radius-sm);">
                </div>
                
                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="room-class-input" style="font-size: 0.85rem; font-weight:600; margin-bottom:0.4rem; display:block;">Room Class/Tier</label>
                    <select id="room-class-input" class="form-control" style="width:100%; padding:0.6rem; background-color: var(--bg-primary); color: var(--text-primary); border: 1px solid var(--border-color); border-radius: var(--radius-sm); outline: none;" required>
                        <option value="Standard">Standard</option>
                        <option value="Deluxe">Deluxe</option>
                        <option value="Suite">Suite</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="room-price-input" style="font-size: 0.85rem; font-weight:600; margin-bottom:0.4rem; display:block;">Price per Night ($)</label>
                    <input type="number" id="room-price-input" class="form-control" placeholder="0.00" step="0.01" min="0" required style="width:100%; padding:0.6rem; background:var(--bg-primary); border:1px solid var(--border-color); color:var(--text-primary); border-radius:var(--radius-sm);">
                </div>
                
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label for="room-image-input" style="font-size: 0.85rem; font-weight:600; margin-bottom:0.4rem; display:block;">Showcase Image URL (Optional)</label>
                    <input type="text" id="room-image-input" class="form-control" placeholder="e.g. assets/images/room-suite.jpg" style="width:100%; padding:0.6rem; background:var(--bg-primary); border:1px solid var(--border-color); color:var(--text-primary); border-radius:var(--radius-sm);">
                    <small style="color: var(--text-muted); font-size: 0.75rem; display:block; margin-top:0.25rem;">Defaults to standard asset if left empty.</small>
                </div>
                
                <div class="modal-footer" style="margin-top:1.5rem;">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('room-modal').classList.remove('active')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Room</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notification Wrapper -->
    <div id="toast-container" class="toast-container"></div>

    <script src="assets/js/admin.js"></script>
    <script>
        // Log out handler
        document.getElementById('logout-btn').addEventListener('click', async () => {
            try {
                const response = await fetch('api/auth.php?action=logout', { method: 'POST' });
                const result = await response.json();
                if (result.success) {
                    window.location.href = 'login.php';
                }
            } catch (error) {
                console.error('Logout error:', error);
            }
        });
    </script>
</body>
</html>
