<?php
// api/auth.php

header('Content-Type: application/json');
require_once __DIR__ . '/../middleware/auth_middleware.php';
require_once __DIR__ . '/../config/database.php';

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'login') {
        $input = json_decode(file_get_contents('php://input'), true);
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Username and password are required.']);
            exit;
        }
        
        try {
            $db = getDBConnection();
            $stmt = $db->prepare("SELECT id, username, password_hash, role, shift_start, shift_end FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Check shift hours if not Super_Admin
                if ($admin['role'] !== 'Super_Admin') {
                    $current_time = date('H:i:s');
                    $start = $admin['shift_start'];
                    $end = $admin['shift_end'];
                    
                    $in_shift = false;
                    if ($start <= $end) {
                        $in_shift = ($current_time >= $start && $current_time <= $end);
                    } else {
                        // Crosses midnight
                        $in_shift = ($current_time >= $start || $current_time <= $end);
                    }
                    
                    if (!$in_shift) {
                        http_response_code(403);
                        echo json_encode([
                            'success' => false,
                            'error' => 'Access Denied: Current time is outside shift hours (' . substr($start, 0, 5) . ' - ' . substr($end, 0, 5) . ').'
                        ]);
                        exit;
                    }
                }
                
                // Login successful, set session details
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_user'] = $admin['username'];
                $_SESSION['admin_role'] = $admin['role'];
                
                echo json_encode(['success' => true, 'message' => 'Logged in successfully.']);
                exit;
            } else {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Invalid username or password.']);
                exit;
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    } elseif ($action === 'logout') {
        // Clear all session details
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
        exit;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'status') {
        $authenticated = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
        echo json_encode([
            'success' => true,
            'authenticated' => $authenticated,
            'username' => $_SESSION['admin_user'] ?? null,
            'role' => $_SESSION['admin_role'] ?? null
        ]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action or request method.']);
