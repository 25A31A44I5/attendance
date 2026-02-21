<?php
require_once 'db_config.php';

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login_form.html');
        exit();
    }
}

// Get current user info
function getCurrentUser() {
    if (isLoggedIn()) {
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'],
            'department' => $_SESSION['user_department'] ?? null,
            'roll_number' => $_SESSION['user_roll'] ?? null
        ];
    }
    return null;
}

// For AJAX requests to check session
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode([
        'logged_in' => isLoggedIn(),
        'user' => getCurrentUser()
    ]);
    exit();
}
?>