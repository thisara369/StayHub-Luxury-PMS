<?php
// config/setup.php

require_once __DIR__ . '/database.php';

try {
    $db = getDBConnection();
    
    echo "Initializing database tables...\n";
    
    // Disable foreign key checks momentarily to recreate tables if they exist
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    $db->exec("DROP TABLE IF EXISTS extra_charges");
    $db->exec("DROP TABLE IF EXISTS bookings");
    $db->exec("DROP TABLE IF EXISTS guests");
    $db->exec("DROP TABLE IF EXISTS pricing_tiers");
    $db->exec("DROP TABLE IF EXISTS rooms");
    $db->exec("DROP TABLE IF EXISTS admins");
    
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Create Rooms Table
    $db->exec("CREATE TABLE rooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_number VARCHAR(10) NOT NULL UNIQUE,
        room_class ENUM('Standard', 'Deluxe', 'Suite') NOT NULL,
        price_per_night DECIMAL(10, 2) NOT NULL,
        status ENUM('Available', 'Occupied', 'Dirty', 'In Progress') DEFAULT 'Available',
        image_url VARCHAR(255) NULL
    ) ENGINE=InnoDB");
    
    // Create Pricing Tiers Table
    $db->exec("CREATE TABLE pricing_tiers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_type ENUM('Deluxe', 'Suite', 'Standard') NOT NULL,
        rate_multiplier DECIMAL(4, 2) NOT NULL DEFAULT 1.00,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL
    ) ENGINE=InnoDB");
    
    // Create Guests Table
    $db->exec("CREATE TABLE guests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        phone VARCHAR(20) NOT NULL
    ) ENGINE=InnoDB");
    
    // Create Bookings Table
    $db->exec("CREATE TABLE bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_id INT NOT NULL,
        guest_id INT NOT NULL,
        check_in_date DATE NOT NULL,
        check_out_date DATE NOT NULL,
        total_paid DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        status ENUM('Pending', 'Confirmed', 'Checked_In', 'Checked_Out', 'Cancelled') DEFAULT 'Pending',
        FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
        FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    
    // Create Extra Charges Table
    $db->exec("CREATE TABLE extra_charges (
        id INT AUTO_INCREMENT PRIMARY KEY,
        booking_id INT NOT NULL,
        description VARCHAR(255) NOT NULL,
        amount DECIMAL(10, 2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    
    // Create Admins / RBAC Table
    $db->exec("CREATE TABLE admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('Super_Admin', 'Manager', 'Receptionist', 'Housekeeping') NOT NULL,
        shift_start TIME NOT NULL DEFAULT '08:00:00',
        shift_end TIME NOT NULL DEFAULT '16:00:00',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    
    echo "Tables created successfully.\n";
    
    // Seed Rooms
    $rooms = [
        ['101', 'Standard', 80.00, 'Available', 'assets/images/room-standard.jpg'],
        ['102', 'Standard', 80.00, 'Available', 'assets/images/room-standard.jpg'],
        ['103', 'Standard', 85.00, 'Dirty', 'assets/images/room-standard.jpg'],
        ['201', 'Deluxe', 150.00, 'Available', 'assets/images/room-deluxe.jpg'],
        ['202', 'Deluxe', 150.00, 'In Progress', 'assets/images/room-deluxe.jpg'],
        ['203', 'Deluxe', 160.00, 'Available', 'assets/images/room-deluxe.jpg'],
        ['301', 'Suite', 350.00, 'Available', 'assets/images/room-suite.jpg'],
        ['302', 'Suite', 350.00, 'Available', 'assets/images/room-suite.jpg']
    ];
    
    $stmt = $db->prepare("INSERT INTO rooms (room_number, room_class, price_per_night, status, image_url) VALUES (?, ?, ?, ?, ?)");
    foreach ($rooms as $room) {
        $stmt->execute($room);
    }
    echo "Seeded " . count($rooms) . " rooms.\n";
    
    // Seed Pricing Tiers
    $tiers = [
        ['Deluxe', 1.50, '2026-06-01', '2026-08-31'],
        ['Suite', 1.80, '2026-06-01', '2026-08-31'],
        ['Suite', 2.00, '2026-12-15', '2026-12-31'],
        ['Standard', 1.25, '2026-10-01', '2026-10-31']
    ];
    
    $stmt = $db->prepare("INSERT INTO pricing_tiers (room_type, rate_multiplier, start_date, end_date) VALUES (?, ?, ?, ?)");
    foreach ($tiers as $tier) {
        $stmt->execute($tier);
    }
    echo "Seeded " . count($tiers) . " pricing tiers.\n";
    
    // Seed Default Super Admin
    $super_admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
    $admin_stmt = $db->prepare("INSERT INTO admins (username, password_hash, role, shift_start, shift_end) VALUES (?, ?, ?, ?, ?)");
    
    // Seed super admin with unrestricted shift times
    $admin_stmt->execute(['admin', $super_admin_pass, 'Super_Admin', '00:00:00', '23:59:59']);
    
    // Seed an extra test staff receptionist to test shifting logic
    $receptionist_pass = password_hash('staff123', PASSWORD_DEFAULT);
    $admin_stmt->execute(['staff_receptionist', $receptionist_pass, 'Receptionist', '08:00:00', '16:00:00']);
    
    echo "Seeded default Super Admin ('admin' / 'admin123') and test staff user.\n";
    echo "Database setup completed successfully!\n";
    
} catch (PDOException $e) {
    die("Database migration error: " . $e->getMessage() . "\n");
}
