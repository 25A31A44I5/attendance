<?php
// auth.php
session_start();

// Redirect if already logged in
if (isset($_SESSION['isAuthenticated']) && $_SESSION['isAuthenticated'] === true) {
    header("Location: dept.php");
    exit();
}

// Initialize variables
$error = '';
$success = '';
$activeTab = isset($_GET['tab']) && $_GET['tab'] === 'signup' ? 'signup' : 'login';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'login') {
        // Handle login
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $error = 'Please fill in all fields';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email';
        } elseif (strlen($password) < 6) {
            $error = 'Invalid credentials';
        } else {
            // In a real application, you would verify against database
            // This is a demo - you can implement your database logic here
            
            // For demo purposes, check against stored users in database
            // require_once 'config/database.php';
            // $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            // $stmt->execute([$email]);
            // $user = $stmt->fetch();
            
            // if ($user && password_verify($password, $user['password'])) {
            //     $_SESSION['isAuthenticated'] = true;
            //     $_SESSION['userEmail'] = $email;
            //     $_SESSION['userName'] = $user['name'];
            //     $_SESSION['userId'] = $user['id'];
            //     header("Location: dept.php");
            //     exit();
            // } else {
            //     $error = 'Invalid email or password';
            // }
            
            // Demo mode - accept any valid-looking credentials
            if (strlen($password) >= 6) {
                $_SESSION['isAuthenticated'] = true;
                $_SESSION['userEmail'] = $email;
                $_SESSION['userName'] = explode('@', $email)[0]; // Use part of email as name
                $_SESSION['userId'] = time(); // Temporary user ID
                
                // Redirect to department selection
                header("Location: dept.php");
                exit();
            } else {
                $error = 'Invalid email or password';
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'signup') {
        // Handle signup
        $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($name) || empty($email) || empty($password) || empty($confirmPassword)) {
            $error = 'Please fill in all fields';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match';
        } else {
            // In a real application, you would save to database
            // require_once 'config/database.php';
            
            // Check if user already exists
            // $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            // $stmt->execute([$email]);
            // if ($stmt->fetch()) {
            //     $error = 'User already exists';
            // } else {
            //     // Hash password and save user
            //     $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            //     $stmt = $pdo->prepare("INSERT INTO users (name, email, password, created_at) VALUES (?, ?, ?, NOW())");
            //     if ($stmt->execute([$name, $email, $hashedPassword])) {
            //         $success = 'Account created successfully! You can now login.';
            //         $activeTab = 'login'; // Switch to login tab
            //     } else {
            //         $error = 'Failed to create account. Please try again.';
            //     }
            // }
            
            // Demo mode - simulate successful signup
            $success = 'Account created successfully! You can now login.';
            $activeTab = 'login'; // Switch to login tab
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentication | Attendance System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 90%;
            max-width: 400px;
            padding: 40px;
        }
        h2 {
            color: #333;
            font-size: 2em;
            margin-bottom: 30px;
            text-align: center;
        }
        .tab-container {
            display: flex;
            margin-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
        }
        .tab {
            flex: 1;
            text-align: center;
            padding: 10px;
            cursor: pointer;
            color: #666;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }
        .tab.active {
            color: #667eea;
            border-bottom: 3px solid #667eea;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            margin-top: 20px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .forgot-password {
            text-align: right;
            margin-top: 10px;
        }
        .forgot-password a {
            color: #667eea;
            text-decoration: none;
            font-size: 0.9em;
        }
        .forgot-password a:hover {
            text-decoration: underline;
        }
        .error-message {
            color: #dc3545;
            font-size: 0.9em;
            margin-top: 10px;
            padding: 10px;
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 8px;
            display: <?php echo !empty($error) ? 'block' : 'none'; ?>;
            text-align: center;
        }
        .success-message {
            color: #155724;
            font-size: 0.9em;
            margin-top: 10px;
            padding: 10px;
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 8px;
            display: <?php echo !empty($success) ? 'block' : 'none'; ?>;
            text-align: center;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #6c757d;
            text-decoration: none;
            font-size: 0.9em;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>🔐 Authentication</h2>
        
        <div class="tab-container">
            <a href="?tab=login" class="tab <?php echo $activeTab === 'login' ? 'active' : ''; ?>" id="loginTab">Login</a>
            <a href="?tab=signup" class="tab <?php echo $activeTab === 'signup' ? 'active' : ''; ?>" id="signupTab">Sign Up</a>
        </div>

        <!-- Error/Success Messages -->
        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Login Form -->
        <div id="loginForm" style="display: <?php echo $activeTab === 'login' ? 'block' : 'none'; ?>;">
            <form method="POST" action="">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label for="loginEmail">Email</label>
                    <input type="email" id="loginEmail" name="email" placeholder="Enter your email" required>
                </div>
                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <input type="password" id="loginPassword" name="password" placeholder="Enter your password" required>
                </div>
                <div class="forgot-password">
                    <a href="forgot_password.php">Forgot Password?</a>
                </div>
                <button type="submit" class="btn">Login</button>
            </form>
        </div>

        <!-- Sign Up Form -->
        <div id="signupForm" style="display: <?php echo $activeTab === 'signup' ? 'block' : 'none'; ?>;">
            <form method="POST" action="">
                <input type="hidden" name="action" value="signup">
                <div class="form-group">
                    <label for="signupName">Full Name</label>
                    <input type="text" id="signupName" name="name" placeholder="Enter your full name" required>
                </div>
                <div class="form-group">
                    <label for="signupEmail">Email</label>
                    <input type="email" id="signupEmail" name="email" placeholder="Enter your email" required>
                </div>
                <div class="form-group">
                    <label for="signupPassword">Password</label>
                    <input type="password" id="signupPassword" name="password" placeholder="Create a password" required>
                </div>
                <div class="form-group">
                    <label for="signupConfirmPassword">Confirm Password</label>
                    <input type="password" id="signupConfirmPassword" name="confirm_password" placeholder="Confirm your password" required>
                </div>
                <button type="submit" class="btn">Sign Up</button>
            </form>
        </div>
        
        <div class="back-link">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>

    <script>
        // Client-side validation and UX improvements
        document.addEventListener('DOMContentLoaded', function() {
            // Login form validation
            const loginForm = document.querySelector('#loginForm form');
            if (loginForm) {
                loginForm.addEventListener('submit', function(e) {
                    const email = document.getElementById('loginEmail').value;
                    const password = document.getElementById('loginPassword').value;
                    
                    if (!email || !password) {
                        e.preventDefault();
                        showError('Please fill in all fields');
                    } else if (!isValidEmail(email)) {
                        e.preventDefault();
                        showError('Please enter a valid email');
                    }
                });
            }

            // Signup form validation
            const signupForm = document.querySelector('#signupForm form');
            if (signupForm) {
                signupForm.addEventListener('submit', function(e) {
                    const name = document.getElementById('signupName').value;
                    const email = document.getElementById('signupEmail').value;
                    const password = document.getElementById('signupPassword').value;
                    const confirmPassword = document.getElementById('signupConfirmPassword').value;
                    
                    if (!name || !email || !password || !confirmPassword) {
                        e.preventDefault();
                        showError('Please fill in all fields');
                    } else if (!isValidEmail(email)) {
                        e.preventDefault();
                        showError('Please enter a valid email');
                    } else if (password.length < 6) {
                        e.preventDefault();
                        showError('Password must be at least 6 characters');
                    } else if (password !== confirmPassword) {
                        e.preventDefault();
                        showError('Passwords do not match');
                    }
                });
            }
        });

        function isValidEmail(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        }

        function showError(message) {
            // Create or update error message
            let errorDiv = document.querySelector('.error-message');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                const container = document.querySelector('.container');
                container.insertBefore(errorDiv, container.querySelector('.tab-container').nextSibling);
            }
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
            
            setTimeout(() => {
                errorDiv.style.display = 'none';
            }, 3000);
        }
    </script>
</body>
</html>