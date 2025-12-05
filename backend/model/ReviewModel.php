<?php
require_once 'config/config.php';

class ReviewModel {
    private $conn;
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }
    
    public function getReviews($entityId = null) {
        if ($entityId) {
            $stmt = $this->conn->prepare("SELECT r.*, u.username as reviewer_username 
                                    FROM reviews r 
                                    LEFT JOIN users u ON r.user_id = u.id 
                                    WHERE r.entity_id = ? 
                                    ORDER BY r.review_date DESC");
            $stmt->execute([$entityId]);
        } else {
            $stmt = $this->conn->prepare("SELECT r.*, u.username as reviewer_username, e.name as entity_name 
                                    FROM reviews r 
                                    LEFT JOIN users u ON r.user_id = u.id 
                                    LEFT JOIN entities e ON r.entity_id = e.id 
                                    ORDER BY r.review_date DESC 
                                    LIMIT 20");
            $stmt->execute();
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function createReview($data, $userId, $username) {
        $required = ['entity_id', 'rating', 'review_text', 'pros', 'cons'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new Exception("Field '$field' is required");
            }
        }
        
        // Check if user already has a review for this entity
        $stmt = $this->conn->prepare("SELECT id FROM reviews WHERE user_id = ? AND entity_id = ?");
        $stmt->execute([$userId, $data['entity_id']]);
        if ($stmt->fetch()) {
            throw new Exception('You already have a review for this entity');
        }
        
        $stmt = $this->conn->prepare("INSERT INTO reviews (entity_id, user_id, reviewer_name, rating, review_text, pros, cons) 
                                VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['entity_id'],
            $userId,
            $username,
            $data['rating'],
            $data['review_text'],
            $data['pros'],
            $data['cons']
        ]);
        
        return true;
    }
    
    public function updateReview($id, $data, $userId) {
        // Verify ownership
        $stmt = $this->conn->prepare("SELECT user_id FROM reviews WHERE id = ?");
        $stmt->execute([$id]);
        $review = $stmt->fetch();
        
        if (!$review || $review['user_id'] != $userId) {
            throw new Exception('Unauthorized to update this review');
        }
        
        $stmt = $this->conn->prepare("UPDATE reviews SET rating = ?, review_text = ?, pros = ?, cons = ? 
                                WHERE id = ? AND user_id = ?");
        $stmt->execute([
            $data['rating'],
            $data['review_text'],
            $data['pros'],
            $data['cons'],
            $id,
            $userId
        ]);
        
        return true;
    }
    
    public function deleteReview($id, $userId) {
        // Verify ownership
        $stmt = $this->conn->prepare("SELECT user_id FROM reviews WHERE id = ?");
        $stmt->execute([$id]);
        $review = $stmt->fetch();
        
        if (!$review || $review['user_id'] != $userId) {
            throw new Exception('Unauthorized to delete this review');
        }
        
        $stmt = $this->conn->prepare("DELETE FROM reviews WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        
        return true;
    }
    
    public function getStats() {
        $stats = [];
        
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM entities");
        $stmt->execute();
        $stats['total_entities'] = $stmt->fetchColumn();
        
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM reviews");
        $stmt->execute();
        $stats['total_reviews'] = $stmt->fetchColumn();
        
        $stmt = $this->conn->prepare("SELECT ROUND(AVG(rating)::numeric, 2) as avg_rating FROM reviews");
        $stmt->execute();
        $stats['avg_rating'] = $stmt->fetchColumn();
        
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM users");
        $stmt->execute();
        $stats['total_users'] = $stmt->fetchColumn();
        
        return $stats;
    }
}
?> 