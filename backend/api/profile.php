<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'User not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Handle review deletion via GET parameter (for backwards compatibility)
        if (isset($_GET['delete_review']) && is_numeric($_GET['delete_review'])) {
            $review_id = intval($_GET['delete_review']);
            
            // Verify the review belongs to the current user
            $stmt = $conn->prepare("SELECT id FROM reviews WHERE id = ? AND user_id = ?");
            $stmt->execute([$review_id, $user_id]);
            
            if ($stmt->fetch()) {
                $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ? AND user_id = ?");
                $stmt->execute([$review_id, $user_id]);
                echo json_encode(['success' => true, 'message' => 'Recenzia a fost ștearsă cu succes!']);
                exit;
            } else {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Nu puteți șterge această recenzie.']);
                exit;
            }
        }
        
        // Get user information
        $stmt = $conn->prepare("SELECT username, email, created_at, is_admin FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get user's reviews with entity information
        $stmt = $conn->prepare("SELECT r.*, e.name as entity_name, e.category as entity_category 
                                FROM reviews r 
                                JOIN entities e ON r.entity_id = e.id 
                                WHERE r.user_id = ? 
                                ORDER BY r.review_date DESC");
        $stmt->execute([$user_id]);
        $userReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get user statistics
        $stmt = $conn->prepare("SELECT 
                                COUNT(*) as total_reviews,
                                ROUND(AVG(rating)::numeric, 1) as avg_rating,
                                MIN(review_date) as first_review_date,
                                MAX(review_date) as last_review_date
                                FROM reviews 
                                WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'user' => $user,
            'reviews' => $userReviews,
            'stats' => $stats
        ]);
        
    } elseif ($method === 'DELETE') {
        // Handle review deletion via DELETE method
        $input = json_decode(file_get_contents('php://input'), true);
        $review_id = $input['review_id'] ?? null;
        
        if (!$review_id || !is_numeric($review_id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID recenzie invalid']);
            exit;
        }
        
        // Verify the review belongs to the current user
        $stmt = $conn->prepare("SELECT id FROM reviews WHERE id = ? AND user_id = ?");
        $stmt->execute([$review_id, $user_id]);
        
        if ($stmt->fetch()) {
            $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ? AND user_id = ?");
            $stmt->execute([$review_id, $user_id]);
            echo json_encode(['success' => true, 'message' => 'Recenzia a fost ștearsă cu succes!']);
        } else {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Nu puteți șterge această recenzie.']);
        }
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    }
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?> 