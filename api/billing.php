<?php
// api/billing.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/billing_helper.php';

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'quote') {
        $room_id = $_GET['room_id'] ?? null;
        $check_in = $_GET['check_in'] ?? '';
        $check_out = $_GET['check_out'] ?? '';
        
        if (!$room_id || empty($check_in) || empty($check_out)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Missing room_id, check_in, or check_out for quote.']);
            exit;
        }
        
        try {
            $cost = calculateRoomCost($db, $room_id, $check_in, $check_out);
            echo json_encode(['success' => true, 'data' => $cost]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }
    
    $booking_id = $_GET['booking_id'] ?? null;
    
    if (!$booking_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing booking ID.']);
        exit;
    }
    
    try {
        $invoice = calculateInvoice($db, $booking_id);
        echo json_encode(['success' => true, 'data' => $invoice]);
    } catch (Exception $e) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
