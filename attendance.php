<?php
// attendance.php
session_start();

// Check if user is logged in (optional - modify as per your authentication system)
// if(!isset($_SESSION['user_id'])) {
//     header("Location: login.php");
//     exit();
// }

// Get student info from session or database
$dept = isset($_SESSION['selectedDept']) ? $_SESSION['selectedDept'] : '';
$deptName = isset($_SESSION['selectedDeptName']) ? $_SESSION['selectedDeptName'] : '';
$rollNumber = isset($_SESSION['rollNumber']) ? $_SESSION['rollNumber'] : '';

// If no session data, redirect to dept page
if(empty($dept) || empty($rollNumber)) {
    header("Location: dept.php");
    exit();
}

// Month names for display
$months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];

// Days in each month (for a non-leap year)
$daysInMonth = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

// Academic year
$academicYear = date('Y') . '-' . (date('Y') + 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Details | <?php echo $academicYear; ?></title>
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
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        .student-info {
            background: linear-gradient(145deg, #f8f9fa, #e9ecef);
            padding: 15px 25px;
            border-radius: 10px;
        }
        .student-info h2 {
            color: #333;
            margin-bottom: 5px;
        }
        .student-info p {
            color: #666;
            font-size: 1.1em;
        }
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .summary-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .summary-card h3 {
            font-size: 1em;
            margin-bottom: 10px;
            opacity: 0.9;
        }
        .summary-card .number {
            font-size: 2.5em;
            font-weight: bold;
        }
        .months-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .month-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .month-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #dee2e6;
        }
        .month-name {
            font-size: 1.3em;
            font-weight: 600;
            color: #495057;
        }
        .month-stats {
            color: #667eea;
            font-weight: 600;
        }
        .days-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
            margin-bottom: 10px;
        }
        .day-label {
            text-align: center;
            font-size: 0.8em;
            color: #868e96;
            font-weight: 600;
            padding: 5px;
        }
        .day-cell {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9em;
            border-radius: 5px;
            cursor: pointer;
            transition: transform 0.2s;
            background: white;
            border: 1px solid #dee2e6;
        }
        .day-cell:hover {
            transform: scale(1.1);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .present {
            background: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }
        .absent {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }
        .holiday {
            background: #fff3cd;
            color: #856404;
            border-color: #ffeeba;
        }
        .controls {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 50px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .legend {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 5px;
        }
        footer {
            text-align: center;
            margin-top: 30px;
            color: #868e96;
        }
        .loading {
            text-align: center;
            padding: 50px;
            font-size: 1.2em;
            color: #666;
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php
        // Display messages if any
        if(isset($_SESSION['success_message'])) {
            echo '<div class="success-message">' . $_SESSION['success_message'] . '</div>';
            unset($_SESSION['success_message']);
        }
        if(isset($_SESSION['error_message'])) {
            echo '<div class="error-message">' . $_SESSION['error_message'] . '</div>';
            unset($_SESSION['error_message']);
        }
        ?>

        <div class="header">
            <div class="student-info">
                <h2 id="studentName">Student: <?php echo htmlspecialchars($rollNumber); ?></h2>
                <p id="studentDetails"><?php echo htmlspecialchars($deptName); ?> (<?php echo htmlspecialchars($dept); ?>) • Academic Year <?php echo $academicYear; ?></p>
            </div>
            <div class="legend">
                <div class="legend-item">
                    <div class="legend-color" style="background: #d4edda;"></div>
                    <span>Present</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color" style="background: #f8d7da;"></div>
                    <span>Absent</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color" style="background: #fff3cd;"></div>
                    <span>Holiday</span>
                </div>
            </div>
        </div>

        <div class="summary-cards">
            <div class="summary-card">
                <h3>Total Days</h3>
                <div class="number" id="totalDays">0</div>
            </div>
            <div class="summary-card">
                <h3>Present</h3>
                <div class="number" id="totalPresent">0</div>
            </div>
            <div class="summary-card">
                <h3>Absent</h3>
                <div class="number" id="totalAbsent">0</div>
            </div>
            <div class="summary-card">
                <h3>Attendance %</h3>
                <div class="number" id="attendancePercent">0%</div>
            </div>
        </div>

        <div class="months-grid" id="monthsContainer">
            <!-- Months will be generated by JavaScript -->
            <div class="loading">Loading attendance data...</div>
        </div>

        <div class="controls">
            <button class="btn btn-primary" onclick="saveAttendance()">Save Changes</button>
            <button class="btn btn-danger" onclick="resetAttendance()">Reset to Default</button>
            <a href="roll.php" class="btn btn-secondary">← Change Roll Number</a>
            <a href="dept.php" class="btn btn-secondary">Change Department</a>
            <a href="index.php" class="btn btn-secondary">Home</a>
        </div>

        <footer>
            <p>Click on any day to toggle attendance (Present/Absent/Holiday)</p>
            <p>Last saved: <span id="lastSaved">Never</span></p>
        </footer>
    </div>

    <script>
        // PHP data passed to JavaScript
        const months = <?php echo json_encode($months); ?>;
        const daysInMonth = <?php echo json_encode($daysInMonth); ?>;
        const studentDept = '<?php echo $dept; ?>';
        const studentRoll = '<?php echo $rollNumber; ?>';
        const academicYear = '<?php echo $academicYear; ?>';

        // Store attendance data
        let attendanceData = {};

        // Initialize attendance data with random values for demo
        function initializeAttendance() {
            for (let month = 0; month < 12; month++) {
                attendanceData[month] = {};
                for (let day = 1; day <= daysInMonth[month]; day++) {
                    // Randomly set some days as present/absent/holiday for demo
                    const rand = Math.random();
                    if (rand < 0.7) {
                        attendanceData[month][day] = 'present';
                    } else if (rand < 0.9) {
                        attendanceData[month][day] = 'absent';
                    } else {
                        attendanceData[month][day] = 'holiday';
                    }
                }
            }
        }

        // Generate calendar for all months
        function generateCalendars() {
            const container = document.getElementById('monthsContainer');
            container.innerHTML = '';

            for (let month = 0; month < 12; month++) {
                const monthCard = document.createElement('div');
                monthCard.className = 'month-card';

                // Calculate month statistics
                let monthPresent = 0;
                for (let day = 1; day <= daysInMonth[month]; day++) {
                    if (attendanceData[month] && attendanceData[month][day] === 'present') {
                        monthPresent++;
                    }
                }
                const monthPercent = ((monthPresent / daysInMonth[month]) * 100).toFixed(1);

                // Month header
                const monthHeader = document.createElement('div');
                monthHeader.className = 'month-header';
                monthHeader.innerHTML = `
                    <span class="month-name">${months[month]}</span>
                    <span class="month-stats">${monthPresent}/${daysInMonth[month]} (${monthPercent}%)</span>
                `;
                monthCard.appendChild(monthHeader);

                // Day labels
                const dayLabels = document.createElement('div');
                dayLabels.className = 'days-grid';
                const days = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];
                days.forEach(day => {
                    const label = document.createElement('div');
                    label.className = 'day-label';
                    label.textContent = day;
                    dayLabels.appendChild(label);
                });
                monthCard.appendChild(dayLabels);

                // Days grid
                const daysGrid = document.createElement('div');
                daysGrid.className = 'days-grid';

                // Calculate first day of month (using current year)
                const firstDay = new Date(new Date().getFullYear(), month, 1).getDay();

                // Add empty cells for days before month starts
                for (let i = 0; i < firstDay; i++) {
                    const emptyCell = document.createElement('div');
                    emptyCell.className = 'day-cell';
                    emptyCell.style.background = 'transparent';
                    emptyCell.style.border = 'none';
                    emptyCell.style.cursor = 'default';
                    daysGrid.appendChild(emptyCell);
                }

                // Add days of month
                for (let day = 1; day <= daysInMonth[month]; day++) {
                    const dayCell = document.createElement('div');
                    const status = attendanceData[month] && attendanceData[month][day] ? attendanceData[month][day] : 'present';
                    dayCell.className = `day-cell ${status}`;
                    dayCell.textContent = day;
                    dayCell.dataset.month = month;
                    dayCell.dataset.day = day;
                    
                    dayCell.onclick = function() {
                        toggleAttendance(month, day);
                    };
                    
                    daysGrid.appendChild(dayCell);
                }

                monthCard.appendChild(daysGrid);
                container.appendChild(monthCard);
            }

            updateSummary();
            updateLastSaved();
        }

        // Toggle attendance status
        function toggleAttendance(month, day) {
            if (!attendanceData[month]) {
                attendanceData[month] = {};
            }
            
            const currentStatus = attendanceData[month][day] || 'present';
            if (currentStatus === 'present') {
                attendanceData[month][day] = 'absent';
            } else if (currentStatus === 'absent') {
                attendanceData[month][day] = 'holiday';
            } else {
                attendanceData[month][day] = 'present';
            }
            
            // Update cell class
            const cells = document.querySelectorAll(`[data-month="${month}"][data-day="${day}"]`);
            cells.forEach(cell => {
                cell.className = `day-cell ${attendanceData[month][day]}`;
            });
            
            updateSummary();
            updateMonthStats();
        }

        // Update summary statistics
        function updateSummary() {
            let totalPresent = 0;
            let totalAbsent = 0;
            let totalHoliday = 0;
            let totalDays = 0;

            for (let month = 0; month < 12; month++) {
                for (let day = 1; day <= daysInMonth[month]; day++) {
                    totalDays++;
                    if (attendanceData[month] && attendanceData[month][day] === 'present') totalPresent++;
                    else if (attendanceData[month] && attendanceData[month][day] === 'absent') totalAbsent++;
                    else if (attendanceData[month] && attendanceData[month][day] === 'holiday') totalHoliday++;
                }
            }

            document.getElementById('totalDays').textContent = totalDays;
            document.getElementById('totalPresent').textContent = totalPresent;
            document.getElementById('totalAbsent').textContent = totalAbsent;
            
            const percentage = totalDays - totalHoliday > 0 ? ((totalPresent / (totalDays - totalHoliday)) * 100).toFixed(1) : 0;
            document.getElementById('attendancePercent').textContent = percentage + '%';
        }

        // Update month statistics
        function updateMonthStats() {
            const monthCards = document.querySelectorAll('.month-card');
            
            for (let month = 0; month < 12; month++) {
                let monthPresent = 0;
                for (let day = 1; day <= daysInMonth[month]; day++) {
                    if (attendanceData[month] && attendanceData[month][day] === 'present') {
                        monthPresent++;
                    }
                }
                const monthPercent = ((monthPresent / daysInMonth[month]) * 100).toFixed(1);
                
                if (monthCards[month]) {
                    const statsSpan = monthCards[month].querySelector('.month-stats');
                    if (statsSpan) {
                        statsSpan.textContent = `${monthPresent}/${daysInMonth[month]} (${monthPercent}%)`;
                    }
                }
            }
        }

        // Save attendance data to server via AJAX
        function saveAttendance() {
            // Show loading state
            const saveBtn = document.querySelector('.btn-primary');
            const originalText = saveBtn.textContent;
            saveBtn.textContent = 'Saving...';
            saveBtn.disabled = true;

            // Prepare data for saving
            const data = {
                dept: studentDept,
                rollNumber: studentRoll,
                academicYear: academicYear,
                attendance: attendanceData
            };

            // Send to server
            fetch('save_attendance.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showMessage('Attendance saved successfully!', 'success');
                    localStorage.setItem('attendanceData_' + studentRoll + '_' + academicYear, JSON.stringify(attendanceData));
                    updateLastSaved();
                } else {
                    showMessage('Error saving attendance: ' + result.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Fallback to localStorage
                localStorage.setItem('attendanceData_' + studentRoll + '_' + academicYear, JSON.stringify(attendanceData));
                showMessage('Saved locally. Will sync when online.', 'warning');
                updateLastSaved();
            })
            .finally(() => {
                saveBtn.textContent = originalText;
                saveBtn.disabled = false;
            });
        }

        // Reset attendance to default random values
        function resetAttendance() {
            if (confirm('Are you sure you want to reset attendance to default values? This cannot be undone.')) {
                initializeAttendance();
                generateCalendars();
                showMessage('Attendance reset to default values', 'info');
            }
        }

        // Show message to user
        function showMessage(message, type) {
            const messageDiv = document.createElement('div');
            messageDiv.className = type + '-message';
            messageDiv.textContent = message;
            
            const container = document.querySelector('.container');
            container.insertBefore(messageDiv, container.firstChild);
            
            setTimeout(() => {
                messageDiv.remove();
            }, 3000);
        }

        // Update last saved timestamp
        function updateLastSaved() {
            const now = new Date();
            document.getElementById('lastSaved').textContent = now.toLocaleString();
        }

        // Load saved attendance data
        function loadAttendanceData() {
            // Try to load from localStorage first (for offline capability)
            const saved = localStorage.getItem('attendanceData_' + studentRoll + '_' + academicYear);
            if (saved) {
                try {
                    attendanceData = JSON.parse(saved);
                    return true;
                } catch (e) {
                    console.error('Error parsing saved data:', e);
                }
            }
            
            // If no saved data, initialize with random
            initializeAttendance();
            return false;
        }

        // Initialize page
        window.onload = function() {
            loadAttendanceData();
            generateCalendars();
        };
    </script>
</body>
</html>