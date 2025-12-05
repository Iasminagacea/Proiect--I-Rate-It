<?php
require_once 'model/UserModel.php';

class UserController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new UserModel();
    }
    
    public function getUser() {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            return ['error' => 'Unauthorized'];
        }
        
        try {
            $user = $this->userModel->getUserProfile($_SESSION['user_id']);
            return [
                'success' => true,
                'data' => $user
            ];
        } catch (Exception $e) {
            http_response_code(500);
            return ['error' => $e->getMessage()];
        }
    }
    
    public function login($data) {
        if (!isset($data['username']) || !isset($data['password'])) {
            http_response_code(400);
            return ['error' => 'Username and password required'];
        }
        
        try {
            $user = $this->userModel->loginUser($data['username'], $data['password']);
            
            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['is_admin'] = $user['is_admin'];
                
                return [
                    'success' => true,
                    'message' => 'Login successful',
                    'user' => $user
                ];
            } else {
                http_response_code(401);
                return ['error' => 'Invalid credentials'];
            }
        } catch (Exception $e) {
            http_response_code(500);
            return ['error' => $e->getMessage()];
        }
    }
}
?> 