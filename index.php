<?php
// index.php
session_start();

// Configuration
$siteName = "College Attendance Management";
$siteDescription = "Streamline your attendance tracking with our easy-to-use system";
$currentYear = date('Y');

// Check if user is logged in (optional - can show different content based on auth status)
$isLoggedIn = isset($_SESSION['isAuthenticated']) && $_SESSION['isAuthenticated'] === true;
$userName = isset($_SESSION['userName']) ? $_SESSION['userName'] : '';
$userEmail = isset($_SESSION['userEmail']) ? $_SESSION['userEmail'] : '';

// Page meta data
$pageTitle = "Home | College Attendance System";
$metaDescription = "Efficient attendance management system for colleges with department-wise tracking, 12-month calendar view, and easy attendance marking.";

// Feature data
$features = [
    [
        'icon' => '📅',
        'title' => '12-Month Tracking',
        'description' => 'Complete academic year attendance monitoring with monthly breakdown'
    ],
    [
        'icon' => '👥',
        'title' => 'Department Wise',
        'description' => 'Organized by departments and roll numbers for easy management'
    ],
    [
        'icon' => '✅',
        'title' => 'Daily Updates',
        'description' => 'Mark attendance for each day with present/absent/holiday options'
    ],
    [
        'icon' => '📊',
        'title' => 'Analytics',
        'description' => 'Visual attendance reports and percentage calculations'
    ],
    [
        'icon' => '🔒',
        'title' => 'Secure Access',
        'description' => 'Authentication system to protect student data'
    ],
    [
        'icon' => '💾',
        'title' => 'Auto Save',
        'description' => 'Automatic saving of attendance records'
    ]
];

// Statistics
$statistics = [
    'students' => 1500,
    'departments' => 8,
    'attendance_records' => 50000,
    'active_users' => 1200
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    
    <!-- Open Graph / Social Media Meta Tags -->
    <meta property="og:title" content="<?php echo htmlspecialchars($siteName); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($siteDescription); ?>">
    <meta property="og:type" content="website">
    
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
            max-width: 1200px;
            padding: 40px;
            text-align: center;
        }
        h1 {
            color: #333;
            font-size: 2.5em;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .subtitle {
            color: #666;
            font-size: 1.2em;
            margin-bottom: 30px;
        }
        .user-info {
            background: #f0f0f0;
            padding: 12px 20px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 30px;
        }
        .user-info span {
            color: #667eea;
            font-weight: 600;
        }
        .user-avatar {
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.9em;
        }
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }
        .feature-card {
            background: #f8f9fa;
            padding: 30px 20px;
            border-radius: 10px;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            border-color: #667eea;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
        }
        .feature-icon {
            font-size: 3em;
            margin-bottom: 20px;
        }
        .feature-card h3 {
            color: #333;
            margin-bottom: 10px;
            font-size: 1.3em;
        }
        .feature-card p {
            color: #666;
            line-height: 1.6;
        }
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 40px 0;
            padding: 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            color: white;
        }
        .stat-item {
            text-align: center;
        }
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 0.9em;
            opacity: 0.9;
        }
        .btn-container {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            margin: 30px 0;
        }
        .btn {
            display: inline-block;
            padding: 15px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-size: 1.2em;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.5);
        }
        .btn-secondary {
            background: #6c757d;
            box-shadow: 0 5px 15px rgba(108, 117, 125, 0.3);
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .btn-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
            box-shadow: none;
        }
        .btn-outline:hover {
            background: #667eea;
            color: white;
        }
        .quick-links {
            margin: 30px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        .quick-links h3 {
            color: #333;
            margin-bottom: 15px;
        }
        .quick-links-grid {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .quick-link {
            color: #667eea;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 20px;
            background: white;
            transition: all 0.3s;
        }
        .quick-link:hover {
            background: #667eea;
            color: white;
        }
        footer {
            margin-top: 50px;
            color: #999;
            font-size: 0.9em;
            border-top: 1px solid #e0e0e0;
            padding-top: 20px;
        }
        .footer-links {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        .footer-links a {
            color: #666;
            text-decoration: none;
            font-size: 0.9em;
        }
        .footer-links a:hover {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($isLoggedIn): ?>
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($userName ?? $userEmail, 0, 1)); ?>
            </div>
            <span>Welcome back, <?php echo htmlspecialchars($userName ?? $userEmail); ?></span>
            <a href="logout.php" style="color: #dc3545; margin-left: 10px; text-decoration: none;">Logout</a>
        </div>
        <?php endif; ?>

        <h1>📚 <?php echo htmlspecialchars($siteName); ?></h1>
        <p class="subtitle"><?php echo htmlspecialchars($siteDescription); ?></p>
        
        <div class="features">
            <?php foreach ($features as $feature): ?>
            <div class="feature-card">
                <div class="feature-icon"><?php echo $feature['icon']; ?></div>
                <h3><?php echo htmlspecialchars($feature['title']); ?></h3>
                <p><?php echo htmlspecialchars($feature['description']); ?></p>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="stats-container">
            <div class="stat-item">
                <div class="stat-number"><?php echo number_format($statistics['students']); ?></div>
                <div class="stat-label">Students</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $statistics['departments']; ?></div>
                <div class="stat-label">Departments</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo number_format($statistics['attendance_records']); ?></div>
                <div class="stat-label">Attendance Records</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo number_format($statistics['active_users']); ?></div>
                <div class="stat-label">Active Users</div>
            </div>
        </div>

        <div class="btn-container">
            <?php if ($isLoggedIn): ?>
                <a href="dept.php" class="btn">Go to Dashboard →</a>
                <a href="attendance.php" class="btn btn-outline">View Attendance</a>
            <?php else: ?>
                <a href="auth.php" class="btn">Get Started →</a>
                <a href="auth.php?tab=signup" class="btn btn-outline">Create Account</a>
            <?php endif; ?>
        </div>

        <?php if ($isLoggedIn): ?>
        <div class="quick-links">
            <h3>Quick Links</h3>
            <div class="quick-links-grid">
                <a href="dept.php" class="quick-link">Select Department</a>
                <a href="roll.php" class="quick-link">Enter Roll Number</a>
                <a href="attendance.php" class="quick-link">View Attendance</a>
                <a href="profile.php" class="quick-link">My Profile</a>
            </div>
        </div>
        <?php endif; ?>
        
        <footer>
            <div class="footer-links">
                <a href="about.php">About</a>
                <a href="contact.php">Contact</a>
                <a href="privacy.php">Privacy Policy</a>
                <a href="terms.php">Terms of Service</a>
                <a href="help.php">Help</a>
            </div>
            <p>&copy; <?php echo $currentYear; ?> <?php echo htmlspecialchars($siteName); ?>. All rights reserved.</p>
            <p style="margin-top: 10px; font-size: 0.8em;">Version 2.0.0</p>
        </footer>
    </div>

    <script>
        // Optional: Add some interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Animate statistics on scroll
            const stats = document.querySelectorAll('.stat-number');
            
            function animateStats() {
                stats.forEach(stat => {
                    const value = parseInt(stat.textContent.replace(/,/g, ''));
                    if (!isNaN(value)) {
                        // Simple animation effect
                        stat.style.transform = 'scale(1.1)';
                        setTimeout(() => {
                            stat.style.transform = 'scale(1)';
                        }, 200);
                    }
                });
            }
            
            // Trigger animation when stats come into view
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateStats();
                        observer.unobserve(entry.target);
                    }
                });
            });
            
            document.querySelector('.stats-container')?.forEach(element => {
                observer.observe(element);
            });
        });

        // Optional: Track page views for analytics
        if (typeof ga !== 'undefined') {
            ga('send', 'pageview', 'Home Page');
        }
    </script>
</body>
</html>