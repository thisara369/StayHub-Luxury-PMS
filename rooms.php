<?php
// api/rooms.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth_middleware.php';

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Read query parameters
    $type = $_GET['type'] ?? '';
    $max_price = $_GET['max_price'] ?? '';
    $check_in = $_GET['check_in'] ?? '';
    $check_out = $_GET['check_out'] ?? '';
    
    // Check if admin is logged in (to bypass storefront Available filters)
    $is_admin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    
    $query = "SELECT r.id, r.room_number, r.room_class as type, r.price_per_night as base_price, r.status as cleaning_status, r.image_url FROM rooms r WHERE 1=1";
    $params = [];
    
    if (!$is_admin) {
        // Front-end should only retrieve 'Available' rooms
        $query .= " AND r.status = 'Available'";
    }
    
    if (!empty($type)) {
        $query .= " AND r.room_class = :type";
        $params['type'] = $type;
    }
    
    if (!empty($max_price) && is_numeric($max_price)) {
        $query .= " AND r.price_per_night <= :max_price";
        $params['max_price'] = (float)$max_price;
    }
    
    // Date conflict filtration for public query
    if (!empty($check_in) && !empty($check_out)) {
        $query .= " AND r.id NOT IN (
            SELECT room_id FROM bookings 
            WHERE status NOT IN ('Cancelled', 'Checked_Out')
              AND check_in_date < :check_out 
              AND check_out_date > :check_in
        )";
        $params['check_in'] = $check_in;
        $params['check_out'] = $check_out;
    }
    
    $query .= " ORDER BY r.room_number ASC";
    
    try {
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $rooms]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
} elseif ($method === 'POST') {
    // Secure administration route
    checkAdminAuth();
    
    $action = $_GET['action'] ?? '';
    if ($action === 'update_cleaning') {
        $input = json_decode(file_get_contents('php://input'), true);
        $room_id = $input['room_id'] ?? null;
        $status = $input['cleaning_status'] ?? '';
        
        $db_status = $status;
        if ($status === 'Clean') {
            $db_status = 'Available';
        }
        
        if (!$room_id || !in_array($db_status, ['Available', 'Dirty', 'In Progress'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid room ID or cleaning status.']);
            exit;
        }
        
        try {
            $stmt = $db->prepare("UPDATE rooms SET status = ? WHERE id = ?");
            $stmt->execute([$db_status, $room_id]);
            
            echo json_encode(['success' => true, 'message' => 'Room status updated successfully.']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    } elseif ($action === 'create') {
        $input = json_decode(file_get_contents('php://input'), true);
        $room_number = trim($input['room_number'] ?? '');
        $room_class = $input['room_class'] ?? 'Standard';
        $price_per_night = floatval($input['price_per_night'] ?? 0);
        $image_url = trim($input['image_url'] ?? '');
        
        if (empty($room_number) || $price_per_night <= 0 || !in_array($room_class, ['Standard', 'Deluxe', 'Suite'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid room parameters.']);
            exit;
        }
        
        // Resolve default image URL if empty
        if (empty($image_url)) {
            $image_url = 'assets/images/room-' . strtolower($room_class) . '.jpg';
        }
        
        try {
            // Check room number uniqueness
            $check = $db->prepare("SELECT id FROM rooms WHERE room_number = ?");
            $check->execute([$room_number]);
            if ($check->fetch()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'Room number already exists.']);
                exit;
            }
            
            $stmt = $db->prepare("INSERT INTO rooms (room_number, room_class, price_per_night, status, image_url) VALUES (?, ?, ?, 'Available', ?)");
            $stmt->execute([$room_number, $room_class, $price_per_night, $image_url]);
            
            echo json_encode(['success' => true, 'message' => 'New room created successfully!']);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid endpoint or request method.']);
