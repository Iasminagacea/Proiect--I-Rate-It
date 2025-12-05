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

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $_SESSION['error_message'] = 'Toate câmpurile sunt obligatorii.';
        header('Location: register.html');
        exit;
    }
    
    if ($password !== $confirm_password) {
        $_SESSION['error_message'] = 'Parolele nu coincid.';
        header('Location: register.html');
        exit;
    }
    
    if (strlen($password) < 6) {
        $_SESSION['error_message'] = 'Parola trebuie să aibă cel puțin 6 caractere.';
        header('Location: register.html');
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = 'Adresa de email nu este validă.';
        header('Location: register.html');
        exit;
    }
    
    try {
        // Check if username already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $_SESSION['error_message'] = 'Numele de utilizator este deja folosit.';
            header('Location: register.html');
            exit;
        }
        
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $_SESSION['error_message'] = 'Adresa de email este deja folosită.';
            header('Location: register.html');
            exit;
        }
        
        // Create user
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$username, $email, $hashed_password]);
        
        $_SESSION['success_message'] = 'Contul a fost creat cu succes! Vă puteți autentifica acum.';
        header('Location: login.html');
        exit;
        
    } catch(PDOException $e) {
        $_SESSION['error_message'] = 'Eroare la crearea contului. Vă rugăm încercați din nou.';
        header('Location: register.html');
        exit;
    }
}

// If not POST request, redirect to register page
header('Location: register.html');
exit;
?>
