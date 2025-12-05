<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config/config.php';
require_once 'controller/EntityController.php';
require_once 'controller/ReviewController.php';
require_once 'controller/UserController.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$endpoint = $request[0] ?? '';

try {
    switch ($method) {
        case 'GET':
            handleGetRequest($endpoint, $request);
            break;
        case 'POST':
            handlePostRequest($endpoint);
            break;
        case 'PUT':
            handlePutRequest($endpoint, $request);
            break;
        case 'DELETE':
            handleDeleteRequest($endpoint, $request);
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function handleGetRequest($endpoint, $request) {
    switch ($endpoint) {
        case 'entities':
            $entityController = new EntityController();
            $result = $entityController->getEntities();
            echo json_encode($result);
            break;
        
        case 'entity':
            $id = $request[1] ?? null;
            $entityController = new EntityController();
            $result = $entityController->getEntity($id);
            echo json_encode($result);
            break;
        
        case 'reviews':
            $entityId = $_GET['entity_id'] ?? null;
            $reviewController = new ReviewController();
            $result = $reviewController->getReviews($entityId);
            echo json_encode($result);
            break;
        
        case 'stats':
            $reviewController = new ReviewController();
            $result = $reviewController->getStats();
            echo json_encode($result);
            break;
        
        case 'user':
            $userController = new UserController();
            $result = $userController->getUser();
            echo json_encode($result);
            break;
        
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
    }
}

function handlePostRequest($endpoint) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($endpoint) {
        case 'review':
            $reviewController = new ReviewController();
            $result = $reviewController->createReview($input);
            echo json_encode($result);
            break;
        
        case 'login':
            $userController = new UserController();
            $result = $userController->login($input);
            echo json_encode($result);
            break;
        
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
    }
}

function handlePutRequest($endpoint, $request) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($endpoint) {
        case 'review':
            $id = $request[1] ?? null;
            $reviewController = new ReviewController();
            $result = $reviewController->updateReview($id, $input);
            echo json_encode($result);
            break;
        
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
    }
}

function handleDeleteRequest($endpoint, $request) {
    switch ($endpoint) {
        case 'review':
            $id = $request[1] ?? null;
            $reviewController = new ReviewController();
            $result = $reviewController->deleteReview($id);
            echo json_encode($result);
            break;
        
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
    }
}
?> 