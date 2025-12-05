<?php
require_once 'model/ReviewModel.php';

class ReviewController {
    private $reviewModel;
    
    public function __construct() {
        $this->reviewModel = new ReviewModel();
    }
    
    public function getReviews($entityId = null) {
        try {
            $reviews = $this->reviewModel->getReviews($entityId);
            return [
                'success' => true,
                'data' => $reviews
            ];
        } catch (Exception $e) {
            http_response_code(500);
            return ['error' => $e->getMessage()];
        }
    }
    
    public function createReview($data) {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            return ['error' => 'Unauthorized'];
        }
        
        try {
            $this->reviewModel->createReview($data, $_SESSION['user_id'], $_SESSION['username']);
            return [
                'success' => true,
                'message' => 'Review created successfully'
            ];
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'already have a review') !== false) {
                http_response_code(400);
            } else {
                http_response_code(500);
            }
            return ['error' => $e->getMessage()];
        }
    }
    
    public function updateReview($id, $data) {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            return ['error' => 'Unauthorized'];
        }
        
        if (!$id) {
            http_response_code(400);
            return ['error' => 'Review ID required'];
        }
        
        try {
            $this->reviewModel->updateReview($id, $data, $_SESSION['user_id']);
            return [
                'success' => true,
                'message' => 'Review updated successfully'
            ];
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Unauthorized') !== false) {
                http_response_code(403);
            } else {
                http_response_code(500);
            }
            return ['error' => $e->getMessage()];
        }
    }
    
    public function deleteReview($id) {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            return ['error' => 'Unauthorized'];
        }
        
        if (!$id) {
            http_response_code(400);
            return ['error' => 'Review ID required'];
        }
        
        try {
            $this->reviewModel->deleteReview($id, $_SESSION['user_id']);
            return [
                'success' => true,
                'message' => 'Review deleted successfully'
            ];
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Unauthorized') !== false) {
                http_response_code(403);
            } else {
                http_response_code(500);
            }
            return ['error' => $e->getMessage()];
        }
    }
    
    public function getStats() {
        try {
            $stats = $this->reviewModel->getStats();
            return [
                'success' => true,
                'data' => $stats
            ];
        } catch (Exception $e) {
            http_response_code(500);
            return ['error' => $e->getMessage()];
        }
    }
}
?> 