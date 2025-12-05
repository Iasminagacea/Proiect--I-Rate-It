<?php
require_once 'config/config.php';

class UserModel {
    private $conn;
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }
    
    public function getUserProfile($userId) {
        $stmt = $this->conn->prepare("SELECT u.username, u.email, u.created_at, u.is_admin,
                                COUNT(r.id) as total_reviews,
                                ROUND(AVG(r.rating)::numeric, 1) as avg_rating
                                FROM users u
                                LEFT JOIN reviews r ON u.id = r.user_id
                                WHERE u.id = ?
                                GROUP BY u.id");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function loginUser($username, $password) {
        $stmt = $this->conn->prepare("SELECT id, username, password, is_admin FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            return [
                'id' => $user['id'],
                'username' => $user['username'],
                'is_admin' => (bool)$user['is_admin']
            ];
        }
        
        return false;
    }
}
?> 