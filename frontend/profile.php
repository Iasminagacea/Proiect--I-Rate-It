<?php
// Check if user is logged in first
require_once '../backend/config/config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

// Redirect to HTML version
header('Location: profile.html');
exit;
?>
