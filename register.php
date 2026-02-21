<?php
require_once 'db_config.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $check_email = "SELECT id FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $check_email);
        
        if (mysqli_num_rows($result) > 0) {
            $errors[] = "Email already registered";
        }
    }
    
    // If no errors, insert user
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $insert_query = "INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($stmt, "sss", $full_name, $email, $hashed_password);
        
        if (mysqli_stmt_execute($stmt)) {
            $response['success'] = true;
            $response['message'] = "Registration successful! Please login.";
            
            // Set session for auto-login (optional)
            $_SESSION['registration_success'] = true;
            $_SESSION['registered_email'] = $email;
        } else {
            $response['message'] = "Registration failed: " . mysqli_error($conn);
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $response['message'] = implode("<br>", $errors);
    }
}

// If it's not a POST request, redirect to registration page
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register_form.html');
    exit();
}

// Return JSON response for AJAX requests
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// For regular form submission
if ($response['success']) {
    // Redirect to login page after 2 seconds
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Registration Success</title>
        <meta http-equiv='refresh' content='2;url=login_form.html'>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
            .success { color: green; }
        </style>
    </head>
    <body>
        <h2 class='success'>✓ Registration Successful!</h2>
        <p>{$response['message']}</p>
        <p>Redirecting to login page...</p>
    </body>
    </html>";
} else {
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Registration Failed</title>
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
        <h2 class='error'>✗ Registration Failed</h2>
        <p>{$response['message']}</p>
        <a href='register_form.html' class='btn'>Try Again</a>
    </body>
    </html>";
}
?>