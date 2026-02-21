<?php
// roll.php
session_start();

// Check if user is authenticated
if (!isset($_SESSION['isAuthenticated']) || $_SESSION['isAuthenticated'] !== true) {
    header("Location: auth.php");
    exit();
}

// Check if department is selected
if (!isset($_SESSION['selectedDept']) || !isset($_SESSION['selectedDeptName'])) {
    header("Location: dept.php");
    exit();
}

// Include database configuration
require_once 'config/database.php';

// Get department from session
$selectedDept = $_SESSION['selectedDept'];
$selectedDeptName = $_SESSION['selectedDeptName'];

// Initialize variables
$error = '';
$rollNumber = '';
$studentExists = false;
$studentData = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid request origin';
    } else {
        
        // Get and sanitize roll number
        $rollNumber = trim(filter_input(INPUT_POST, 'roll_number', FILTER_SANITIZE_STRING));
        $rollNumber = strtoupper($rollNumber); // Convert to uppercase for consistency
        
        // Validate roll number format
        if (empty($rollNumber)) {
            $error = 'Please enter a roll number';
        } elseif (!preg_match('/^[0-9]{4}[A-Z]{3,4}[0-9]{3}$/', $rollNumber)) {
            $error = 'Invalid roll number format. Expected format: 2024CSE001';
        } elseif (strpos($rollNumber, $selectedDept) === false) {
            $error = "Roll number must contain the department code: $selectedDept";
        } else {
            
            // Check if roll number exists in database (optional)
            try {
                $stmt = $pdo->prepare("SELECT * FROM students WHERE roll_number = ? AND department = ?");
                $stmt->execute([$rollNumber, $selectedDept]);
                $studentData = $stmt->fetch();
                
                if ($studentData) {
                    // Student exists - store in session and redirect to attendance
                    $_SESSION['rollNumber'] = $rollNumber;
                    $_SESSION['studentName'] = $studentData['full_name'];
                    $_SESSION['studentYear'] = $studentData['year'];
                    
                    // Log the access
                    logAccess($_SESSION['userId'] ?? null, $rollNumber, 'view');
                    
                    header("Location: attendance.php");
                    exit();
                } else {
                    // New student - ask if they want to register or continue as guest
                    $_SESSION['temp_roll_number'] = $rollNumber;
                    header("Location: roll.php?new=1");
                    exit();
                }
                
            } catch (PDOException $e) {
                error_log("Database error: " . $e->getMessage());
                // Still allow access even if database fails (fallback mode)
                $_SESSION['rollNumber'] = $rollNumber;
                header("Location: attendance.php");
                exit();
            }
        }
    }
}

// Check if this is a new student
$isNewStudent = isset($_GET['new']) && $_GET['new'] == 1 && isset($_SESSION['temp_roll_number']);

// Handle new student confirmation
if ($isNewStudent && isset($_POST['confirm_new'])) {
    if ($_POST['confirm_new'] === 'yes') {
        $_SESSION['rollNumber'] = $_SESSION['temp_roll_number'];
        unset($_SESSION['temp_roll_number']);
        header("Location: attendance.php");
        exit();
    } elseif ($_POST['confirm_new'] === 'no') {
        unset($_SESSION['temp_roll_number']);
        header("Location: roll.php");
        exit();
    }
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Function to log access
function logAccess($userId, $rollNumber, $action) {
    // Implement logging to database or file
    $logFile = 'logs/access.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'];
    $logEntry = "[$timestamp] User: $userId | Roll: $rollNumber | Action: $action | IP: $ip\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

// Get recent roll numbers for this department (optional - for quick access)
$recentRolls = [];
try {
    $stmt = $pdo->prepare("SELECT DISTINCT roll_number FROM access_logs WHERE department = ? ORDER BY access_time DESC LIMIT 5");
    $stmt->execute([$selectedDept]);
    $recentRolls = $stmt->fetchAll();
} catch (PDOException $e) {
    // Silently fail - this is optional feature
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Roll Number | Attendance System</title>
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
            max-width: 500px;
            padding: 40px;
        }
        h2 {
            color: #333;
            font-size: 2em;
            margin-bottom: 10px;
            text-align: center;
        }
        .dept-indicator {
            text-align: center;
            background: linear-gradient(135deg, #667eea20, #764ba220);
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-size: 1.2em;
            color: #667eea;
            font-weight: 600;
            border-left: 4px solid #667eea;
        }
        .user-info {
            background: #f0f2f5;
            padding: 10px 15px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        .user-avatar {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        .form-group {
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1.1em;
            transition: all 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        input.valid {
            border-color: #28a745;
        }
        input.invalid {
            border-color: #dc3545;
        }
        .info-text {
            color: #666;
            font-size: 0.9em;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .info-text i {
            color: #667eea;
        }
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.2em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin: 10px 0;
        }
        .btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .btn-secondary {
            background: #6c757d;
            margin-top: 15px;
        }
        .btn-secondary:hover:not(:disabled) {
            background: #5a6268;
            transform: none;
            box-shadow: none;
        }
        .error-message {
            color: #dc3545;
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            font-size: 0.95em;
            margin-top: 10px;
            padding: 12px;
            border-radius: 8px;
            display: <?php echo !empty($error) ? 'block' : 'none'; ?>;
        }
        .success-message {
            color: #155724;
            background: #d4edda;
            border: 1px solid #c3e6cb;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .recent-rolls {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        .recent-rolls h4 {
            color: #666;
            margin-bottom: 10px;
            font-size: 0.9em;
        }
        .recent-rolls-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .recent-roll-item {
            background: #f0f2f5;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid transparent;
        }
        .recent-roll-item:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .format-example {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-family: monospace;
        }
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 400px;
            text-align: center;
        }
        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .modal-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }
        .modal-btn-yes {
            background: #28a745;
            color: white;
        }
        .modal-btn-no {
            background: #dc3545;
            color: white;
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
        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($_SESSION['userEmail'])): ?>
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['userName'] ?? $_SESSION['userEmail'], 0, 1)); ?>
            </div>
            <span>Logged in as: <?php echo htmlspecialchars($_SESSION['userEmail']); ?></span>
        </div>
        <?php endif; ?>

        <h2>🔢 Enter Roll Number</h2>
        
        <div class="dept-indicator" id="deptDisplay">
            <span>🏛️ Department: <?php echo htmlspecialchars($selectedDeptName); ?> (<?php echo htmlspecialchars($selectedDept); ?>)</span>
        </div>

        <?php if ($isNewStudent): ?>
        <div class="modal" id="newStudentModal">
            <div class="modal-content">
                <h3>👤 New Student</h3>
                <p>Roll number <strong><?php echo htmlspecialchars($_SESSION['temp_roll_number']); ?></strong> is not registered in our system.</p>
                <p>Would you like to continue as a guest?</p>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="modal-buttons">
                        <button type="submit" name="confirm_new" value="yes" class="modal-btn modal-btn-yes">Continue</button>
                        <button type="submit" name="confirm_new" value="no" class="modal-btn modal-btn-no">Go Back</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
        <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" id="rollForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <div class="form-group">
                <label for="rollNumber">Roll Number</label>
                <input type="text" 
                       id="rollNumber" 
                       name="roll_number" 
                       value="<?php echo htmlspecialchars($rollNumber); ?>"
                       placeholder="e.g., 2024<?php echo $selectedDept; ?>001" 
                       pattern="[0-9]{4}[A-Z]{3,4}[0-9]{3}" 
                       title="Format: 4 digits + Department code + 3 digits (e.g., 2024<?php echo $selectedDept; ?>001)"
                       autocomplete="off"
                       required>
                <div class="info-text">
                    <span>🔍 Format: Year(4 digits) + Dept Code + Roll(3 digits)</span>
                </div>
                <div class="format-example">
                    Example: 2024<?php echo $selectedDept; ?>001, 2023CSE045, 2022ECE123
                </div>
                <div class="error-message" id="clientError" style="display: none;"></div>
            </div>

            <?php if (!empty($recentRolls)): ?>
            <div class="recent-rolls">
                <h4>Recent Roll Numbers</h4>
                <div class="recent-rolls-list">
                    <?php foreach ($recentRolls as $roll): ?>
                    <span class="recent-roll-item" onclick="setRollNumber('<?php echo htmlspecialchars($roll['roll_number']); ?>')">
                        <?php echo htmlspecialchars($roll['roll_number']); ?>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <button type="submit" class="btn" id="submitBtn">
                <span class="btn-text">View Attendance →</span>
                <span class="spinner" style="display: none;"></span>
            </button>
        </form>
        
        <button class="btn btn-secondary" onclick="goBack()">← Change Department</button>
        
        <div class="back-link">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>

    <script>
        const selectedDept = '<?php echo $selectedDept; ?>';
        const submitBtn = document.getElementById('submitBtn');
        const rollInput = document.getElementById('rollNumber');
        const clientError = document.getElementById('clientError');

        // Auto-uppercase roll number
        rollInput.addEventListener('input', function(e) {
            this.value = this.value.toUpperCase();
            validateInput();
        });

        // Real-time validation
        function validateInput() {
            const rollNumber = rollInput.value.trim();
            const pattern = /^[0-9]{4}[A-Z]{3,4}[0-9]{3}$/;
            
            rollInput.classList.remove('valid', 'invalid');
            clientError.style.display = 'none';
            
            if (rollNumber.length > 0) {
                if (pattern.test(rollNumber)) {
                    if (rollNumber.includes(selectedDept)) {
                        rollInput.classList.add('valid');
                        return true;
                    } else {
                        rollInput.classList.add('invalid');
                        showClientError(`Roll number must contain department code: ${selectedDept}`);
                        return false;
                    }
                } else {
                    rollInput.classList.add('invalid');
                    showClientError('Invalid format. Use: 4 digits + Dept Code + 3 digits');
                    return false;
                }
            }
            return false;
        }

        function showClientError(message) {
            clientError.textContent = message;
            clientError.style.display = 'block';
        }

        // Form submission
        document.getElementById('rollForm').addEventListener('submit', function(e) {
            if (!validateInput()) {
                e.preventDefault();
                return false;
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.querySelector('.btn-text').style.display = 'none';
            submitBtn.querySelector('.spinner').style.display = 'inline-block';
        });

        // Set roll number from recent list
        function setRollNumber(roll) {
            rollInput.value = roll;
            validateInput();
            rollInput.focus();
        }

        function goBack() {
            window.location.href = 'dept.php';
        }

        // Check if department is selected on page load
        window.onload = function() {
            // Focus on roll number input
            rollInput.focus();
        };

        // Prevent double submission
        window.addEventListener('pageshow', function() {
            submitBtn.disabled = false;
            submitBtn.querySelector('.btn-text').style.display = 'inline';
            submitBtn.querySelector('.spinner').style.display = 'none';
        });

        // Add keyboard shortcut (Enter to submit)
        rollInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (validateInput()) {
                    document.getElementById('rollForm').submit();
                }
            }
        });

        // Add paste event handling
        rollInput.addEventListener('paste', function(e) {
            setTimeout(() => {
                validateInput();
            }, 100);
        });
    </script>
</body>
</html>