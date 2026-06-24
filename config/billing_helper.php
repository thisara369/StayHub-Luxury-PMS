<?php
// config/billing_helper.php

/**
 * Calculates the total cost for a room stay including seasonal multipliers.
 * 
 * @param PDO $db
 * @param int $room_id
 * @param string $check_in (YYYY-MM-DD)
 * @param string $check_out (YYYY-MM-DD)
 * @return array Detailed price breakdown
 */
function calculateRoomCost($db, $room_id, $check_in, $check_out) {
    // Get room details
    $stmt = $db->prepare("SELECT room_class, price_per_night FROM rooms WHERE id = ?");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch();
    
    if (!$room) {
        throw new Exception("Room not found.");
    }
    
    $base_price = (float)$room['price_per_night'];
    $room_type = $room['room_class'];
    
    // Calculate nights
    $start = new DateTime($check_in);
    $end = new DateTime($check_out);
    $interval = new DateInterval('P1D');
    $daterange = new DatePeriod($start, $interval, $end);
    
    $nights = [];
    $subtotal = 0.00;
    
    // Loop through each night
    foreach ($daterange as $date) {
        $formatted_date = $date->format('Y-m-d');
        
        // Find if there is an active pricing tier for this room type on this night
        $tier_stmt = $db->prepare("
            SELECT rate_multiplier 
            FROM pricing_tiers 
            WHERE room_type = :room_type 
              AND :current_date BETWEEN start_date AND end_date 
            ORDER BY rate_multiplier DESC 
            LIMIT 1
        ");
        $tier_stmt->execute([
            'room_type' => $room_type,
            'current_date' => $formatted_date
        ]);
        
        $tier = $tier_stmt->fetch();
        $multiplier = $tier ? (float)$tier['rate_multiplier'] : 1.00;
        $night_price = $base_price * $multiplier;
        
        $subtotal += $night_price;
        
        $nights[] = [
            'date' => $formatted_date,
            'multiplier' => $multiplier,
            'price' => $night_price
        ];
    }
    
    return [
        'base_price' => $base_price,
        'room_type' => $room_type,
        'nights_count' => count($nights),
        'nights_breakdown' => $nights,
        'room_cost_subtotal' => $subtotal
    ];
}

/**
 * Calculates complete billing breakdown including room stay and extra charges.
 */
function calculateInvoice($db, $booking_id) {
    // Get booking details
    $stmt = $db->prepare("
        SELECT b.*, r.room_number, r.room_class as room_type 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        WHERE b.id = ?
    ");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        throw new Exception("Booking not found.");
    }
    
    // 1. Calculate room cost breakdown
    $room_billing = calculateRoomCost($db, $booking['room_id'], $booking['check_in_date'], $booking['check_out_date']);
    
    // 2. Fetch extra charges
    $extra_stmt = $db->prepare("SELECT * FROM extra_charges WHERE booking_id = ? ORDER BY created_at ASC");
    $extra_stmt->execute([$booking_id]);
    $extras = $extra_stmt->fetchAll();
    
    $extras_subtotal = 0.00;
    foreach ($extras as $extra) {
        $extras_subtotal += (float)$extra['amount'];
    }
    
    $grand_total = $room_billing['room_cost_subtotal'] + $extras_subtotal;
    
    return [
        'booking_id' => (int)$booking['id'],
        'room_id' => (int)$booking['room_id'],
        'room_number' => $booking['room_number'],
        'guest_id' => (int)$booking['guest_id'],
        'check_in_date' => $booking['check_in_date'],
        'check_out_date' => $booking['check_out_date'],
        'status' => $booking['status'],
        'room_billing' => $room_billing,
        'extra_charges' => $extras,
        'extra_charges_subtotal' => $extras_subtotal,
        'grand_total' => $grand_total
    ];
}
