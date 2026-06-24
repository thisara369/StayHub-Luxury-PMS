<?php
// api/extra_charges.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth_middleware.php';

// Secure administration module
checkAdminAuth();

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $booking_id = $_GET['booking_id'] ?? null;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $description = trim($input['description'] ?? '');
    $amount = $input['amount'] ?? null;
    
    if (!$booking_id || empty($description) || $amount === null || !is_numeric($amount)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid parameters. Booking ID, description, and numeric amount are required.']);
        exit;
    }
    
    try {
        // Verify booking exists first
        $check = $db->prepare("SELECT id FROM bookings WHERE id = ?");
        $check->execute([$booking_id]);
        if (!$check->fetch()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Booking not found.']);
            exit;
        }
        
        // Insert extra charge
        $stmt = $db->prepare("INSERT INTO extra_charges (booking_id, description, amount) VALUES (?, ?, ?)");
        $stmt->execute([$booking_id, $description, (float)$amount]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Extra charge added successfully.',
            'charge_id' => $db->lastInsertId()
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid request.']);
