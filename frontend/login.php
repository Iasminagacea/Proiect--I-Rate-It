<?php
require_once '../backend/config/config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.html');
    exit;
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $_SESSION['error_message'] = 'Toate câmpurile sunt obligatorii.';
        header('Location: login.html');
        exit;
    }
    
    try {
        $stmt = $conn->prepare("SELECT id, username, password, is_admin FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = $user['is_admin'];
            
            header('Location: dashboard.html');
            exit;
        } else {
            $_SESSION['error_message'] = 'Numele de utilizator sau parola sunt incorecte.';
            header('Location: login.html');
            exit;
        }
    } catch(PDOException $e) {
        $_SESSION['error_message'] = 'Eroare la conectarea la baza de date.';
        header('Location: login.html');
        exit;
    }
}

// If not POST request, redirect to login page
header('Location: login.html');
exit;
?>
