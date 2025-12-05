<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';
require_once '../model/language_filter.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Get reviews with optional filtering
        $entity_id = $_GET['entity_id'] ?? null;
        $user_id = $_GET['user_id'] ?? null;
        $limit = intval($_GET['limit'] ?? 50);
        $offset = intval($_GET['offset'] ?? 0);
        
        $sql = "SELECT r.*, u.username, e.name as entity_name, e.category as entity_category 
                FROM reviews r 
                JOIN users u ON r.user_id = u.id 
                JOIN entities e ON r.entity_id = e.id";
        
        $params = [];
        $conditions = [];
        
        if ($entity_id && is_numeric($entity_id)) {
            $conditions[] = "r.entity_id = ?";
            $params[] = $entity_id;
        }
        
        if ($user_id && is_numeric($user_id)) {
            $conditions[] = "r.user_id = ?";
            $params[] = $user_id;
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }
        
        $sql .= " ORDER BY r.review_date DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'reviews' => $reviews
        ]);
        
    } elseif ($method === 'POST') {
        // Create new review
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        $entity_id = intval($input['entity_id'] ?? 0);
        $rating = intval($input['rating'] ?? 0);
        $review_text = trim($input['review_text'] ?? '');
        $pros = trim($input['pros'] ?? '');
        $cons = trim($input['cons'] ?? '');
        
        // Validation
        if ($entity_id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID entitate invalid']);
            exit;
        }
        
        if ($rating < 1 || $rating > 5) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Rating trebuie să fie între 1 și 5']);
            exit;
        }
        
        if (empty($review_text)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Textul recenziei este obligatoriu']);
            exit;
        }
        
        // Check if entity exists
        $stmt = $conn->prepare("SELECT id FROM entities WHERE id = ?");
        $stmt->execute([$entity_id]);
        if (!$stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Entitatea nu există']);
            exit;
        }
        
        // Check if user already reviewed this entity
        $stmt = $conn->prepare("SELECT id FROM reviews WHERE entity_id = ? AND user_id = ?");
        $stmt->execute([$entity_id, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Ați evaluat deja această entitate']);
            exit;
        }
        
        // Filter content for inappropriate language
        $filter_result = filterContent($review_text);
        if (!$filter_result['is_clean']) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Conținutul conține limbaj necorespunzător: ' . implode(', ', $filter_result['found_words'])
            ]);
            exit;
        }
        
        $filter_result = filterContent($pros);
        if (!$filter_result['is_clean']) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Punctele forte conțin limbaj necorespunzător: ' . implode(', ', $filter_result['found_words'])
            ]);
            exit;
        }
        
        $filter_result = filterContent($cons);
        if (!$filter_result['is_clean']) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Punctele slabe conțin limbaj necorespunzător: ' . implode(', ', $filter_result['found_words'])
            ]);
            exit;
        }
        
        // Insert review
        $stmt = $conn->prepare("INSERT INTO reviews (entity_id, user_id, rating, review_text, pros, cons, review_date) 
                                VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$entity_id, $_SESSION['user_id'], $rating, $review_text, $pros, $cons]);
        
        $review_id = $conn->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => 'Recenzia a fost adăugată cu succes',
            'review_id' => $review_id
        ]);
        
    } elseif ($method === 'PUT') {
        // Update existing review
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        $review_id = intval($input['id'] ?? 0);
        $rating = intval($input['rating'] ?? 0);
        $review_text = trim($input['review_text'] ?? '');
        $pros = trim($input['pros'] ?? '');
        $cons = trim($input['cons'] ?? '');
        
        // Validation
        if ($review_id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID recenzie invalid']);
            exit;
        }
        
        if ($rating < 1 || $rating > 5) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Rating trebuie să fie între 1 și 5']);
            exit;
        }
        
        if (empty($review_text)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Textul recenziei este obligatoriu']);
            exit;
        }
        
        // Check if review exists and belongs to user
        $stmt = $conn->prepare("SELECT id FROM reviews WHERE id = ? AND user_id = ?");
        $stmt->execute([$review_id, $_SESSION['user_id']]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Nu puteți modifica această recenzie']);
            exit;
        }
        
        // Filter content for inappropriate language
        $filter_result = filterContent($review_text);
        if (!$filter_result['is_clean']) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Conținutul conține limbaj necorespunzător: ' . implode(', ', $filter_result['found_words'])
            ]);
            exit;
        }
        
        $filter_result = filterContent($pros);
        if (!$filter_result['is_clean']) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Punctele forte conțin limbaj necorespunzător: ' . implode(', ', $filter_result['found_words'])
            ]);
            exit;
        }
        
        $filter_result = filterContent($cons);
        if (!$filter_result['is_clean']) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'error' => 'Punctele slabe conțin limbaj necorespunzător: ' . implode(', ', $filter_result['found_words'])
            ]);
            exit;
        }
        
        // Update review
        $stmt = $conn->prepare("UPDATE reviews SET rating = ?, review_text = ?, pros = ?, cons = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$rating, $review_text, $pros, $cons, $review_id, $_SESSION['user_id']]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Recenzia a fost actualizată cu succes'
        ]);
        
    } elseif ($method === 'DELETE') {
        // Delete review
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $review_id = intval($input['id'] ?? 0);
        
        if ($review_id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID recenzie invalid']);
            exit;
        }
        
        // Check if review exists and belongs to user (or user is admin)
        $stmt = $conn->prepare("SELECT u.is_admin FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.id = ? AND (r.user_id = ? OR u.is_admin = TRUE)");
        $stmt->execute([$review_id, $_SESSION['user_id']]);
        $review = $stmt->fetch();
        
        if (!$review) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Nu puteți șterge această recenzie']);
            exit;
        }
        
        // Delete review
        $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$review_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Recenzia a fost ștearsă cu succes'
        ]);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    }
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?> 