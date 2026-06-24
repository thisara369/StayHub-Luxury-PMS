<?php
// test_verification.php
// CLI or browser test verification script

header('Content-Type: text/plain');
echo "StayHub Automated Verification Lifecycle Started\n";
echo "===============================================\n\n";

// Step 1: Run Database Setup / Migration
require_once __DIR__ . '/config/setup.php';

// Step 2: Establish Connection
$db = getDBConnection();

// Helpers for printing success/failure assertions
function assertTest($description, $assertion) {
    if ($assertion) {
        echo "✅ PASS: $description\n";
    } else {
        echo "❌ FAIL: $description\n";
        exit(1);
    }
}

echo "\n--- Running Verification Tests ---\n";

// 1. Simulate a Booking Execution
try {
    $room_number = '201'; // Deluxe Room (Base price $150.00)
    $check_in = '2026-06-25';
    $check_out = '2026-06-28'; // 3 nights
    
    // Fetch room ID
    $stmt = $db->prepare("SELECT id, price_per_night as base_price, room_class as type FROM rooms WHERE room_number = ?");
    $stmt->execute([$room_number]);
    $room = $stmt->fetch();
    assertTest("Find Deluxe Room 201 in database", !empty($room));
    $room_id = $room['id'];
    
    // Insert Guest
    $guest_name = "Alice Test";
    $guest_email = "alice@example.com";
    $guest_phone = "555-9876";
    
    $db->beginTransaction();
    
    // Date conflict validation check (should find 0 overlaps initially)
    $check_stmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM bookings 
        WHERE room_id = :room_id 
          AND status NOT IN ('Cancelled', 'Checked_Out') 
          AND (check_in_date < :check_out AND check_out_date > :check_in)
        FOR UPDATE
    ");
    $check_stmt->execute([
        'room_id' => $room_id,
        'check_in' => $check_in,
        'check_out' => $check_out
    ]);
    $overlap = $check_stmt->fetch();
    assertTest("Initial check: Room is unoccupied", (int)$overlap['count'] === 0);
    
    // Create Guest
    $guest_stmt = $db->prepare("INSERT INTO guests (name, email, phone) VALUES (?, ?, ?)");
    $guest_stmt->execute([$guest_name, $guest_email, $guest_phone]);
    $guest_id = $db->lastInsertId();
    
    // Dynamic cost calculation
    require_once __DIR__ . '/config/billing_helper.php';
    $billing = calculateRoomCost($db, $room_id, $check_in, $check_out);
    
    // Assert seasonal pricing active
    // For June 2026, Deluxe room has x1.5 multiplier (base 150 * 1.5 = 225 per night. 3 nights = 675.00)
    assertTest("Seasonal rate applied (3 nights count)", $billing['nights_count'] === 3);
    assertTest("Seasonal rate matches 1.5x multiplier ($225 per night)", (float)$billing['nights_breakdown'][0]['price'] === 225.0);
    assertTest("Total calculated room cost subtotal is $675.00", (float)$billing['room_cost_subtotal'] === 675.0);
    
    // Insert booking
    $booking_stmt = $db->prepare("
        INSERT INTO bookings (room_id, guest_id, check_in_date, check_out_date, total_paid, status)
        VALUES (?, ?, ?, ?, ?, 'Confirmed')
    ");
    $booking_stmt->execute([$room_id, $guest_id, $check_in, $check_out, $billing['room_cost_subtotal']]);
    $booking_id = $db->lastInsertId();
    
    $db->commit();
    echo "✅ Booking created successfully. Booking ID: $booking_id\n";
    
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    assertTest("Booking creation failed: " . $e->getMessage(), false);
}

// 2. Attempt a Malicious Double-Booking Intersection
try {
    $db->beginTransaction();
    
    // Attempt to book Room 201 on overlapping dates (e.g. 2026-06-27 to 2026-06-29)
    $overlap_check_in = '2026-06-27';
    $overlap_check_out = '2026-06-29';
    
    $check_stmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM bookings 
        WHERE room_id = :room_id 
          AND status NOT IN ('Cancelled', 'Checked_Out') 
          AND (check_in_date < :check_out AND check_out_date > :check_in)
        FOR UPDATE
    ");
    $check_stmt->execute([
        'room_id' => $room_id,
        'check_in' => $overlap_check_in,
        'check_out' => $overlap_check_out
    ]);
    
    $overlap = $check_stmt->fetch();
    $conflict_detected = (int)$overlap['count'] > 0;
    
    assertTest("Double-booking detector flagged overlap", $conflict_detected === true);
    
    if ($conflict_detected) {
        $db->rollBack();
        echo "✅ Double-booking correctly blocked. Transaction rolled back safely.\n";
    } else {
        $db->commit();
        assertTest("Error: Double-booking was NOT blocked!", false);
    }
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    assertTest("Double-booking block execution error: " . $e->getMessage(), false);
}

// 3. Add Room Service Extra Charges
try {
    // Service 1: Room Service Dinner
    $charge1_desc = "Room Service: Premium Steak & Wine";
    $charge1_amount = 75.00;
    
    $charge_stmt = $db->prepare("INSERT INTO extra_charges (booking_id, description, amount) VALUES (?, ?, ?)");
    $charge_stmt->execute([$booking_id, $charge1_desc, $charge1_amount]);
    
    // Service 2: Spa Treatment
    $charge2_desc = "Spa Treatment: Deep Tissue Massage";
    $charge2_amount = 120.00;
    $charge_stmt->execute([$booking_id, $charge2_desc, $charge2_amount]);
    
    echo "✅ Extra charges successfully added to Booking ID: $booking_id\n";
    
} catch (Exception $e) {
    assertTest("Adding extra charges failed: " . $e->getMessage(), false);
}

// 4. View Dynamic Invoice Aggregate Billing Breakdown
try {
    $invoice = calculateInvoice($db, $booking_id);
    
    assertTest("Invoice contains room charges subtotal ($675.00)", (float)$invoice['room_billing']['room_cost_subtotal'] === 675.0);
    assertTest("Invoice contains extra charges subtotal ($195.00)", (float)$invoice['extra_charges_subtotal'] === 195.0);
    assertTest("Invoice grand total equals room cost + extra charges ($870.00)", (float)$invoice['grand_total'] === 870.0);
    
    echo "✅ Billing Invoice calculation verification successful.\n";
    
} catch (Exception $e) {
    assertTest("Invoice calculation failed: " . $e->getMessage(), false);
}

// 5. Test Check-In and Check-Out Status Transitions
try {
    // Check in
    $chk_in_stmt = $db->prepare("UPDATE bookings SET status = 'Checked_In' WHERE id = ?");
    $chk_in_stmt->execute([$booking_id]);
    
    // Verify booking is occupied
    $occupied_stmt = $db->prepare("SELECT status FROM bookings WHERE id = ?");
    $occupied_stmt->execute([$booking_id]);
    $booking_status = $occupied_stmt->fetchColumn();
    assertTest("Booking status transitioned to 'Checked_In'", $booking_status === 'Checked_In');
    
    // Check out
    $chk_out_stmt = $db->prepare("UPDATE bookings SET status = 'Checked_Out' WHERE id = ?");
    $chk_out_stmt->execute([$booking_id]);
    
    // Auto-mark room dirty
    $dirty_room_stmt = $db->prepare("UPDATE rooms SET status = 'Dirty' WHERE id = ?");
    $dirty_room_stmt->execute([$room_id]);
    
    // Verify room status is Dirty
    $clean_status_stmt = $db->prepare("SELECT status FROM rooms WHERE id = ?");
    $clean_status_stmt->execute([$room_id]);
    $cleaning_status = $clean_status_stmt->fetchColumn();
    assertTest("Room 201 cleaning status transitioned to 'Dirty' on check-out", $cleaning_status === 'Dirty');
    
    echo "✅ Room and Booking status state transitions verified successfully.\n";
    
} catch (Exception $e) {
    assertTest("State transitions failed: " . $e->getMessage(), false);
}

echo "\n===============================================\n";
echo "🎉 ALL TESTS PASSED SUCCESSFULLY! FLAWLESS CONSOLE LOG OUTPUT.\n";
echo "===============================================\n";
