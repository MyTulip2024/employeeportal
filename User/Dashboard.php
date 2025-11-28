<?php
session_start();
$servername = "127.0.0.1";
$username = "root"; // Change to your MySQL username
$password = ""; // Change to your MySQL password
$dbname = "employee_managements";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if user is logged in
if (!isset($_SESSION['employee_no'])) {
    header('Location: login.php');
    exit();
}

// Get employee data from database
$employee_no = $_SESSION['employee_no'];
$employee_data = [];
$payroll_data = [];

try {
    // Get employee details
    $stmt = $conn->prepare("SELECT * FROM employees WHERE employee_no = ?");
    $stmt->bind_param("s", $employee_no);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $employee_data = $result->fetch_assoc();
    } else {
        throw new Exception("Employee not found");
    }

    // Get latest payroll record (use employee_id and exclude deleted)
    $stmt = $conn->prepare("
        SELECT * 
        FROM payroll_records 
        WHERE employee_id = ? 
          AND deleted = 0
        ORDER BY id DESC 
        LIMIT 1
    ");
    $empId = $employee_data['id'];
    $stmt->bind_param("i", $empId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $payroll_data = $result->fetch_assoc();
    }

    // Get stats from payroll_records
    $days_worked = isset($payroll_data['days_worked']) ? (int)$payroll_data['days_worked'] : 0;
    $hours_worked = isset($payroll_data['working_hours']) ? (float)$payroll_data['working_hours'] : 0;
    $working_days_in_month = 22; // Or get from settings
    $attendance_rate = $working_days_in_month > 0 ? round(($days_worked / $working_days_in_month) * 100) : 0;

} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    // Continue with default values if there's an error
    $days_worked = 0;
    $hours_worked = 0;
    $attendance_rate = 0;
}

// Format currency
function format_currency($amount) {
    return '₱' . number_format($amount, 2);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#003399">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="YAZAKI-TORRES-LOGO.webp">
    <title>Employee Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e0f2fe 50%, #e0e7ff 100%);
            color: #334155;
        }

        .dashboard {
            max-width: 360px;
            width: 100vw;
            height: 100vh;
            min-height: 100vh;
            margin: 0 auto;
            background: #fff;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
            border-radius: 0 0 18px 18px;
            display: flex;
            flex-direction: column;
        }

        /* Header */
        .header {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding-bottom: 10px;
            padding-top: 10px;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 5px;
        }

        .nav-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .nav-icon:hover {
            background: rgba(148, 163, 184, 0.1);
        }

        .nav-icon i {
            font-size: 18px;
            color: #475569;
        }

        .title {
            text-align: center;
            flex: 1;
        }

        .title h1 {
            font-size: 20px;
            font-weight: 700;
            background: linear-gradient(135deg, #0f172a, #475569);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 4px;
        }

        .time-display {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 13px;
            color: #64748b;
            font-family: 'Courier New', monospace;
        }

        /* Main Content */
        .main-content {
            flex: 1 1 0;
            overflow-y: auto;
            padding: 8px 4px 8px 4px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .date-display {
            text-align: center;
            color: #64748b;
            font-size: 14px;
            margin-bottom: 2px;
        }

        /* Profile Card */
        .profile-card {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 10px;
            transition: box-shadow 0.3s;
            padding-top: 10px;
            padding-bottom: 10px;
        }

        .profile-card:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .profile-content {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .profile-avatar {
            position: relative;
        }

        .avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 4px solid white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            object-fit: cover;
        }

        .status-indicator {
            position: absolute;
            bottom: -2px;
            right: -2px;
            width: 15px;
            height: 15px;
            background: #10b981;
            border: 2px solid white;
            border-radius: 50%;
        }

        .profile-info {
            flex: 1;
            padding: 0px;
        }

        .profile-name {
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .profile-role {
            color: #64748b;
            margin-bottom: 12px;
        }

        .badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 12px;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .badge-blue {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-green {
            background: #dcfce7;
            color: #166534;
        }

        .edit-btn {
            background: rgba(255, 255, 255, 0.5);
            border: 1px solid #e2e8f0;
            padding: 4px 8px;
            border-radius: 8px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .edit-btn:hover {
            background: rgba(255, 255, 255, 0.8);
            border-color: #cbd5e1;
        }

        /* Action Buttons */
        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 8px;
        }

        .action-card {
            border-radius: 12px;
            padding: 16px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .action-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .history-card {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
        }

        .deductions-card {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
            color: white;
        }

        .action-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px;
            transition: background-color 0.2s;
        }

        .action-card:hover .action-icon {
            background: rgba(255, 255, 255, 0.3);
        }

        .action-icon i {
            font-size: 16px;
        }

        .action-title {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .action-subtitle {
            font-size: 11px;
            opacity: 0.9;
        }

        /* Salary Section */
        .salary-card {
            background: linear-gradient(135deg, #ecfdf5, #d1fae5);
            border: 1px solid rgba(16, 185, 129, 0.2);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 10px;
        }

        .salary-card.payslip-bg {
            background: #fff;
            border: 1.5px solid #e5e7eb;
            box-shadow: 0 4px 16px rgba(30, 41, 59, 0.06);
            border-radius: 16px;
            margin-bottom: 10px;
        }

        .salary-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            color: #065f46;
        }

        .salary-header i {
            font-size: 20px;
        }

        .salary-header h2 {
            font-size: 18px;
            font-weight: 600;
        }

        .salary-amount {
            text-align: center;
            margin-bottom: 16px;
        }

        .salary-main {
            font-size: 40px;
            font-weight: 700;
            background: linear-gradient(135deg, #059669, #0d9488);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }

        .salary-label {
            font-size: 14px;
            color: #059669;
            font-weight: 500;
        }

        .salary-breakdown {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 20px;
        }

        .breakdown-item {
            background: rgba(255, 255, 255, 0.6);
            padding: 16px;
            border-radius: 12px;
            text-align: center;
        }

        .breakdown-label {
            font-size: 13px;
            color: #475569;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .breakdown-value {
            font-size: 16px;
            color: #059669;
            font-weight: 700;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 0;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 16px;
            text-align: center;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #475569;
            margin-bottom: 4px;
        }

        .stat-value.green {
            color: #059669;
        }

        .stat-label {
            font-size: 12px;
            color: #64748b;
        }

        /* Responsive adjustments for very small screens */
        @media (max-width: 360px) {
            .profile-content {
                flex-direction: column;
                text-align: center;
                gap: 16px;
            }

            .salary-main {
                font-size: 32px;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .dashboard {
                max-width: 100vw;
                min-height: 100vh;
                border-radius: 0;
                margin: 0;
                box-shadow: none;
            }
            .main-content {
                padding: 4px 2px 4px 2px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <button class="nav-icon" onclick="confirmLogout()">
                    <i class="fas fa-arrow-left"></i>
                </button>
                
                <div class="title">
                    <h1>Employee Dashboard</h1>
                    <div class="time-display">
                        <i class="fas fa-clock"></i>
                        <span id="current-time"><?php echo date('H:i:s'); ?></span>
                    </div>
                </div>
                
                <button class="nav-icon" id="download-payslip-btn">
                    <i class="fas fa-download"></i>
                </button>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Date Display -->
            <div class="date-display" id="current-date">
                <?php echo date('l, F j, Y'); ?>
            </div>

            <!-- Profile Card -->
            <div class="profile-card">
                <div class="profile-content">
                    <div class="profile-avatar">
                        <img id="profile-avatar" src="<?php echo !empty($employee_data['profile_picture']) ? 
                            htmlspecialchars($employee_data['profile_picture']) : 
                            'https://images.pexels.com/photos/2379004/pexels-photo-2379004.jpeg?auto=compress&cs=tinysrgb&w=150&h=150&fit=crop'; ?>" 
                             alt="Profile" class="avatar">
                        <div class="status-indicator"></div>
                    </div>
                    
                    <div class="profile-info">
                        <h2 class="profile-name" id="profile-name">
                            <?php echo htmlspecialchars($employee_data['name'] ?? 'Employee Name'); ?>
                        </h2>
                        <div class="badges">
                            <span class="badge badge-blue">
                                <i class="fas fa-hashtag"></i>
                                <span id="employee-number"><?php echo htmlspecialchars($employee_no); ?></span>
                            </span>
                            <span class="badge badge-green">
                                <i class="fas fa-building"></i>
                                <span id="department"><?php echo htmlspecialchars($employee_data['department_name'] ?? 'Department'); ?></span>
                            </span>
                        </div>
                        
                        <button class="edit-btn" onclick="window.location.href='ChangeProfile.php'">
                            <i class="fas fa-edit"></i>
                            Edit Profile
                        </button>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <button class="action-card history-card" onclick="window.location.href='History.php'">
                    <div class="action-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <h3 class="action-title">History</h3>
                    <p class="action-subtitle">View past payslips</p>
                </button>

                <button class="action-card deductions-card" onclick="window.location.href='Deductions.php'">
                    <div class="action-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <h3 class="action-title">Deductions</h3>
                    <p class="action-subtitle">View deductions</p>
                </button>
            </div>

            <!-- Salary Section -->
            <div class="salary-card payslip-bg" style="padding: 0; overflow-x: auto;">
                <table style="width:100%; border-collapse:collapse; font-size:15px; background:transparent;">
                    <tr>
                        <th colspan="2" style="text-align:center; font-size:18px; padding:16px 0 8px 0; color:#0f172a;">
                            YAZAKI TORRES MANUFACTURING INCORPORATED<br>
                            <span style="font-size:15px; color:#475569;">Weekly Payslip</span>
                        </th>
                    </tr>
                    <tr>
                        <td style="width:50%;">Employee Name:</td>
                        <td id="payslip-employee-name"><b><?php echo htmlspecialchars($employee_data['name'] ?? 'Employee Name'); ?></b></td>
                    </tr>
                    <tr>
                        <td>Employee ID:</td>
                        <td id="payslip-employee-id"><?php echo htmlspecialchars($employee_no); ?></td>
                    </tr>
                    <tr>
                        <td>Position:</td>
                        <td id="payslip-position"><?php echo htmlspecialchars($employee_data['position'] ?? 'Position'); ?></td>
                    </tr>
                    <tr>
                        <td>Pay Week:</td>
                        <td id="payslip-payweek">
                            <?php 
                            if (!empty($payroll_data['week_period'])) {
                                echo htmlspecialchars($payroll_data['week_period']);
                            } else {
                                echo date('Y-m-d', strtotime('-7 days')) . ' to ' . date('Y-m-d');
                            }
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Basic Salary:</td>
                        <td id="payslip-basic-salary">
                            <?php echo !empty($payroll_data['basic_salary']) ? 
                                format_currency($payroll_data['basic_salary']) : '₱0.00'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Overtime Pay:</td>
                        <td id="payslip-overtime">
                            <?php echo !empty($payroll_data['overtime_pay']) ? 
                                format_currency($payroll_data['overtime_pay']) : '₱0.00'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Allowances:</td>
                        <td id="payslip-allowances">
                            <?php echo !empty($payroll_data['allowances']) ? 
                                format_currency($payroll_data['allowances']) : '₱0.00'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Gross Pay:</td>
                        <td id="payslip-gross">
                            <?php echo !empty($payroll_data['gross_pay']) ? 
                                format_currency($payroll_data['gross_pay']) : '₱0.00'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Pag-ibig:</td>
                        <td id="payslip-pagibig">
                            <?php echo !empty($payroll_data['pagibig']) ? 
                                format_currency($payroll_data['pagibig']) : '₱0.00'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>SSS:</td>
                        <td id="payslip-sss">
                            <?php echo !empty($payroll_data['sss']) ? 
                                format_currency($payroll_data['sss']) : '₱0.00'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>PhilHealth:</td>
                        <td id="payslip-philhealth">
                            <?php echo !empty($payroll_data['philhealth']) ? 
                                format_currency($payroll_data['philhealth']) : '₱0.00'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2"><hr style="border:1px solid #2563eb; margin:8px 0;"></td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;">Net Pay:</td>
                        <td id="payslip-netpay" style="font-weight:bold; color:#059669; font-size:17px;">
                            <?php echo !empty($payroll_data['net_salary']) ? 
                                format_currency($payroll_data['net_salary']) : '₱0.00'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Generated on:</td>
                        <td id="payslip-generated"><?php echo date('m/d/y'); ?></td>
                    </tr>
                </table>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $days_worked; ?></div>
                    <div class="stat-label">Days Worked</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo $hours_worked; ?></div>
                    <div class="stat-label">Hours Worked</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value green"><?php echo $attendance_rate; ?>%</div>
                    <div class="stat-label">Attendance Rate</div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add jsPDF libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

    <script>
        // Base64 logo for PDF header (replace with your real base64)
        const COMPANY_LOGO = 'data:image/png;base64,REPLACE_THIS_WITH_YOUR_BASE64';

        // Update current time
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour12: false,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('current-time').textContent = timeString;
        }

        // Update time every second
        setInterval(updateTime, 1000);

        // Confirm logout
        function confirmLogout() {
            if (confirm('Are you sure you want to log out?')) {
                window.location.href = 'logout.php';
            }
        }

        // Format currency for screen (with ₱)
        function formatCurrency(amount) {
            return '₱' + parseFloat(amount).toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // Format currency for PDF (no weird symbols)
        function formatCurrencyPDF(amount) {
            return 'PHP ' + parseFloat(amount).toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // Normalize currency text for PDF (replaces ₱ with PHP)
        function normalizeCurrencyForPDF(text) {
            // Replace peso sign with "PHP " so PDF font renders it correctly
            return (text || '').replace('₱', 'PHP ');
        }

        // Download salary as PDF
        function downloadSalaryPDF() {
            try {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF({ orientation: "portrait", unit: "pt", format: "a4" });
                let y = 40;

                // Get values from DOM
                const getVal = id => document.getElementById(id).textContent.trim();
                
                // Extract numeric values from currency strings (remove ₱ and commas)
                const getNumeric = (id) => {
                    const text = getVal(id);
                    return parseFloat(text.replace(/[₱,]/g, '')) || 0;
                };

                doc.setFontSize(15);
                doc.text("YAZAKI TORRES MANUFACTURING INCORPORATED", 40, y);
                y += 28;
                doc.setFontSize(13);
                doc.text("Weekly Payslip", 40, y);
                y += 30;
                doc.setFontSize(11);
                
                doc.text(`Employee Name:`, 40, y); 
                doc.text(getVal('payslip-employee-name'), 180, y);
                y += 18;
                
                doc.text(`Employee ID:`, 40, y); 
                doc.text(getVal('payslip-employee-id'), 180, y);
                y += 18;
                
                doc.text(`Position:`, 40, y); 
                doc.text(getVal('payslip-position'), 180, y);
                y += 18;
                
                doc.text(`Pay Week:`, 40, y); 
                doc.text(getVal('payslip-payweek'), 180, y);
                y += 18;
                
                doc.text(`Basic Salary:`, 40, y); 
                doc.text(formatCurrencyPDF(getNumeric('payslip-basic-salary')), 180, y);
                y += 18;
                
                doc.text(`Overtime Pay:`, 40, y); 
                doc.text(formatCurrencyPDF(getNumeric('payslip-overtime')), 180, y);
                y += 18;
                
                doc.text(`Allowances:`, 40, y); 
                doc.text(formatCurrencyPDF(getNumeric('payslip-allowances')), 180, y);
                y += 18;
                
                doc.text(`Gross Pay:`, 40, y); 
                doc.text(formatCurrencyPDF(getNumeric('payslip-gross')), 180, y);
                y += 18;
                
                doc.text(`Pag-ibig:`, 40, y); 
                doc.text(formatCurrencyPDF(getNumeric('payslip-pagibig')), 180, y);
                y += 18;
                
                doc.text(`SSS:`, 40, y); 
                doc.text(formatCurrencyPDF(getNumeric('payslip-sss')), 180, y);
                y += 18;
                
                doc.text(`PhilHealth:`, 40, y); 
                doc.text(formatCurrencyPDF(getNumeric('payslip-philhealth')), 180, y);
                y += 18;
                
                doc.text(`Net Pay:`, 40, y); 
                doc.text(formatCurrencyPDF(getNumeric('payslip-netpay')), 180, y);
                y += 18;
                
                doc.text(`Generated on:`, 40, y); 
                doc.text(getVal('payslip-generated'), 180, y);
                
                const empId = getVal('payslip-employee-id');
                const payWeek = getVal('payslip-payweek').replace(/\s+/g, '_');
                const filename = `payslip_${empId}_${payWeek}.pdf`;
                doc.save(filename);
            } catch (error) {
                console.error('Error generating PDF:', error);
                alert('Error generating PDF. Please try again.');
            }
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Add click handler to download button
            const downloadBtn = document.getElementById('download-payslip-btn');
            if (downloadBtn) {
                downloadBtn.addEventListener('click', downloadSalaryPDF);
            }
            
            // Add touch feedback for mobile
            document.querySelectorAll('.action-card, .nav-icon, .edit-btn').forEach(element => {
                element.addEventListener('touchstart', function() {
                    this.style.transform = 'scale(0.95)';
                });
                element.addEventListener('touchend', function() {
                    this.style.transform = '';
                });
            });
        });
    </script>
    <script src="pwa-register.js"></script>
</body>
</html>