<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['employee_no'])) {
    header("Location: login.php");
    exit();
}

// Database configuration
$host = 'localhost';
$dbname = 'employee_managements';
$username = 'root';
$password = '';

// Create database connection
try {
    $conn = new mysqli($host, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get employee data
$employee_no = $_SESSION['employee_no'];

$employee_id = null;
$stmt = $conn->prepare("SELECT id FROM employees WHERE employee_no = ?");
$stmt->bind_param("s", $employee_no);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $employee_id = (int)$row['id'];
} else {
    die("Employee not found.");
}

// Function to fetch salary history data from database
function fetchSalaryHistory($conn, $employee_id, $employee_no, $year = '', $month = '', $week = '') {
    $data = [];
    
    // Build the query based on filters (remove week filter from SQL)
    $sql = "SELECT 
                week_period,
                created_at as date,
                employee_name,
                basic_salary,
                overtime_pay,
                allowances,
                pagibig,
                sss,
                philhealth,
                gross_pay,
                total_deductions,
                net_salary
            FROM payroll_records 
            WHERE employee_id = ? 
            AND basic_salary > 0
            AND deleted = 0";
    
    $params = [$employee_id];
    $types = "i";
    
    // Add filters (year/month only)
    if (!empty($year)) {
        $sql .= " AND YEAR(created_at) = ?";
        $params[] = $year;
        $types .= "i";
    }
    
    if (!empty($month)) {
        $sql .= " AND MONTH(created_at) = ?";
        $params[] = $month;
        $types .= "i";
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    try {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                // Calculate gross pay if not available
                $grossPay = $row['gross_pay'] ?? ($row['basic_salary'] + $row['overtime_pay'] + $row['allowances']);
                // Calculate total deductions if not available
                $totalDeductions = $row['total_deductions'] ?? ($row['sss'] + $row['pagibig'] + $row['philhealth']);
                $data[] = [
                    'week_period' => $row['week_period'],
                    'date' => $row['date'],
                    'employee_name' => $row['employee_name'],
                    'employee_no' => $employee_no,            // from session
                    'basic_salary' => $row['basic_salary'],
                    'overtime_pay' => $row['overtime_pay'],
                    'allowances' => $row['allowances'],
                    'pagibig' => $row['pagibig'],
                    'sss' => $row['sss'],
                    'philhealth' => $row['philhealth'],
                    'grossPay' => $grossPay,
                    'deductions' => $totalDeductions,
                    'netPay' => $row['net_salary'],
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Error fetching salary history: " . $e->getMessage());
    }
    // Advanced week-of-month filter in PHP
    if (!empty($week) && !empty($month) && !empty($year)) {
        $filtered = [];
        foreach ($data as $item) {
            $period = trim($item['week_period']);
            if (preg_match('/^(\d{4}-\d{2}-\d{2})\s*to\s*(\d{4}-\d{2}-\d{2})$/i', $period, $matches)) {
                $startDate = $matches[1];
                $dt = DateTime::createFromFormat('Y-m-d', $startDate);
                if ($dt) {
                    $day = (int)$dt->format('j');
                    $weekOfMonth = ceil($day / 7);
                    error_log("HISTORY_DEBUG: Record week_period={$item['week_period']} | startDate=$startDate | year={$dt->format('Y')} | month={$dt->format('n')} | day=$day | weekOfMonth=$weekOfMonth | selectedYear=$year | selectedMonth=$month | selectedWeek=$week");
                    if ((int)$dt->format('Y') == (int)$year && (int)$dt->format('n') == (int)$month && (int)$weekOfMonth === (int)$week) {
                        error_log("HISTORY_DEBUG: INCLUDED record for week_period={$item['week_period']}");
                        $filtered[] = $item;
                    } else {
                        error_log("HISTORY_DEBUG: SKIPPED record for week_period={$item['week_period']}");
                    }
                } else {
                    error_log("HISTORY_DEBUG: Could not parse startDate for week_period={$item['week_period']}");
                }
            } else {
                error_log("HISTORY_DEBUG: Could not match week_period format: {$item['week_period']}");
            }
        }
        if (empty($filtered)) {
            error_log("HISTORY_DEBUG: No records matched week filter, returning all data for month/year");
            return $data;
        }
        return $filtered;
    }
    return $data;
}

// Handle AJAX requests for data
if (isset($_GET['action']) && $_GET['action'] === 'fetch_data') {
    $year = $_GET['year'] ?? '';
    $month = $_GET['month'] ?? '';
    $week = $_GET['week'] ?? '';
    
    $data = fetchSalaryHistory($conn, $employee_id, $employee_no, $year, $month, $week);
    
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Salary History</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #1e293b;
            color: #334155;
            line-height: 1.6;
            overflow-x: hidden;
        }

        .container {
            width: 360px;
            max-width: 100vw;
            min-height: 735px;
            height: 735px;
            margin: 0 auto;
            padding: 0.75rem 0.25rem 1.35rem 0.25rem;
            background: #f8fafc;
            position: relative;
            box-shadow: 0 0 20px rgba(0,0,0,0.12);
            border-radius: 18px;
        }

        .header {
            text-align: center;
            margin-bottom: 0.85rem;
            padding-top: 0.1rem;
        }

        .header h1 {
            font-size: 1.375rem;
            font-weight: bold;
            color: #1e293b;
            margin-top: 10px;
            margin-bottom: 20px;
            padding: 20px;
        }

        .back-arrow-btn {
            display: none;
        }

        .filters {
            background: white;
            border-radius: 16px;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            width: 95%;
            margin-left: auto;
            margin-right: auto;
        }

        .filter-row {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.1rem;
            color: #374151;
        }

        .filter-group select {
            padding: 0.25rem;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 0.875rem;
            background: white;
            color: #374151;
            font-weight: 500;
            width: 95%;
            margin: 0 auto;
        }

        .filter-group select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .table-container {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 0.5rem;
            width: 95%;
            margin-left: auto;
            margin-right: auto;
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }

        .table th {
            background: #f8fafc;
            padding: 0.75rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.875rem;
            border-bottom: 1px solid #e2e8f0;
            color: #64748b;
        }

        .table td {
            padding: 0.75rem;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.875rem;
            color: #374151;
        }

        .table tr:hover {
            background: #f8fafc;
        }

        .amount-cell {
            font-weight: 600;
        }

        .gross-pay {
            color: #059669;
        }

        .deductions {
            color: #dc2626;
        }

        .net-pay {
            color: #2563eb;
        }

        .download-btn {
            width: 95%;
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: white;
            border: none;
            padding: 0.75rem;
            border-radius: 16px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            margin: 0 auto;
        }

        .download-btn:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
        }

        .download-btn:active {
            transform: scale(0.98);
        }

        .no-data {
            text-align: center;
            padding: 2rem 1rem;
            color: #64748b;
            font-style: italic;
        }

        .period-info {
            background: linear-gradient(135deg, #ede9fe 0%, #ddd6fe 100%);
            border-radius: 16px;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            text-align: center;
            border: 2px solid #8b5cf6;
            width: 95%;
            margin-left: auto;
            margin-right: auto;
        }

        .period-info .period-text {
            font-size: 0.875rem;
            color: #5b21b6;
            font-weight: 600;
        }

        /* Mobile optimizations */
        @media (max-width: 480px) {
            .container {
                width: 100%;
                max-width: 100vw;
                min-height: 100vh;
                height: auto;
                border-radius: 0;
                padding: 0.5rem;
            }
            
            .filters {
                padding: 0.5rem;
                margin-bottom: 0.5rem;
            }
            
            .filter-group select {
                padding: 0.25rem;
                font-size: 0.875rem;
            }
            
            .table th,
            .table td {
                padding: 0.35rem 0.15rem;
                font-size: 0.75rem;
                min-width: 60px;
                word-break: break-word;
            }
            
            .download-btn {
                padding: 0.75rem;
                font-size: 0.875rem;
            }
            .table-container {
                overflow-x: auto;
            }
            .table {
                min-width: 480px;
            }
        }

        /* Back arrow button */
        .back-arrow-btn {
            position: absolute;
            top: 25px;
            left: 20px;
            z-index: 10;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            font-size: 24px;
            transition: color 0.2s;
            width: 40px;
            height: 40px;
            cursor: pointer;
        }

        .back-arrow-btn:hover {
            color: #1e293b;
        }

        .print-modal-bg {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(30,41,59,0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        .print-modal-bg.active {
            display: flex;
        }
        .print-modal {
            background: #fff;
            border-radius: 12px;
            padding: 32px 32px 24px 32px;
            min-width: 320px;
            max-width: 95vw;
            box-shadow: 0 4px 24px rgba(30,41,59,0.18);
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .print-modal h2 {
            text-align: center;
            font-size: 1.2rem;
            margin-bottom: 0.5em;
            font-weight: bold;
        }
        .print-modal .payslip-label {
            font-weight: bold;
            min-width: 120px;
            display: inline-block;
        }
        .print-modal .payslip-row {
            margin-bottom: 0.25em;
        }
        .print-modal .close-btn {
            position: absolute;
            top: 18px;
            right: 28px;
            background: none;
            border: none;
            font-size: 1.5em;
            color: #64748b;
            cursor: pointer;
        }
        @media print {
            body * { visibility: hidden !important; }
            .print-modal-bg, .print-modal-bg * { visibility: visible !important; }
            .print-modal-bg { position: static !important; background: none !important; }
            .print-modal { box-shadow: none !important; }
            .close-btn { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="Dashboard.php" class="back-arrow-btn">
            <span>&#8592;</span>
        </a>
        <div class="header">
            <h1>Salary History</h1>
        </div>

        <div class="filters">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="yearFilter">Year</label>
                    <select id="yearFilter" onchange="filterData()">
                        <option value="">All Years</option>
                        <option value="2025" <?php echo date('Y') == 2025 ? 'selected' : ''; ?>>2025</option>
                        <option value="2024" <?php echo date('Y') == 2024 ? 'selected' : ''; ?>>2024</option>
                        <option value="2023" <?php echo date('Y') == 2023 ? 'selected' : ''; ?>>2023</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="monthFilter">Month</label>
                    <select id="monthFilter" onchange="filterData()">
                        <option value="">All Months</option>
                        <option value="1">January</option>
                        <option value="2">February</option>
                        <option value="3">March</option>
                        <option value="4">April</option>
                        <option value="5" <?php echo date('n') == 5 ? 'selected' : ''; ?>>May</option>
                        <option value="6">June</option>
                        <option value="7">July</option>
                        <option value="8">August</option>
                        <option value="9">September</option>
                        <option value="10">October</option>
                        <option value="11">November</option>
                        <option value="12">December</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="weekFilter">Week</label>
                    <select id="weekFilter" onchange="filterData()">
                        <option value="">All Weeks</option>
                        <option value="1">Week 1</option>
                        <option value="2">Week 2</option>
                        <option value="3">Week 3</option>
                        <option value="4">Week 4</option>
                    </select>
                </div>
            </div>
        </div>

        <div id="periodInfo" class="period-info" style="display: none;">
            <div class="period-text" id="periodText"></div>
        </div>

        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Employee Name</th>
                        <th>Employee ID</th>
                        <th>Pay Week</th>
                        <th>Basic Salary</th>
                        <th>Overtime Pay</th>
                        <th>Allowances</th>
                        <th>Gross Pay</th>
                        <th>Pag-ibig</th>
                        <th>SSS</th>
                        <th>PhilHealth</th>
                        <th>Net Pay</th>
                        <th>Generated on</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    <!-- Data will be populated by JavaScript -->
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.1/jspdf.plugin.autotable.min.js"></script>

    <script>
        // Data arrays (to be filled from backend/database)
        let allData = [];
        let filteredData = [];

        // Format date for mobile
        function formatDate(date) {
            return date.toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric'
            });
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

        // Get month name
        function getMonthName(monthNumber) {
            const months = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ];
            return months[monthNumber - 1];
        }

        // Update period info
        function updatePeriodInfo() {
            const year = document.getElementById('yearFilter').value;
            const month = document.getElementById('monthFilter').value;
            const week = document.getElementById('weekFilter').value;
            const periodInfo = document.getElementById('periodInfo');
            const periodText = document.getElementById('periodText');

            let text = '';
            if (year && month && week) {
                text = `${getMonthName(parseInt(month))} ${year} - Week ${week}`;
            } else if (year && month) {
                text = `${getMonthName(parseInt(month))} ${year}`;
            } else if (year) {
                text = `Year ${year}`;
            } else {
                text = 'All Records';
            }

            if (text) {
                periodText.textContent = text;
                periodInfo.style.display = 'block';
            } else {
                periodInfo.style.display = 'none';
            }
        }

        // Update summary cards
        function updateSummary() {
            const totalGross = filteredData.reduce((sum, item) => sum + parseFloat(item.grossPay), 0);
            const totalNet = filteredData.reduce((sum, item) => sum + parseFloat(item.netPay), 0);

            document.getElementById('totalGross').textContent = formatCurrency(totalGross);
            document.getElementById('totalNet').textContent = formatCurrency(totalNet);
        }

        // Fetch data from database
        async function fetchSalaryData(filters = {}) {
            try {
                const params = new URLSearchParams({
                    action: 'fetch_data',
                    year: filters.year || '',
                    month: filters.month || '',
                    week: filters.week || ''
                });

                const response = await fetch(`History.php?${params}`);
                const data = await response.json();
                return data;
            } catch (error) {
                console.error('Error fetching salary data:', error);
                return [];
            }
        }

        // Filter data based on selected filters
        async function filterData() {
            const year = document.getElementById('yearFilter').value;
            const month = document.getElementById('monthFilter').value;
            const week = document.getElementById('weekFilter').value;
            allData = await fetchSalaryData({ year, month, week });
            filteredData = [...allData];
            // Debug: print first row of data
            if (filteredData.length > 0) {
                console.log('DEBUG: First row of fetched data:', filteredData[0]);
            } else {
                console.log('DEBUG: No data fetched');
            }
            // Robust date parsing
            filteredData.forEach(item => {
                const parsed = Date.parse(item.date);
                item.dateObj = isNaN(parsed) ? null : new Date(parsed);
            });
            // Sort by date (newest first)
            filteredData.sort((a, b) => {
                if (a.dateObj && b.dateObj) return b.dateObj - a.dateObj;
                return 0;
            });
            updatePeriodInfo();
            displayData();
        }

        // Display data in table
        function displayData() {
            const tableBody = document.getElementById('tableBody');
            if (filteredData.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="12" class="no-data">
                            No salary records found for selected filters
                        </td>
                    </tr>
                `;
                return;
            }
            tableBody.innerHTML = filteredData.map((item, idx) => `
                <tr>
                    <td>${item.employee_name || '-'}</td>
                    <td>${item.employee_no || '-'}</td>
                    <td>${item.week_period || '-'}</td>
                    <td>${formatCurrency(item.basic_salary)}</td>
                    <td>${formatCurrency(item.overtime_pay)}</td>
                    <td>${formatCurrency(item.allowances)}</td>
                    <td>${formatCurrency(item.grossPay)}</td>
                    <td>${formatCurrency(item.pagibig)}</td>
                    <td>${formatCurrency(item.sss)}</td>
                    <td>${formatCurrency(item.philhealth)}</td>
                    <td>${formatCurrency(item.netPay)}</td>
                    <td>${item.dateObj ? formatDate(item.dateObj) : item.date}</td>
                    <td>
                        <button
                            onclick="downloadPayslipPDF(${idx})"
                            style="padding:2px 6px;font-size:1.2em;border:none;background:none;cursor:pointer;color:#1e293b;"
                            title="Download payslip"
                        >
                            📥
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        // Download payslip PDF for a single payslip
        function downloadPayslipPDF(idx) {
            const item = filteredData[idx];
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({ orientation: "portrait", unit: "pt", format: "a4" });
            let y = 40;
            doc.setFontSize(15);
            doc.text("YAZAKI TORRES MANUFACTURING INCORPORATED", 40, y);
            y += 28;
            doc.setFontSize(13);
            doc.text("Weekly Payslip", 40, y);
            y += 30;
            doc.setFontSize(11);
            doc.text(`Employee Name:`, 40, y); doc.text(item.employee_name || '-', 180, y);
            y += 18;
            doc.text(`Employee ID:`, 40, y); doc.text(item.employee_no || '-', 180, y);
            y += 18;
            doc.text(`Pay Week:`, 40, y); doc.text(item.week_period || '-', 180, y);
            y += 18;
            doc.text(`Basic Salary:`, 40, y); doc.text(formatCurrencyPDF(item.basic_salary), 180, y);
            y += 18;
            doc.text(`Overtime Pay:`, 40, y); doc.text(formatCurrencyPDF(item.overtime_pay), 180, y);
            y += 18;
            doc.text(`Allowances:`, 40, y); doc.text(formatCurrencyPDF(item.allowances), 180, y);
            y += 18;
            doc.text(`Gross Pay:`, 40, y); doc.text(formatCurrencyPDF(item.grossPay), 180, y);
            y += 18;
            doc.text(`Pag-ibig:`, 40, y); doc.text(formatCurrencyPDF(item.pagibig), 180, y);
            y += 18;
            doc.text(`SSS:`, 40, y); doc.text(formatCurrencyPDF(item.sss), 180, y);
            y += 18;
            doc.text(`PhilHealth:`, 40, y); doc.text(formatCurrencyPDF(item.philhealth), 180, y);
            y += 18;
            doc.text(`Net Pay:`, 40, y); doc.text(formatCurrencyPDF(item.netPay), 180, y);
            y += 18;
            doc.text(`Generated on:`, 40, y); doc.text(item.dateObj ? formatDate(item.dateObj) : item.date, 180, y);
            let filename = `payslip_${item.employee_no || 'employee'}_${item.week_period ? item.week_period.replace(/\s+/g,'_') : ''}.pdf`;
            doc.save(filename);
        }

        // Initialize the app
        document.addEventListener('DOMContentLoaded', function() {
            filterData();
        });

        // Prevent zoom on double tap
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function (event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);
    </script>
</body>
</html> 