<?php
// dept.php
session_start();

// Check if user is authenticated
if (!isset($_SESSION['isAuthenticated']) || $_SESSION['isAuthenticated'] !== true) {
    header("Location: auth.php");
    exit();
}

// Department data
$departments = [
    'CSE' => [
        'name' => 'Computer Science',
        'icon' => '💻',
        'code' => 'CSE',
        'description' => 'Computer Science & Engineering'
    ],
    'ECE' => [
        'name' => 'Electronics',
        'icon' => '📡',
        'code' => 'ECE',
        'description' => 'Electronics & Communication'
    ],
    'MECH' => [
        'name' => 'Mechanical',
        'icon' => '⚙️',
        'code' => 'MECH',
        'description' => 'Mechanical Engineering'
    ],
    'CIVIL' => [
        'name' => 'Civil',
        'icon' => '🏗️',
        'code' => 'CIVIL',
        'description' => 'Civil Engineering'
    ],
    'EEE' => [
        'name' => 'Electrical',
        'icon' => '⚡',
        'code' => 'EEE',
        'description' => 'Electrical & Electronics'
    ],
    'IT' => [
        'name' => 'Information Tech',
        'icon' => '🌐',
        'code' => 'IT',
        'description' => 'Information Technology'
    ],
    'AI' => [
        'name' => 'AI & ML',
        'icon' => '🤖',
        'code' => 'AIML',
        'description' => 'Artificial Intelligence & Machine Learning'
    ],
    'CSBS' => [
        'name' => 'CS & Business',
        'icon' => '📊',
        'code' => 'CSBS',
        'description' => 'Computer Science & Business Systems'
    ]
];

// Handle department selection via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dept_code'])) {
    $deptCode = filter_input(INPUT_POST, 'dept_code', FILTER_SANITIZE_STRING);
    
    if (array_key_exists($deptCode, $departments)) {
        $_SESSION['selectedDept'] = $deptCode;
        $_SESSION['selectedDeptName'] = $departments[$deptCode]['name'];
        $_SESSION['selectedDeptIcon'] = $departments[$deptCode]['icon'];
        
        // Return JSON response for AJAX requests
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'redirect' => 'roll.php']);
            exit();
        }
        
        // For regular form submission, redirect to roll page
        header("Location: roll.php");
        exit();
    }
}

// Get previously selected department from session
$selectedDept = isset($_SESSION['selectedDept']) ? $_SESSION['selectedDept'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Department | Attendance System</title>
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
            max-width: 1000px;
            padding: 40px;
        }
        h2 {
            color: #333;
            font-size: 2em;
            margin-bottom: 10px;
            text-align: center;
        }
        .subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 30px;
        }
        .dept-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        .dept-card {
            background: linear-gradient(145deg, #f8f9fa, #e9ecef);
            padding: 25px 15px;
            border-radius: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        .dept-card:hover {
            transform: translateY(-5px);
            border-color: #667eea;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }
        .dept-card.selected {
            background: linear-gradient(145deg, #667eea, #764ba2);
            color: white;
            transform: scale(1.02);
        }
        .dept-card.selected::before {
            content: '✓';
            position: absolute;
            top: 10px;
            right: 10px;
            width: 25px;
            height: 25px;
            background: white;
            color: #667eea;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .dept-card.selected .dept-name,
        .dept-card.selected .dept-code,
        .dept-card.selected .dept-description {
            color: white;
        }
        .dept-icon {
            font-size: 3em;
            margin-bottom: 15px;
        }
        .dept-name {
            font-size: 1.2em;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        .dept-code {
            color: #666;
            font-size: 0.9em;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .dept-description {
            color: #777;
            font-size: 0.8em;
            margin-top: 5px;
        }
        .btn-container {
            text-align: center;
            margin: 30px 0 20px;
        }
        .btn-next {
            display: inline-block;
            padding: 15px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-size: 1.2em;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            opacity: 0.6;
            pointer-events: none;
        }
        .btn-next.active {
            opacity: 1;
            pointer-events: all;
        }
        .btn-next.active:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .btn-back {
            display: inline-block;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .btn-back:hover {
            background: #5a6268;
        }
        .nav-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }
        .user-info {
            background: #f0f0f0;
            padding: 10px 15px;
            border-radius: 50px;
            display: inline-block;
            margin-bottom: 20px;
        }
        .user-info span {
            color: #667eea;
            font-weight: 600;
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($_SESSION['userEmail'])): ?>
        <div class="user-info">
            Welcome, <span><?php echo htmlspecialchars($_SESSION['userName'] ?? $_SESSION['userEmail']); ?></span>
        </div>
        <?php endif; ?>

        <h2>🎓 Select Your Department</h2>
        <p class="subtitle">Choose your department to proceed with attendance tracking</p>
        
        <div class="error-message" id="errorMessage"></div>

        <form id="deptForm" method="POST" action="">
            <input type="hidden" name="dept_code" id="selectedDeptCode" value="<?php echo htmlspecialchars($selectedDept); ?>">
            
            <div class="dept-grid">
                <?php foreach ($departments as $code => $dept): ?>
                <div class="dept-card <?php echo $selectedDept === $code ? 'selected' : ''; ?>" 
                     onclick="selectDept(this, '<?php echo $code; ?>')"
                     data-code="<?php echo $code; ?>">
                    <div class="dept-icon"><?php echo $dept['icon']; ?></div>
                    <div class="dept-name"><?php echo htmlspecialchars($dept['name']); ?></div>
                    <div class="dept-code"><?php echo htmlspecialchars($dept['code']); ?></div>
                    <div class="dept-description"><?php echo htmlspecialchars($dept['description']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="btn-container">
                <button type="submit" class="btn-next <?php echo !empty($selectedDept) ? 'active' : ''; ?>" id="nextBtn">
                    Next: Enter Roll Number →
                </button>
            </div>
        </form>
        
        <div class="nav-links">
            <a href="index.php" class="btn-back">← Back to Home</a>
            <a href="auth.php?logout=1" class="btn-back" style="background: #dc3545;" 
               onclick="return confirm('Are you sure you want to logout?')">Logout</a>
        </div>
    </div>

    <script>
        function selectDept(element, deptCode) {
            // Remove selected class from all cards
            const cards = document.querySelectorAll('.dept-card');
            cards.forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            element.classList.add('selected');
            
            // Update hidden input
            document.getElementById('selectedDeptCode').value = deptCode;
            
            // Enable next button
            document.getElementById('nextBtn').classList.add('active');
            
            // Hide any error message
            document.getElementById('errorMessage').style.display = 'none';
        }

        // Form submission handling
        document.getElementById('deptForm').addEventListener('submit', function(e) {
            const deptCode = document.getElementById('selectedDeptCode').value;
            
            if (!deptCode) {
                e.preventDefault();
                showError('Please select a department');
                return false;
            }
            
            // Optional: Show loading state
            const submitBtn = document.getElementById('nextBtn');
            submitBtn.innerHTML = 'Processing...';
            submitBtn.disabled = true;
        });

        function showError(message) {
            const errorDiv = document.getElementById('errorMessage');
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
            
            setTimeout(() => {
                errorDiv.style.display = 'none';
            }, 3000);
        }

        // Logout functionality via AJAX (optional)
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                fetch('logout.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = 'auth.php';
                    }
                })
                .catch(error => {
                    window.location.href = 'auth.php?logout=1';
                });
            }
        }

        // Check if department was previously selected
        window.onload = function() {
            const selectedCard = document.querySelector('.dept-card.selected');
            if (selectedCard) {
                document.getElementById('nextBtn').classList.add('active');
            }
        };
    </script>
</body>
</html>