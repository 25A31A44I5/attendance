<?php
// register.php
session_start();

// Redirect if already logged in
if (isset($_SESSION['isAuthenticated']) && $_SESSION['isAuthenticated'] === true) {
    header("Location: dept.php");
    exit();
}

// Include configuration and database
require_once 'config/database.php';

// Initialize variables
$error = '';
$success = '';
$formData = [
    'full_name' => '',
    'email' => '',
    'roll_number' => '',
    'department' => '',
    'year' => ''
];

// Department list (can be fetched from database)
$departments = [
    'CSE' => 'Computer Science Engineering',
    'ECE' => 'Electronics & Communication Engineering',
    'MECH' => 'Mechanical Engineering',
    'CIVIL' => 'Civil Engineering',
    'EEE' => 'Electrical & Electronics Engineering',
    'IT' => 'Information Technology',
    'AIML' => 'Artificial Intelligence & Machine Learning',
    'CSBS' => 'Computer Science & Business Systems'
];

// Academic years
$years = ['1st Year', '2nd Year', '3rd Year', '4th Year'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid request origin';
    } else {
        
        // Get and sanitize form data
        $formData['full_name'] = trim(filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING));
        $formData['email'] = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
        $formData['roll_number'] = trim(filter_input(INPUT_POST, 'roll_number', FILTER_SANITIZE_STRING));
        $formData['department'] = filter_input(INPUT_POST, 'department', FILTER_SANITIZE_STRING);
        $formData['year'] = filter_input(INPUT_POST, 'year', FILTER_SANITIZE_STRING);
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        $errors = [];
        
        // Name validation
        if (empty($formData['full_name'])) {
            $errors[] = 'Full name is required';
        } elseif (strlen($formData['full_name']) < 3) {
            $errors[] = 'Name must be at least 3 characters long';
        } elseif (!preg_match("/^[a-zA-Z\s]+$/", $formData['full_name'])) {
            $errors[] = 'Name can only contain letters and spaces';
        }
        
        // Email validation
        if (empty($formData['email'])) {
            $errors[] = 'Email is required';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address';
        } else {
            // Check if email already exists
            try {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$formData['email']]);
                if ($stmt->fetch()) {
                    $errors[] = 'Email already registered';
                }
            } catch (PDOException $e) {
                error_log("Database error: " . $e->getMessage());
                $errors[] = 'System error. Please try again later.';
            }
        }
        
        // Roll number validation
        if (empty($formData['roll_number'])) {
            $errors[] = 'Roll number is required';
        } elseif (!preg_match("/^[0-9A-Z-]+$/", $formData['roll_number'])) {
            $errors[] = 'Invalid roll number format';
        }
        
        // Department validation
        if (empty($formData['department']) || !array_key_exists($formData['department'], $departments)) {
            $errors[] = 'Please select a valid department';
        }
        
        // Year validation
        if (empty($formData['year']) || !in_array($formData['year'], $years)) {
            $errors[] = 'Please select a valid academic year';
        }
        
        // Password validation
        if (empty($password)) {
            $errors[] = 'Password is required';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long';
        } elseif (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/", $password)) {
            $errors[] = 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character';
        }
        
        // Confirm password validation
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match';
        }
        
        // If no errors, proceed with registration
        if (empty($errors)) {
            try {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Generate email verification token
                $verificationToken = bin2hex(random_bytes(32));
                
                // Insert user into database
                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, email, roll_number, department, year, password, verification_token, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                if ($stmt->execute([
                    $formData['full_name'],
                    $formData['email'],
                    $formData['roll_number'],
                    $formData['department'],
                    $formData['year'],
                    $hashedPassword,
                    $verificationToken
                ])) {
                    // Send verification email
                    sendVerificationEmail($formData['email'], $verificationToken, $formData['full_name']);
                    
                    // Set success message
                    $_SESSION['success_message'] = 'Registration successful! Please check your email to verify your account.';
                    
                    // Redirect to login page
                    header("Location: auth.php?registered=1");
                    exit();
                } else {
                    $error = 'Registration failed. Please try again.';
                }
                
            } catch (PDOException $e) {
                error_log("Registration error: " . $e->getMessage());
                $error = 'System error. Please try again later.';
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Function to send verification email
function sendVerificationEmail($email, $token, $name) {
    $subject = "Verify Your Email - Attendance System";
    $verificationLink = "http://" . $_SERVER['HTTP_HOST'] . "/verify.php?token=" . $token;
    
    $message = "
    <html>
    <head>
        <title>Email Verification</title>
    </head>
    <body>
        <h2>Welcome to Attendance System, $name!</h2>
        <p>Please click the link below to verify your email address:</p>
        <p><a href='$verificationLink'>Verify Email</a></p>
        <p>If you didn't register for an account, please ignore this email.</p>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@attendance-system.com" . "\r\n";
    
    mail($email, $subject, $message, $headers);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Attendance System</title>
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
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 90%;
            max-width: 600px;
            padding: 40px;
        }
        h2 {
            color: #333;
            font-size: 2em;
            margin-bottom: 30px;
            text-align: center;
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
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        input:focus, select:focus {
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
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
        .error-message {
            color: #dc3545;
            font-size: 0.9em;
            margin-top: 5px;
            background: #f8d7da;
            padding: 10px;
            border-radius: 5px;
            display: <?php echo !empty($error) ? 'block' : 'none'; ?>;
        }
        .success-message {
            color: #155724;
            background: #d4edda;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: <?php echo !empty($success) ? 'block' : 'none'; ?>;
        }
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 3px;
            background: #e0e0e0;
            width: 0;
            transition: all 0.3s;
        }
        .password-requirements {
            font-size: 0.85em;
            color: #666;
            margin-top: 5px;
            padding-left: 10px;
        }
        .password-requirements li {
            margin-bottom: 3px;
        }
        .password-requirements .valid {
            color: #28a745;
        }
        .password-requirements .invalid {
            color: #dc3545;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        @media (max-width: 480px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        .back-link {
            text-align: center;
            margin-top: 15px;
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
        <h2>📝 Create Account</h2>
        
        <?php if (!empty($success)): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" id="registrationForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" required 
                       value="<?php echo htmlspecialchars($formData['full_name']); ?>"
                       placeholder="Enter your full name"
                       pattern="[A-Za-z\s]+"
                       title="Name can only contain letters and spaces">
            </div>
            
            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo htmlspecialchars($formData['email']); ?>"
                       placeholder="Enter your email">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="roll_number">Roll Number *</label>
                    <input type="text" id="roll_number" name="roll_number" required 
                           value="<?php echo htmlspecialchars($formData['roll_number']); ?>"
                           placeholder="e.g., 2024CSE001"
                           pattern="[0-9A-Z-]+"
                           title="Roll number can contain numbers, letters, and hyphens">
                </div>
                
                <div class="form-group">
                    <label for="department">Department *</label>
                    <select id="department" name="department" required>
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $code => $name): ?>
                        <option value="<?php echo $code; ?>" <?php echo $formData['department'] === $code ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($code . ' - ' . $name); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="year">Academic Year *</label>
                <select id="year" name="year" required>
                    <option value="">Select Year</option>
                    <?php foreach ($years as $year): ?>
                    <option value="<?php echo $year; ?>" <?php echo $formData['year'] === $year ? 'selected' : ''; ?>>
                        <?php echo $year; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" required 
                       placeholder="Create a strong password"
                       onkeyup="checkPasswordStrength()">
                <div class="password-strength" id="passwordStrength"></div>
                <ul class="password-requirements" id="passwordRequirements">
                    <li id="reqLength">At least 8 characters</li>
                    <li id="reqLower">At least one lowercase letter</li>
                    <li id="reqUpper">At least one uppercase letter</li>
                    <li id="reqNumber">At least one number</li>
                    <li id="reqSpecial">At least one special character (@$!%*?&)</li>
                </ul>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" required 
                       placeholder="Confirm your password"
                       onkeyup="checkPasswordMatch()">
                <div class="error-message" id="passwordError" style="display: none;"></div>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" name="terms" required>
                    I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and 
                    <a href="privacy.php" target="_blank">Privacy Policy</a>
                </label>
            </div>
            
            <button type="submit" class="btn" id="submitBtn">Create Account</button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="auth.php">Login here</a>
        </div>
        
        <div class="back-link">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>

    <script>
        // Password strength checker
        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const strengthBar = document.getElementById('passwordStrength');
            
            // Check requirements
            const requirements = {
                length: password.length >= 8,
                lower: /[a-z]/.test(password),
                upper: /[A-Z]/.test(password),
                number: /[0-9]/.test(password),
                special: /[@$!%*?&]/.test(password)
            };
            
            // Update requirement indicators
            document.getElementById('reqLength').className = requirements.length ? 'valid' : 'invalid';
            document.getElementById('reqLower').className = requirements.lower ? 'valid' : 'invalid';
            document.getElementById('reqUpper').className = requirements.upper ? 'valid' : 'invalid';
            document.getElementById('reqNumber').className = requirements.number ? 'valid' : 'invalid';
            document.getElementById('reqSpecial').className = requirements.special ? 'valid' : 'invalid';
            
            // Calculate strength
            const strength = Object.values(requirements).filter(Boolean).length;
            const strengthPercentage = (strength / 5) * 100;
            
            // Update strength bar
            strengthBar.style.width = strengthPercentage + '%';
            
            // Color based on strength
            if (strengthPercentage <= 40) {
                strengthBar.style.backgroundColor = '#dc3545';
            } else if (strengthPercentage <= 60) {
                strengthBar.style.backgroundColor = '#ffc107';
            } else {
                strengthBar.style.backgroundColor = '#28a745';
            }
        }
        
        // Check password match
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const errorDiv = document.getElementById('passwordError');
            
            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    errorDiv.style.display = 'none';
                    document.getElementById('confirm_password').style.borderColor = '#28a745';
                } else {
                    errorDiv.style.display = 'block';
                    errorDiv.textContent = 'Passwords do not match';
                    document.getElementById('confirm_password').style.borderColor = '#dc3545';
                }
            } else {
                errorDiv.style.display = 'none';
                document.getElementById('confirm_password').style.borderColor = '#e0e0e0';
            }
        }
        
        // Form validation
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const terms = document.querySelector('input[name="terms"]').checked;
            
            if (!terms) {
                e.preventDefault();
                alert('Please agree to the Terms of Service and Privacy Policy');
                return false;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match');
                return false;
            }
            
            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.textContent = 'Creating Account...';
            submitBtn.disabled = true;
        });
        
        // Real-time validation for email
        document.getElementById('email').addEventListener('blur', function() {
            const email = this.value;
            if (email && !email.includes('@')) {
                this.style.borderColor = '#dc3545';
            } else {
                this.style.borderColor = '#28a745';
            }
        });
        
        // Real-time validation for name
        document.getElementById('full_name').addEventListener('input', function() {
            const name = this.value;
            if (name && !/^[A-Za-z\s]+$/.test(name)) {
                this.style.borderColor = '#dc3545';
            } else {
                this.style.borderColor = '#28a745';
            }
        });
    </script>
</body>
</html>