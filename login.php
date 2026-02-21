<?php
require_once 'db_config.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    
    // Validation
    if (empty($email) || empty($password)) {
        $response['message'] = "Email and password are required";
    } else {
        // Check user credentials
        $query = "SELECT id, full_name, email, password, department, roll_number FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            // Verify password
            if (password_verify($password, $row['password'])) {
                // Password is correct, start session
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = $row['full_name'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['user_department'] = $row['department'];
                $_SESSION['user_roll'] = $row['roll_number'];
                $_SESSION['logged_in'] = true;
                
                $response['success'] = true;
                $response['message'] = "Login successful!";
                $response['redirect'] = 'dept.html';
            } else {
                $response['message'] = "Invalid email or password";
            }
        } else {
            $response['message'] = "Invalid email or password";
        }
        
        mysqli_stmt_close($stmt);
    }
}

// For AJAX requests
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// For regular form submission
if ($response['success']) {
    header('Location: ' . $response['redirect']);
    exit();
} else {
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Login Failed</title>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
            .error { color: red; }
            .btn { 
                display: inline-block; 
                padding: 10px 20px; 
                background: #667eea; 
                color: white; 
                text-decoration: none; 
                border-radius: 5px; 
                margin-top: 20px; 
            }
        </style>
    </head>
    <body>
        <h2 class='error'>✗ Login Failed</h2>
        <p>{$response['message']}</p>
        <a href='login_form.html' class='btn'>Try Again</a>
    </body>
    </html>";
}
?>