<?php
// api/bookings.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/billing_helper.php';
require_once __DIR__ . '/../middleware/auth_middleware.php';

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Admin check for viewing roster
    checkAdminAuth();
    
    try {
        $stmt = $db->query("
            SELECT b.*, 
                   r.room_number, r.room_class as room_type, r.price_per_night as base_price, r.status as cleaning_status,
                   g.name as guest_name, g.email as guest_email, g.phone as guest_phone
            FROM bookings b
            JOIN rooms r ON b.room_id = r.id
            JOIN guests g ON b.guest_id = g.id
            ORDER BY b.check_in_date DESC
        ");
        $bookings = $stmt->fetchAll();
        
        // Dynamically fetch and attach extra charges for each booking record
        $charge_stmt = $db->prepare("SELECT * FROM extra_charges WHERE booking_id = ? ORDER BY created_at ASC");
        foreach ($bookings as &$booking) {
            $charge_stmt->execute([$booking['id']]);
            $booking['extra_charges'] = $charge_stmt->fetchAll();
        }
        
        echo json_encode(['success' => true, 'data' => $bookings]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
} elseif ($method === 'POST') {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'create') {
        // Public booking operation
        $input = json_decode(file_get_contents('php://input'), true);
        
        $room_id = $input['room_id'] ?? null;
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $check_in = $input['check_in'] ?? '';
        $check_out = $input['check_out'] ?? '';
        
        // Basic validations
        if (!$room_id || empty($name) || empty($email) || empty($phone) || empty($check_in) || empty($check_out)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'All booking fields are required.']);
            exit;
        }
        
        if ($check_in >= $check_out) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Check-out date must be after check-in date.']);
            exit;
        }
        
        // Start secure single database transaction
        try {
            $db->beginTransaction();
            
            // 1. Date conflict check query using SELECT ... FOR UPDATE (to prevent concurrent booking race conditions)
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
            if ($overlap && (int)$overlap['count'] > 0) {
                $db->rollBack();
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'Double-booking block! The selected room is already booked for these dates.']);
                exit;
            }
            
            // 2. Fetch or Insert guest details
            $guest_stmt = $db->prepare("SELECT id FROM guests WHERE email = ?");
            $guest_stmt->execute([$email]);
            $guest = $guest_stmt->fetch();
            
            if ($guest) {
                $guest_id = (int)$guest['id'];
                // Update phone/name if changed
                $update_guest = $db->prepare("UPDATE guests SET name = ?, phone = ? WHERE id = ?");
                $update_guest->execute([$name, $phone, $guest_id]);
            } else {
                $insert_guest = $db->prepare("INSERT INTO guests (name, email, phone) VALUES (?, ?, ?)");
                $insert_guest->execute([$name, $email, $phone]);
                $guest_id = (int)$db->lastInsertId();
            }
            
            // 3. Dynamic Cost Calculation
            $billing = calculateRoomCost($db, $room_id, $check_in, $check_out);
            $total_paid = $billing['room_cost_subtotal'];
            
            // 4. Create the booking entry
            $booking_stmt = $db->prepare("
                INSERT INTO bookings (room_id, guest_id, check_in_date, check_out_date, total_paid, status)
                VALUES (?, ?, ?, ?, ?, 'Confirmed')
            ");
            $booking_stmt->execute([$room_id, $guest_id, $check_in, $check_out, $total_paid]);
            $booking_id = $db->lastInsertId();
            
            $db->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Reservation confirmed successfully!',
                'booking_id' => $booking_id,
                'total_paid' => $total_paid
            ]);
            
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Booking failed: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // Administrative Operations (require admin session)
    checkAdminAuth();
    
    $booking_id = $_GET['booking_id'] ?? null;
    if (!$booking_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing booking ID.']);
        exit;
    }
    
    if ($action === 'check_in') {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("UPDATE bookings SET status = 'Checked_In' WHERE id = ?");
            $stmt->execute([$booking_id]);
            
            $stmtRoom = $db->prepare("UPDATE rooms SET status = 'Occupied' WHERE id = (SELECT room_id FROM bookings WHERE id = ?)");
            $stmtRoom->execute([$booking_id]);
            
            $db->commit();
            echo json_encode(['success' => true, 'message' => 'Guest checked in successfully.']);
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    } elseif ($action === 'check_out') {
        try {
            $db->beginTransaction();
            
            // Mark the booking as checked out
            $stmt1 = $db->prepare("UPDATE bookings SET status = 'Checked_Out' WHERE id = ?");
            $stmt1->execute([$booking_id]);
            
            // Auto-mark the room as Dirty
            $stmt2 = $db->prepare("
                UPDATE rooms 
                SET status = 'Dirty' 
                WHERE id = (SELECT room_id FROM bookings WHERE id = ?)
            ");
            $stmt2->execute([$booking_id]);
            
            $db->commit();
            echo json_encode(['success' => true, 'message' => 'Guest checked out. Room is now marked Dirty.']);
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Checkout failed: ' . $e->getMessage()]);
        }
        exit;
    } elseif ($action === 'cancel') {
        try {
            $stmt = $db->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ?");
            $stmt->execute([$booking_id]);
            echo json_encode(['success' => true, 'message' => 'Booking cancelled.']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid endpoint query.']);
