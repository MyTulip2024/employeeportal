<?php
session_start();

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'employee_managements';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_no = $_POST['employee_no'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate input
    if (empty($employee_no)) {
        $_SESSION['error'] = "Employee number is required";
    } elseif (empty($new_password)) {
        $_SESSION['error'] = "New password is required";
    } elseif (strlen($new_password) < 6) {
        $_SESSION['error'] = "Password must be at least 6 characters";
    } elseif ($new_password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match";
    } else {
        try {
            // Check if employee exists
            $stmt = $conn->prepare("SELECT * FROM employees WHERE employee_no = ?");
            $stmt->bind_param("s", $employee_no);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                $_SESSION['error'] = "Employee number not found";
            } else {
                $employee = $result->fetch_assoc();
                
                // Update password in users table
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE employee_no = ?");
                $stmt->bind_param("ss", $hashed_password, $employee_no);
                $stmt->execute();
                
                if ($stmt->affected_rows > 0) {
                    $_SESSION['success'] = "Password updated successfully! You can now login with your new password.";
                    header("Location: Login.php");
                    exit();
                } else {
                    $_SESSION['error'] = "Failed to update password. Please try again.";
                }
            }
        } catch (Exception $e) {
            error_log("Password reset error: " . $e->getMessage());
            $_SESSION['error'] = "An error occurred. Please try again.";
        }
    }
}

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yazaki Torres Payslip - Forgot Password</title>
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
            overflow-x: hidden;
        }

        .forgot-container {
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
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .forgot-form {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.25);
            border: 1px solid #e2e8f0;
            padding: 23px 25px;
            width: 100%;
        }

        .logo-section {
            text-align: center;
            margin-bottom: 23px;
        }

        .company-logo {
            width: 200px;
            height: auto;
            margin-bottom: 13px;
            max-width: 100%;
        }

        .payslip-title {
            font-size: 22px;
            font-weight: bold;
            color: #f10b1e;
            letter-spacing: 1.5px;
            margin-bottom: 9px;
        }

        .subtitle {
            font-size: 14px;
            color: #64748b;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 19px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 9px;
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
            padding: 13px 12px 13px 40px;
            border: 2px solid #d1d5db;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
            -webkit-appearance: none;
            appearance: none;
        }

        .textbox1:focus, .textbox2:focus {
            outline: none;
            border-color: #1e40af;
            box-shadow: 0 0 0 4px rgba(30, 64, 175, 0.1);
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
            display: none;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #9ca3af;
            padding: 8px;
            border-radius: 6px;
            transition: all 0.2s;
        }

        .password-toggle:hover {
            color: #6b7280;
            background: #f3f4f6;
        }

        .success-icon {
            position: absolute;
            right: 40px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            color: #10b981;
            display: none;
        }

        .reset-button {
            width: 100%;
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: white;
            font-weight: 700;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 25px -5px rgba(30, 64, 175, 0.3);
            position: relative;
            overflow: hidden;
        }

        .reset-button:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
            box-shadow: 0 20px 35px -5px rgba(30, 64, 175, 0.4);
            transform: translateY(-3px);
        }

        .reset-button:active {
            transform: translateY(-1px);
        }

        .reset-button:disabled {
            background: #93c5fd;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .divider {
            position: relative;
            margin: 23px 0;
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
            font-size: 15px;
        }

        .login-link {
            display: block;
            text-align: center;
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
            margin-top: 18px;
        }

        .login-link a {
            color: #1e40af;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .login-link a:hover {
            color: #2563eb;
            text-decoration: underline;
        }

        .footer {
            text-align: center;
            margin-top: 18px;
            font-size: 11px;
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

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Mobile optimizations */
        @media (max-width: 480px) {
            body {
                padding: 10px;
                min-height: 100vh;
                display: flex;
                align-items: center;
            }
            
            .forgot-container {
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
                display: flex;
                flex-direction: column;
                justify-content: center;
            }
            
            .forgot-form {
                padding: 18px 20px;
                border-radius: 14px;
            }
            
            .company-logo {
                width: 140px;
                margin-bottom: 8px;
            }
            
            .payslip-title {
                font-size: 20px;
                letter-spacing: 1px;
            }
            
            .form-group {
                margin-bottom: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="forgot-form">
            <!-- Logo Section -->
            <div class="logo-section">
                <img src="YAZAKI-TORRES-LOGO.webp" alt="Yazaki Torres Logo" class="company-logo">
                <h1 class="payslip-title">FORGOT PASSWORD?</h1>
                <p class="subtitle">Enter your employee number and new password</p>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($_SESSION['success']); ?>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($_SESSION['error']); ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="forgot-form">
                <!-- Employee Number Input -->
                <div class="form-group">
                    <label for="employee_no" class="form-label">Employee Number</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        <input 
                            type="text" 
                            id="employee_no" 
                            name="employee_no" 
                            placeholder="Enter employee number" 
                            class="textbox1" 
                            required
                            value="<?php echo htmlspecialchars($_POST['employee_no'] ?? ''); ?>"
                        >
                        <svg class="success-icon" id="employee_success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div id="employee-error" class="error-message"></div>
                </div>

                <!-- New Password Input -->
                <div class="form-group">
                    <label for="new_password" class="form-label">New Password</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <circle cx="12" cy="16" r="1"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <input 
                            type="password" 
                            id="new_password" 
                            name="new_password" 
                            placeholder="Enter new password" 
                            class="textbox2" 
                            required
                        >
                        <button type="button" class="password-toggle" id="password-toggle">
                            <svg id="password-eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                        <svg class="success-icon" id="password_success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div id="password-error" class="error-message"></div>
                </div>

                <!-- Confirm Password Input -->
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <circle cx="12" cy="16" r="1"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="Confirm new password" 
                            class="textbox2" 
                            required
                        >
                        <button type="button" class="password-toggle" id="confirm-password-toggle">
                            <svg id="confirm-password-eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                        <svg class="success-icon" id="confirm_success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div id="confirm-error" class="error-message"></div>
                </div>

                <!-- Reset Password Button -->
                <button type="submit" class="reset-button" id="reset-btn">
                    <span id="reset-text">Reset Password</span>
                    <div class="loading" id="loading">
                        <div class="spinner"></div>
                        Resetting Password...
                    </div>
                </button>
            </form>

            <!-- Divider -->
            <div class="divider">
                <span class="divider-text">or</span>
            </div>

            <!-- Login Link -->
            <div class="login-link">
                Remember your password? <a href="Login.php">Login</a>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>&copy; 2025 Yazaki Torres. All rights reserved.</p>
        </div>
    </div>

    <script>
        // Form elements
        const forgotForm = document.getElementById('forgot-form');
        const employeeInput = document.getElementById('employee_no');
        const passwordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const resetBtn = document.getElementById('reset-btn');
        const resetText = document.getElementById('reset-text');
        const loading = document.getElementById('loading');
        const passwordToggle = document.getElementById('password-toggle');
        const confirmPasswordToggle = document.getElementById('confirm-password-toggle');
        const passwordEyeIcon = document.getElementById('password-eye-icon');
        const confirmPasswordEyeIcon = document.getElementById('confirm-password-eye-icon');

        // Employee number input validation for format XX-XXXXX
        employeeInput.addEventListener('input', function(e) {
            let value = e.target.value;
            
            // Allow only numbers and dash
            value = value.replace(/[^0-9-]/g, '');
            
            // Auto-insert dash after 2 digits if not already present
            if (value.length >= 2 && !value.includes('-')) {
                value = value.slice(0, 2) + '-' + value.slice(2);
            }
            
            // Limit total length to 8 characters (XX-XXXXX)
            if (value.length > 8) {
                value = value.slice(0, 8);
            }
            
            e.target.value = value;
            clearError('employee');
            
            // Show success icon if valid format
            if (validateEmployeeNumberFormat(value)) {
                document.getElementById('employee_success').style.display = 'block';
            } else {
                document.getElementById('employee_success').style.display = 'none';
            }
        });

        // Function to validate employee number format
        function validateEmployeeNumberFormat(value) {
            const pattern = /^\d{2}-\d{5}$/;
            return pattern.test(value);
        }

        // Password input validation
        passwordInput.addEventListener('input', function() {
            clearError('password');
            validateConfirmPassword();
        });

        confirmPasswordInput.addEventListener('input', function() {
            clearError('confirm');
            validateConfirmPassword();
        });

        // Password toggle functionality
        function togglePasswordVisibility(inputId, toggleId, eyeIconId) {
            const input = document.getElementById(inputId);
            const eyeIcon = document.getElementById(eyeIconId);
            
            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                    <line x1="1" y1="1" x2="23" y2="23"/>
                `;
            } else {
                input.type = 'password';
                eyeIcon.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>
                `;
            }
        }

        passwordToggle.addEventListener('click', () => togglePasswordVisibility('new_password', 'password-toggle', 'password-eye-icon'));
        confirmPasswordToggle.addEventListener('click', () => togglePasswordVisibility('confirm_password', 'confirm-password-toggle', 'confirm-password-eye-icon'));

        // Form validation
        function validateForm() {
            let isValid = true;
            const employeeNumber = employeeInput.value.trim();
            const password = passwordInput.value.trim();
            const confirmPassword = confirmPasswordInput.value.trim();

            // Validate employee number
            if (!employeeNumber) {
                showError('employee', 'Employee number is required');
                isValid = false;
            } else if (!validateEmployeeNumberFormat(employeeNumber)) {
                showError('employee', 'Employee number must be in format XX-XXXXX (e.g., 22-06554)');
                isValid = false;
            } else {
                document.getElementById('employee_success').style.display = 'block';
            }

            // Validate password
            if (!password) {
                showError('password', 'Password is required');
                isValid = false;
            } else if (password.length < 6) {
                showError('password', 'Password must be at least 6 characters');
                isValid = false;
            }

            // Validate confirm password
            if (!confirmPassword) {
                showError('confirm', 'Please confirm your password');
                isValid = false;
            } else if (password !== confirmPassword) {
                showError('confirm', 'Passwords do not match');
                isValid = false;
            } else {
                document.getElementById('confirm_success').style.display = 'block';
            }

            return isValid;
        }

        function validateConfirmPassword() {
            const password = passwordInput.value.trim();
            const confirmPassword = confirmPasswordInput.value.trim();
            
            if (confirmPassword && password === confirmPassword) {
                document.getElementById('confirm_success').style.display = 'block';
                clearError('confirm');
            } else {
                document.getElementById('confirm_success').style.display = 'none';
            }
        }

        function showError(field, message) {
            const errorElement = document.getElementById(field + '-error');
            const inputElement = document.getElementById(field === 'employee' ? 'employee_no' : field === 'confirm' ? 'confirm_password' : 'new_password');
            
            errorElement.textContent = message;
            errorElement.style.display = 'block';
            inputElement.classList.add('error');
            
            if (field === 'employee') {
                document.getElementById('employee_success').style.display = 'none';
            } else if (field === 'confirm') {
                document.getElementById('confirm_success').style.display = 'none';
            }
        }

        function clearError(field) {
            const errorElement = document.getElementById(field + '-error');
            const inputElement = document.getElementById(field === 'employee' ? 'employee_no' : field === 'confirm' ? 'confirm_password' : 'new_password');
            
            errorElement.style.display = 'none';
            inputElement.classList.remove('error');
        }

        // Form submission
        forgotForm.addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
                return;
            }
            
            // Show loading state
            resetBtn.disabled = true;
            resetText.style.display = 'none';
            loading.style.display = 'flex';
        });
    </script>
</body>
</html> 