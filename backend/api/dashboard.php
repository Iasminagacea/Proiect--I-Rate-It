<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

try {
    // Get total entities
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM entities");
    $stmt->execute();
    $totalEntities = $stmt->fetchColumn();
    
    // Get total reviews
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM reviews");
    $stmt->execute();
    $totalReviews = $stmt->fetchColumn();
    
    // Get average rating
    $stmt = $conn->prepare("SELECT ROUND(AVG(rating)::numeric, 2) as avg_rating FROM reviews");
    $stmt->execute();
    $avgRating = $stmt->fetchColumn() ?? 0;
    
    // Get category counts
    $stmt = $conn->prepare("SELECT category, COUNT(*) as count FROM entities GROUP BY category ORDER BY count DESC");
    $stmt->execute();
    $categoryCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent reviews
    $stmt = $conn->prepare("SELECT r.*, e.name as entity_name 
                            FROM reviews r 
                            JOIN entities e ON r.entity_id = e.id 
                            ORDER BY r.review_date DESC 
                            LIMIT 5");
    $stmt->execute();
    $recentReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get top rated entities
    $stmt = $conn->prepare("SELECT e.id, e.name, ROUND(AVG(r.rating)::numeric, 1) as avg_rating, COUNT(r.id) as review_count 
                            FROM entities e 
                            JOIN reviews r ON e.id = r.entity_id 
                            GROUP BY e.id 
                            HAVING COUNT(r.id) > 0 
                            ORDER BY avg_rating DESC, review_count DESC 
                            LIMIT 5");
    $stmt->execute();
    $topRatedEntities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total_entities' => $totalEntities,
            'total_reviews' => $totalReviews,
            'avg_rating' => $avgRating,
            'reviews_per_entity' => $totalEntities > 0 ? round($totalReviews / $totalEntities, 1) : 0
        ],
        'category_counts' => $categoryCounts,
        'recent_reviews' => $recentReviews,
        'top_rated_entities' => $topRatedEntities
    ]);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?> 