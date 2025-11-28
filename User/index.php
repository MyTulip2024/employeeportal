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
$error = '';
$employee_number = '';

// Notification logic
$notifications = [];
$unread_count = 0;

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $employee_number = trim($_POST['employee_number']);
    $password = trim($_POST['password']);
    
    // Validate inputs
    if (empty($employee_number)) {
        $error = 'Employee number is required';
    } elseif (!preg_match('/^\d{2}-\d{5}$/', $employee_number)) {
        $error = 'Employee number must be in XX-XXXXX format';
    } elseif (empty($password)) {
        $error = 'Password is required';
    } else {
        // Check if user exists in database
        $stmt = $conn->prepare("SELECT u.password, e.name, e.employee_no FROM users u 
                               JOIN employees e ON u.employee_no = e.employee_no 
                               WHERE u.employee_no = ?");
        $stmt->bind_param("s", $employee_number);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password (assuming passwords are hashed)
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['employee_no'] = $user['employee_no'];
                $_SESSION['employee_name'] = $user['name'];
                
                // Redirect to dashboard
                header('Location: Dashboard.php');
                exit();
            } else {
                $error = 'Invalid employee number or password';
            }
        } else {
            $error = 'Invalid employee number or password';
        }
    }

    // Fetch notifications for this employee
    if (!empty($employee_number)) {
        $stmt = $conn->prepare("SELECT week_period, created_at FROM payroll_records WHERE employee_no = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->bind_param("s", $employee_number);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $notifications[] = [
                'message' => 'Your payslip for ' . htmlspecialchars($row['week_period']) . ' is now available for download.',
                'time' => date('M d, Y', strtotime($row['created_at'])),
                'type' => 'info',
                'unread' => true // For demo, mark all as unread
            ];
            $unread_count++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#003399">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="YAZAKI-TORRES-LOGO.webp">
    <title>Yazaki Torres Payslip Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            min-height: 100vh;
        }

        .login-container {
            width: 100%;
            max-width: 360px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-form {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.25);
            border: 1px solid #e2e8f0;
            padding: 35px 25px;
            width: 100%;
            position: relative;
        }

        /* Notification Bell - Inside form, top right */
        .notification-container {
            position: absolute;
            top: 16px;
            right: 16px;
            z-index: 1000;
        }

        .notification-bell {
            width: 40px;
            height: 40px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .notification-bell:hover {
            background: #f1f5f9;
            border-color: #93c5fd;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            transform: translateY(-1px);
        }

        .notification-bell.active {
            background: #dbeafe;
            border-color: #3b82f6;
        }

        .notification-bell svg {
            width: 16px;
            height: 16px;
            color: #64748b;
        }

        /* Notification Badge */
        .notification-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 10px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid white;
        }

        /* Notification Dropdown */
        .notification-dropdown {
            position: absolute;
            top: 50px;
            right: 0;
            width: 320px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            border: 1px solid #e5e7eb;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1001;
            max-height: 400px;
            overflow: hidden;
        }

        .notification-dropdown.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .notification-header {
            padding: 16px 20px;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notification-title {
            font-size: 16px;
            font-weight: 600;
            color: #111827;
        }

        .mark-all-read {
            font-size: 12px;
            color: #3b82f6;
            text-decoration: none;
            font-weight: 500;
            cursor: pointer;
            transition: color 0.2s;
        }

        .mark-all-read:hover {
            color: #2563eb;
        }

        .notification-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .notification-item {
            padding: 16px 20px;
            border-bottom: 1px solid #f9fafb;
            cursor: pointer;
            transition: background-color 0.2s;
            position: relative;
        }

        .notification-item:hover {
            background: #f9fafb;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item.unread {
            background: #fef3f2;
            border-left: 3px solid #ef4444;
        }

        .notification-item.unread::before {
            content: '';
            position: absolute;
            top: 20px;
            right: 20px;
            width: 8px;
            height: 8px;
            background: #ef4444;
            border-radius: 50%;
        }

        .notification-content {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .notification-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .notification-icon.info {
            background: #dbeafe;
            color: #3b82f6;
        }

        .notification-icon.warning {
            background: #fef3c7;
            color: #f59e0b;
        }

        .notification-icon.success {
            background: #d1fae5;
            color: #10b981;
        }

        .notification-text {
            flex: 1;
        }

        .notification-message {
            font-size: 14px;
            color: #374151;
            margin-bottom: 4px;
            line-height: 1.4;
        }

        .notification-time {
            font-size: 12px;
            color: #9ca3af;
        }

        .notification-footer {
            padding: 12px 20px;
            border-top: 1px solid #f3f4f6;
            text-align: center;
        }

        .view-all-notifications {
            color: #3b82f6;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.2s;
        }

        .view-all-notifications:hover {
            color: #2563eb;
        }

        .logo-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .company-logo {
            width: 260px;
            height: auto;
            margin: 0 auto 15px;
            max-width: 100%;
            display: block;
        }

        .payslip-title {
            font-size: 26px;
            font-weight: bold;
            color: #f10b1e;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
        }

        .subtitle {
            font-size: 14px;
            color: #64748b;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: #9ca3af;
        }

        .textbox1, .textbox2 {
            width: 100%;
            padding: 14px 14px 14px 40px;
            border: 2px solid #d1d5db;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: white;
            -webkit-appearance: none;
            appearance: none;
            height: 48px;
        }

        .textbox1:focus, .textbox2:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
            transform: translateY(-2px);
        }

        .textbox1.error, .textbox2.error {
            border-color: #ef4444;
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1);
        }

        .error-message {
            color: #ef4444;
            font-size: 14px;
            margin-top: 6px;
            font-weight: 500;
        }

        .password-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #9ca3af;
            padding: 8px;
            border-radius: 8px;
            transition: all 0.2s;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle:hover {
            color: #6b7280;
            background: #f3f4f6;
        }

        .password-toggle svg {
            width: 16px;
            height: 16px;
        }

        .FP {
            display: block;
            text-align: right;
            color: #3b82f6;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 25px;
            transition: color 0.2s;
        }

        .FP:hover {
            color: #2563eb;
            text-decoration: underline;
        }

        .login-button {
            width: 100%;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            font-weight: 700;
            padding: 16px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.3);
            position: relative;
            overflow: hidden;
            height: 48px;
        }

        .login-button:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            box-shadow: 0 20px 35px -5px rgba(59, 130, 246, 0.4);
            transform: translateY(-3px);
        }

        .login-button:active {
            transform: translateY(-1px);
        }

        .login-button:disabled {
            background: #93c5fd;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .divider {
            position: relative;
            margin: 25px 0;
            text-align: center;
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #d1d5db;
        }

        .divider-text {
            background: white;
            padding: 0 20px;
            color: #6b7280;
            font-weight: 600;
            font-size: 14px;
        }

        .signup-btn {
            width: 100%;
            background: white;
            color: #374151;
            font-weight: 700;
            padding: 16px;
            border: 2px solid #d1d5db;
            border-radius: 12px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            height: 48px;
        }

        .signup-btn:hover {
            background: #f8fafc;
            border-color: #9ca3af;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            transform: translateY(-3px);
        }

        .signup-btn:active {
            transform: translateY(-1px);
        }

        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #6b7280;
            font-weight: 500;
        }

        .loading {
            display: none;
            align-items: center;
            justify-content: center;
        }

        .spinner {
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Mobile optimizations */
        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .login-form {
                padding: 30px 20px;
                border-radius: 14px;
            }
            
            .company-logo {
                width: 200px;
                margin-bottom: 12px;
            }
            
            .payslip-title {
                font-size: 24px;
                letter-spacing: 1px;
            }
            
            .form-group {
                margin-bottom: 18px;
            }
            
            .textbox1, .textbox2 {
                padding: 14px 14px 14px 40px;
                font-size: 14px;
            }
            
            .login-button, .signup-btn {
                padding: 15px;
                font-size: 15px;
            }

            .footer {
                margin-top: 18px;
                font-size: 11px;
            }

            .notification-bell {
                width: 36px;
                height: 36px;
            }

            .notification-bell svg {
                width: 14px;
                height: 14px;
            }

            .notification-dropdown {
                width: 280px;
                right: -20px;
            }
        }

        /* Very small screens */
        @media (max-width: 360px) {
            .login-form {
                padding: 25px 15px;
            }
            
            .company-logo {
                width: 180px;
            }
            
            .payslip-title {
                font-size: 22px;
            }

            .form-group {
                margin-bottom: 15px;
            }

            .notification-dropdown {
                width: 260px;
                right: -30px;
            }
        }

        /* Custom scrollbar for notification list */
        .notification-list::-webkit-scrollbar {
            width: 4px;
        }

        .notification-list::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .notification-list::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 2px;
        }

        .notification-list::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-form">
            <!-- Notification Bell with Dropdown -->
            <div class="notification-container">
                <div class="notification-bell" id="notification-bell">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                    </svg>
                    <div class="notification-badge" id="notification-badge" style="display:none;">0</div>
                </div>

                <!-- Notification Dropdown -->
                <div class="notification-dropdown" id="notification-dropdown">
                    <div class="notification-header">
                        <h3 class="notification-title">Notifications</h3>
                        <a href="#" class="mark-all-read" id="mark-all-read">Mark all as read</a>
                    </div>
                    
                    <div class="notification-list" id="notification-list">
                        <div style="padding: 16px; text-align: center; color: #64748b;">No notifications yet.</div>
                    </div>

                    <div class="notification-footer">
                        <a href="#" class="view-all-notifications">View all notifications</a>
                    </div>
                </div>
            </div>

            <!-- Logo Section -->
            <div class="logo-section">
                <img src="YAZAKI-TORRES-LOGO.webp" alt="Yazaki Torres Logo" class="company-logo">
                <h1 class="payslip-title">PAYSLIP</h1>
                <p class="subtitle">Employee Portal</p>
            </div>

            <!-- Display error message if any -->
            <?php if (!empty($error)): ?>
                <div style="color: #ef4444; margin-bottom: 20px; text-align: center; font-weight: 500;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form id="login-form" method="POST" action="login.php">
                <!-- Employee Number Input -->
                <div class="form-group">
                    <label for="employee_number" class="form-label">Employee Number</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        <input 
                            type="text" 
                            id="employee_number" 
                            name="employee_number" 
                            placeholder="XX-XXXXX" 
                            class="textbox1" 
                            maxlength="8"
                            required
                            value="<?php echo htmlspecialchars($employee_number); ?>"
                        >
                    </div>
                    <div id="employee-error" class="error-message" style="display: none;"></div>
                </div>

                <!-- Password Input -->
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <circle cx="12" cy="16" r="1"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Enter password" 
                            class="textbox2" 
                            required
                        >
                        <button type="button" class="password-toggle" id="password-toggle">
                            <svg id="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <div id="password-error" class="error-message" style="display: none;"></div>
                </div>

                <!-- Forgot Password Link -->
                <a class="FP" href="forgot_password.php">Forgot Password?</a>

                <!-- Login Button -->
                <button type="submit" class="login-button" id="login-btn">
                    <span id="login-text">Login</span>
                    <div class="loading" id="loading">
                        <div class="spinner"></div>
                        Logging In...
                    </div>
                </button>
            </form>

            <!-- Divider -->
            <div class="divider">
                <span class="divider-text">or</span>
            </div>

            <!-- Sign Up Button -->
            <button class="signup-btn" onclick="window.location.href='signup.php'">Sign Up</button>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>© 2024 Yazaki Torres. All rights reserved.</p>
        </div>
    </div>

    <script>
        // Wait for DOM to be fully loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Employee number validation and formatting
            const employeeInput = document.getElementById('employee_number');
            const passwordInput = document.getElementById('password');
            const passwordToggle = document.getElementById('password-toggle');
            const eyeIcon = document.getElementById('eye-icon');
            const loginForm = document.getElementById('login-form');
            const loginBtn = document.getElementById('login-btn');
            const loginText = document.getElementById('login-text');
            const loading = document.getElementById('loading');
            
            // Notification elements
            const notificationBell = document.getElementById('notification-bell');
            const notificationDropdown = document.getElementById('notification-dropdown');
            const notificationBadge = document.getElementById('notification-badge');
            const markAllRead = document.getElementById('mark-all-read');
            const notificationList = document.getElementById('notification-list');

            // Format employee number to XX-XXXXX
            function formatEmployeeNumber(value) {
                // Remove all non-numeric characters
                const numericValue = value.replace(/[^0-9]/g, '');
                
                // Limit to 7 digits maximum (XX-XXXXX format)
                const limitedValue = numericValue.slice(0, 7);
                
                // Add dash after 2 digits if there are more than 2 digits
                if (limitedValue.length > 2) {
                    return limitedValue.slice(0, 2) + '-' + limitedValue.slice(2);
                }
                
                return limitedValue;
            }

            // Employee number input handling
            employeeInput.addEventListener('input', function(e) {
                const formatted = formatEmployeeNumber(e.target.value);
                e.target.value = formatted;
            });

            // Prevent non-numeric characters from being typed (except dash)
            employeeInput.addEventListener('keypress', function(e) {
                if (!/[0-9]/.test(e.key) && e.key !== 'Backspace' && e.key !== 'Delete' && e.key !== 'Tab' && e.key !== 'Enter' && e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') {
                    e.preventDefault();
                }
            });

            // Password toggle functionality
            passwordToggle.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                if (type === 'text') {
                    eyeIcon.innerHTML = `
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                        <line x1="1" y1="1" x2="23" y2="23"/>
                    `;
                } else {
                    eyeIcon.innerHTML = `
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    `;
                }
            });

            // Notification functionality
            let isDropdownOpen = false;

            // Toggle notification dropdown
            notificationBell.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleNotificationDropdown();
            });

            function toggleNotificationDropdown() {
                isDropdownOpen = !isDropdownOpen;
                
                if (isDropdownOpen) {
                    notificationDropdown.classList.add('show');
                    notificationBell.classList.add('active');
                } else {
                    notificationDropdown.classList.remove('show');
                    notificationBell.classList.remove('active');
                }
            }

            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (isDropdownOpen && !notificationBell.contains(e.target) && !notificationDropdown.contains(e.target)) {
                    toggleNotificationDropdown();
                }
            });

            // Mark all notifications as read
            markAllRead.addEventListener('click', function(e) {
                e.preventDefault();
                const unreadItems = notificationList.querySelectorAll('.notification-item.unread');
                unreadItems.forEach(item => {
                    item.classList.remove('unread');
                });
                updateNotificationBadge();
            });

            // Handle individual notification clicks
            notificationList.addEventListener('click', function(e) {
                const notificationItem = e.target.closest('.notification-item');
                if (notificationItem) {
                    notificationItem.classList.remove('unread');
                    updateNotificationBadge();
                }
            });

            // Update notification badge count
            function updateNotificationBadge() {
                const unreadCount = notificationList.querySelectorAll('.notification-item.unread').length;
                
                if (unreadCount > 0) {
                    notificationBadge.textContent = unreadCount;
                    notificationBadge.style.display = 'flex';
                } else {
                    notificationBadge.style.display = 'none';
                }
            }

            // Initialize notification badge
            updateNotificationBadge();

            // Form submission handling
            loginForm.addEventListener('submit', function(e) {
                // Client-side validation
                const employeeNumber = employeeInput.value.trim();
                const password = passwordInput.value.trim();
                let isValid = true;

                // Validate employee number (should be in XX-XXXXX format)
                if (!employeeNumber) {
                    document.getElementById('employee-error').textContent = 'Employee number is required';
                    document.getElementById('employee-error').style.display = 'block';
                    employeeInput.classList.add('error');
                    isValid = false;
                } else if (!/^\d{2}-\d{5}$/.test(employeeNumber)) {
                    document.getElementById('employee-error').textContent = 'Employee number must be in XX-XXXXX format';
                    document.getElementById('employee-error').style.display = 'block';
                    employeeInput.classList.add('error');
                    isValid = false;
                } else {
                    document.getElementById('employee-error').style.display = 'none';
                    employeeInput.classList.remove('error');
                }

                // Validate password
                if (!password) {
                    document.getElementById('password-error').textContent = 'Password is required';
                    document.getElementById('password-error').style.display = 'block';
                    passwordInput.classList.add('error');
                    isValid = false;
                } else if (password.length < 6) {
                    document.getElementById('password-error').textContent = 'Password must be at least 6 characters';
                    document.getElementById('password-error').style.display = 'block';
                    passwordInput.classList.add('error');
                    isValid = false;
                } else {
                    document.getElementById('password-error').style.display = 'none';
                    passwordInput.classList.remove('error');
                }

                if (!isValid) {
                    e.preventDefault();
                    return;
                }

                // Show loading state
                loginBtn.disabled = true;
                loginText.style.display = 'none';
                loading.style.display = 'flex';
            });

            function fetchNotifications(empNo) {
                if (!/^\d{2}-\d{5}$/.test(empNo)) {
                    notificationBadge.style.display = 'none';
                    notificationList.innerHTML = '<div style="padding: 16px; text-align: center; color: #64748b;">No notifications yet.</div>';
                    return;
                }
                fetch('get_notifications.php?employee_number=' + encodeURIComponent(empNo))
                    .then(res => res.json())
                    .then(data => {
                        if (data.unread_count > 0) {
                            notificationBadge.textContent = data.unread_count;
                            notificationBadge.style.display = 'flex';
                        } else {
                            notificationBadge.style.display = 'none';
                        }
                        if (data.notifications.length > 0) {
                            notificationList.innerHTML = data.notifications.map(notif => `
                                <div class="notification-item unread">
                                    <div class="notification-content">
                                        <div class="notification-icon ${notif.type}">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <circle cx="12" cy="12" r="10"/>
                                                <line x1="12" y1="16" x2="12" y2="12"/>
                                                <line x1="12" y1="8" x2="12.01" y2="8"/>
                                            </svg>
                                        </div>
                                        <div class="notification-text">
                                            <div class="notification-message">${notif.message}</div>
                                            <div class="notification-time">${notif.time}</div>
                                        </div>
                                    </div>
                                </div>
                            `).join('');
                        } else {
                            notificationList.innerHTML = '<div style="padding: 16px; text-align: center; color: #64748b;">No notifications yet.</div>';
                        }
                    });
            }

            employeeInput.addEventListener('input', function(e) {
                fetchNotifications(e.target.value.trim());
            });

            // Initial fetch if may laman na
            if (employeeInput.value.trim()) {
                fetchNotifications(employeeInput.value.trim());
            }
        });
    </script>
    <script src="pwa-register.js"></script>
</body>
</html>