<?php
require_once '../backend/config/config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

try {
    $stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user || !$user['is_admin']) {
        $_SESSION['error_message'] = 'Acces interzis. Este necesar să fiți administrator.';
        header('Location: dashboard.html');
        exit;
    }
    
} catch(PDOException $e) {
    $_SESSION['error_message'] = 'Eroare la verificarea permisiunilor.';
    header('Location: dashboard.html');
    exit;
}

// Redirect to HTML version
header('Location: add-entity.html');
exit;
?>
