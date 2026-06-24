<?php
// api/admins.php

header('Content-Type: application/json');
require_once __DIR__ . '/../middleware/auth_middleware.php';
require_once __DIR__ . '/../config/database.php';

// Enforce auth check
checkAdminAuth();

// Only Super_Admin and Manager can access staff rosters/CRUD APIs
if ($_SESSION['admin_role'] !== 'Super_Admin' && $_SESSION['admin_role'] !== 'Manager') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access Denied: Administrative permissions required.']);
    exit;
}

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    // Fetch all admins
    try {
        $stmt = $db->query("SELECT id, username, role, shift_start, shift_end, created_at FROM admins ORDER BY id ASC");
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $admins]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($action === 'create') {
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';
        $role = $input['role'] ?? '';
        $shift_start = $input['shift_start'] ?? '08:00:00';
        $shift_end = $input['shift_end'] ?? '16:00:00';
        
        if (empty($username) || empty($password) || empty($role)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Username, password, and role are required fields.']);
            exit;
        }
        
        // Enforce role hierarchy: Manager can only create Receptionist or Housekeeping
        if ($_SESSION['admin_role'] === 'Manager' && ($role === 'Super_Admin' || $role === 'Manager')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Access Denied: Managers cannot create Super Admin or Manager accounts.']);
            exit;
        }
        
        // Check username availability
        try {
            $checkStmt = $db->prepare("SELECT id FROM admins WHERE username = ?");
            $checkStmt->execute([$username]);
            if ($checkStmt->fetch()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'Username already exists.']);
                exit;
            }
            
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $db->prepare("INSERT INTO admins (username, password_hash, role, shift_start, shift_end) VALUES (?, ?, ?, ?, ?)");
            $insertStmt->execute([$username, $password_hash, $role, $shift_start, $shift_end]);
            
            echo json_encode(['success' => true, 'message' => 'Staff account created successfully.']);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
        
    } elseif ($action === 'update') {
        $id = intval($input['id'] ?? 0);
        $role = $input['role'] ?? '';
        $shift_start = $input['shift_start'] ?? '';
        $shift_end = $input['shift_end'] ?? '';
        $password = $input['password'] ?? '';
        
        if ($id <= 0 || empty($role) || empty($shift_start) || empty($shift_end)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid update payload.']);
            exit;
        }
        
        try {
            // Retrieve target admin to inspect current role
            $targetStmt = $db->prepare("SELECT role, username FROM admins WHERE id = ?");
            $targetStmt->execute([$id]);
            $targetAdmin = $targetStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$targetAdmin) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Staff account not found.']);
                exit;
            }
            
            // Enforce role hierarchy: Manager cannot modify Super Admin or Manager accounts
            if ($_SESSION['admin_role'] === 'Manager') {
                if ($targetAdmin['role'] === 'Super_Admin' || $targetAdmin['role'] === 'Manager') {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'error' => 'Access Denied: Managers cannot modify Super Admin or Manager accounts.']);
                    exit;
                }
                if ($role === 'Super_Admin' || $role === 'Manager') {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'error' => 'Access Denied: Managers cannot promote accounts to Super Admin or Manager.']);
                    exit;
                }
            }
            
            // Prevent changing one's own role to avoid lockout
            if ($id === intval($_SESSION['admin_id']) && $role !== $_SESSION['admin_role']) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Access Denied: You cannot modify your own role.']);
                exit;
            }
            
            // Formulate query
            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = $db->prepare("UPDATE admins SET role = ?, shift_start = ?, shift_end = ?, password_hash = ? WHERE id = ?");
                $updateStmt->execute([$role, $shift_start, $shift_end, $password_hash, $id]);
            } else {
                $updateStmt = $db->prepare("UPDATE admins SET role = ?, shift_start = ?, shift_end = ? WHERE id = ?");
                $updateStmt->execute([$role, $shift_start, $shift_end, $id]);
            }
            
            echo json_encode(['success' => true, 'message' => 'Staff account updated successfully.']);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
        
    } elseif ($action === 'delete') {
        $id = intval($input['id'] ?? 0);
        
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid staff account ID.']);
            exit;
        }
        
        // Prevent deleting oneself
        if ($id === intval($_SESSION['admin_id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Access Denied: You cannot delete your own administrative account.']);
            exit;
        }
        
        try {
            // Retrieve target admin to inspect role
            $targetStmt = $db->prepare("SELECT role FROM admins WHERE id = ?");
            $targetStmt->execute([$id]);
            $targetAdmin = $targetStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$targetAdmin) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Staff account not found.']);
                exit;
            }
            
            // Enforce role hierarchy: Manager cannot delete Super Admin or Manager accounts
            if ($_SESSION['admin_role'] === 'Manager' && ($targetAdmin['role'] === 'Super_Admin' || $targetAdmin['role'] === 'Manager')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access Denied: Managers cannot delete Super Admin or Manager accounts.']);
                exit;
            }
            
            $deleteStmt = $db->prepare("DELETE FROM admins WHERE id = ?");
            $deleteStmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Staff account deleted successfully.']);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action or request method.']);
