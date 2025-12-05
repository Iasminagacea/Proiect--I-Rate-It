<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));

try {
    if ($method === 'GET') {
        // Check if requesting single entity
        if (isset($_GET['id']) && is_numeric($_GET['id'])) {
            $entity_id = intval($_GET['id']);
            
            // Get entity details
            $stmt = $conn->prepare("SELECT * FROM entities WHERE id = ?");
            $stmt->execute([$entity_id]);
            $entity = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$entity) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Entity not found']);
                exit;
            }
            
            // Get entity reviews with user information
            $stmt = $conn->prepare("SELECT r.*, u.username 
                                    FROM reviews r 
                                    JOIN users u ON r.user_id = u.id 
                                    WHERE r.entity_id = ? 
                                    ORDER BY r.review_date DESC");
            $stmt->execute([$entity_id]);
            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get entity statistics
            $stmt = $conn->prepare("SELECT 
                                    COUNT(*) as total_reviews,
                                    ROUND(AVG(rating)::numeric, 1) as avg_rating,
                                    COUNT(CASE WHEN rating = 5 THEN 1 END) as five_star,
                                    COUNT(CASE WHEN rating = 4 THEN 1 END) as four_star,
                                    COUNT(CASE WHEN rating = 3 THEN 1 END) as three_star,
                                    COUNT(CASE WHEN rating = 2 THEN 1 END) as two_star,
                                    COUNT(CASE WHEN rating = 1 THEN 1 END) as one_star
                                    FROM reviews 
                                    WHERE entity_id = ?");
            $stmt->execute([$entity_id]);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'entity' => $entity,
                'reviews' => $reviews,
                'stats' => $stats
            ]);
            
        } else {
            // Get all entities with optional filtering
            $search = $_GET['search'] ?? '';
            $category = $_GET['category'] ?? '';
            
            $sql = "SELECT e.*, 
                           COALESCE(ROUND(AVG(r.rating)::numeric, 1), 0) as avg_rating,
                           COUNT(r.id) as review_count
                    FROM entities e 
                    LEFT JOIN reviews r ON e.id = r.entity_id";
            
            $params = [];
            $conditions = [];
            
            if (!empty($search)) {
                $conditions[] = "(e.name ILIKE ? OR e.description ILIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            
            if (!empty($category)) {
                $conditions[] = "e.category = ?";
                $params[] = $category;
            }
            
            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(" AND ", $conditions);
            }
            
            $sql .= " GROUP BY e.id ORDER BY e.name";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $entities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get available categories
            $stmt = $conn->prepare("SELECT DISTINCT category FROM entities ORDER BY category");
            $stmt->execute();
            $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            echo json_encode([
                'success' => true,
                'entities' => $entities,
                'categories' => $categories
            ]);
        }
        
    } elseif ($method === 'POST') {
        // Create new entity (admin only)
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            exit;
        }
        
        // Check if user is admin
        $stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !$user['is_admin']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Admin access required']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        $name = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');
        $category = trim($input['category'] ?? '');
        $website = trim($input['website'] ?? '');
        $image_url = trim($input['image_url'] ?? '');
        
        if (empty($name) || empty($description) || empty($category)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Nume, descriere și categorie sunt obligatorii']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO entities (name, description, category, website, image_url) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $category, $website, $image_url]);
        
        $entity_id = $conn->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => 'Entitatea a fost adăugată cu succes',
            'entity_id' => $entity_id
        ]);
        
    } elseif ($method === 'PUT') {
        // Update entity (admin only)
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            exit;
        }
        
        // Check if user is admin
        $stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !$user['is_admin']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Admin access required']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $entity_id = $input['id'] ?? null;
        
        if (!$entity_id || !is_numeric($entity_id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID entitate invalid']);
            exit;
        }
        
        $name = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');
        $category = trim($input['category'] ?? '');
        $website = trim($input['website'] ?? '');
        $image_url = trim($input['image_url'] ?? '');
        
        if (empty($name) || empty($description) || empty($category)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Nume, descriere și categorie sunt obligatorii']);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE entities SET name = ?, description = ?, category = ?, website = ?, image_url = ? WHERE id = ?");
        $stmt->execute([$name, $description, $category, $website, $image_url, $entity_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Entitatea a fost actualizată cu succes'
        ]);
        
    } elseif ($method === 'DELETE') {
        // Delete entity (admin only)
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            exit;
        }
        
        // Check if user is admin
        $stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !$user['is_admin']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Admin access required']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $entity_id = $input['id'] ?? null;
        
        if (!$entity_id || !is_numeric($entity_id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID entitate invalid']);
            exit;
        }
        
        // Delete associated reviews first
        $stmt = $conn->prepare("DELETE FROM reviews WHERE entity_id = ?");
        $stmt->execute([$entity_id]);
        
        // Delete entity
        $stmt = $conn->prepare("DELETE FROM entities WHERE id = ?");
        $stmt->execute([$entity_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Entitatea a fost ștearsă cu succes'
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