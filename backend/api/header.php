<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

$response = array();

try {
    // Check if user is logged in
    $isLoggedIn = isset($_SESSION['user_id']);
    $isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
    
    $response['isLoggedIn'] = $isLoggedIn;
    $response['isAdmin'] = $isAdmin;
    
    if ($isLoggedIn) {
        $response['username'] = $_SESSION['username'] ?? '';
        $response['userId'] = $_SESSION['user_id'];
    }
    
    // Get current page for active state (if provided)
    if (isset($_GET['page'])) {
        $response['currentPage'] = $_GET['page'];
    }
    
    $response['success'] = true;
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['error'] = 'Error retrieving header information: ' . $e->getMessage();
}

echo json_encode($response);
?> 