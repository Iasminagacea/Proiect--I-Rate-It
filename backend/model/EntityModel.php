<?php
require_once 'config/config.php';

class EntityModel {
    private $conn;
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }
    
    public function getAllEntities() {
        $stmt = $this->conn->prepare("SELECT e.id, e.name, e.category, e.description, 
                                COALESCE(ROUND(AVG(r.rating)::numeric, 1), 0) as avg_rating,
                                COUNT(r.id) as review_count
                                FROM entities e
                                LEFT JOIN reviews r ON e.id = r.entity_id
                                GROUP BY e.id
                                ORDER BY e.id");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getEntityById($id) {
        $stmt = $this->conn->prepare("SELECT e.*, 
                                COALESCE(ROUND(AVG(r.rating)::numeric, 1), 0) as avg_rating,
                                COUNT(r.id) as review_count
                                FROM entities e
                                LEFT JOIN reviews r ON e.id = r.entity_id
                                WHERE e.id = ?
                                GROUP BY e.id");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getEntityCategories() {
        $stmt = $this->conn->prepare("SELECT DISTINCT category FROM entities ORDER BY category");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
?> 