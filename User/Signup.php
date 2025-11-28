<?php
// Database configuration
$host = 'localhost';
$dbname = 'employee_managements';
$username = 'root';
$password = '';

// Create connection
$conn = new mysqli($host, $username, $password, $dbname); // Changed $servername to $host

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
// Initialize variables
$employee_number = $password = $confirm_password = "";
$employee_error = $password_error = $confirm_error = "";
$signup_success = false;

// Process form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate employee number
    if (empty(trim($_POST["employee_number"]))) {
        $employee_error = "Employee number is required";
    } elseif (strlen(trim($_POST["employee_number"])) < 3) {
        $employee_error = "Employee number must be at least 3 digits";
    } else {
        $employee_number = trim($_POST["employee_number"]);
        
        // Check if employee exists in admin database
        $sql = "SELECT employee_no FROM employees WHERE employee_no = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_employee);
            $param_employee = $employee_number;
            
            if ($stmt->execute()) {
                $stmt->store_result();
                
                if ($stmt->num_rows == 0) {
                    $employee_error = "Employee number not found in our records";
                }
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            $stmt->close();
        }
    }
    
    // Validate password
    if (empty(trim($_POST["password"]))) {
        $password_error = "Please enter a password";     
    } elseif (strlen(trim($_POST["password"])) < 6) {
        $password_error = "Password must have at least 6 characters";
    } else {
        $password = trim($_POST["password"]);
    }
    
    // Validate confirm password
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_error = "Please confirm password";     
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_error) && ($password != $confirm_password)) {
            $confirm_error = "Passwords did not match";
        }
    }
    
    // Check input errors before inserting in database
    if (empty($employee_error) && empty($password_error) && empty($confirm_error)) {
        // Check if employee already has an account
        $sql = "SELECT id FROM users WHERE employee_no = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_employee);
            $param_employee = $employee_number;
            
            if ($stmt->execute()) {
                $stmt->store_result();
                
                if ($stmt->num_rows == 1) {
                    $employee_error = "This employee already has an account";
                } else {
                    // Insert new user
                    $sql = "INSERT INTO users (employee_no, password) VALUES (?, ?)";
                    if ($stmt = $conn->prepare($sql)) {
                        $stmt->bind_param("ss", $param_employee, $param_password);
                        
                        $param_employee = $employee_number;
                        $param_password = password_hash($password, PASSWORD_DEFAULT); // Creates a password hash
                        
                        if ($stmt->execute()) {
                            // Redirect to login page
                            header("location: Login.php");
                            exit();
                        } else {
                            echo "Something went wrong. Please try again later.";
                        }
                        $stmt->close();
                    }
                }
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
        }
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yazaki Torres Payslip Sign Up</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .signup-container {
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

        .signup-form {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
            padding: 28px 22px;
            width: 95%;
            margin: 0 auto;
            position: relative;
        }

        .logo-section {
            text-align: center;
            margin-bottom: 28px;
        }

        .company-logo {
            width: 190px;
            height: auto;
            margin: 0 auto 13px;
            max-width: 100%;
            display: block;
        }

        .payslip-title {
            font-size: 23px;
            font-weight: bold;
            color: #f10b1e;
            letter-spacing: 1.2px;
            margin-bottom: 7px;
        }

        .subtitle {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 7px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 11px;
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
            border-radius: 11px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
            -webkit-appearance: none;
            appearance: none;
            height: 46px;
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
            font-size: 12px;
            margin-top: 6px;
            font-weight: 500;
            <?php if(empty($employee_error) && empty($password_error) && empty($confirm_error)) { ?>display: none;<?php } ?>
        }

        .password-toggle {
            position: absolute;
            right: 7px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #9ca3af;
            padding: 7px;
            border-radius: 7px;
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

        .success-icon {
            position: absolute;
            right: 40px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: #10b981;
            display: none;
        }

        .signup-button {
            width: 100%;
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: white;
            font-weight: 700;
            padding: 15px;
            border: none;
            border-radius: 11px;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 9px 22px -5px rgba(30, 64, 175, 0.3);
            position: relative;
            overflow: hidden;
            height: 48px;
        }

        .signup-button:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
            box-shadow: 0 20px 35px -5px rgba(30, 64, 175, 0.4);
            transform: translateY(-3px);
        }

        .signup-button:active {
            transform: translateY(-1px);
        }

        .signup-button:disabled {
            background: #93c5fd;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .divider {
            position: relative;
            margin: 26px 0;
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
            padding: 0 19px;
            color: #6b7280;
            font-weight: 600;
            font-size: 12px;
        }

        .login-link {
            display: block;
            text-align: center;
            color: #64748b;
            font-size: 12px;
            font-weight: 500;
            margin-top: 22px;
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
            margin-top: 22px;
            font-size: 10px;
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
            .signup-container {
                width: 100%;
                max-width: 100vw;
                min-height: 100vh;
                height: auto;
                border-radius: 0;
                padding: 0.5rem;
            }
            
            .signup-form {
                padding: 25px 20px;
                width: 100%;
                margin: 0;
            }
            
            .company-logo {
                width: 200px;
            }
            
            .payslip-title {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <div class="signup-form">
            <!-- Logo Section -->
            <div class="logo-section">
                <img src="YAZAKI-TORRES-LOGO.webp" alt="Yazaki Torres Logo" class="company-logo">
                <h1 class="payslip-title">SIGN UP</h1>
            </div>

            <!-- Signup Form -->
            <form id="signup-form" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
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
                            placeholder="Enter employee number (e.g., 22-06554)" 
                            class="textbox1 <?php echo (!empty($employee_error)) ? 'error' : ''; ?>" 
                            value="<?php echo $employee_number; ?>"
                            pattern="[0-9]{2}-[0-9]{5}"
                            required
                        >
                        <svg class="success-icon" id="employee_success" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="<?php echo (empty($employee_error) && !empty($employee_number)) ? 'display:block;' : 'display:none;'; ?>">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div id="employee-error" class="error-message" style="<?php echo (empty($employee_error)) ? 'display:none;' : ''; ?>"><?php echo $employee_error; ?></div>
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
                            class="textbox2 <?php echo (!empty($password_error)) ? 'error' : ''; ?>" 
                            required
                        >
                        <button type="button" class="password-toggle" id="password-toggle">
                            <svg id="password-eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <div id="password-error" class="error-message" style="<?php echo (empty($password_error)) ? 'display:none;' : ''; ?>"><?php echo $password_error; ?></div>
                </div>

                <!-- Confirm Password Input -->
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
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
                            placeholder="Confirm password" 
                            class="textbox2 <?php echo (!empty($confirm_error)) ? 'error' : ''; ?>" 
                            required
                        >
                        <button type="button" class="password-toggle" id="confirm-password-toggle">
                            <svg id="confirm-password-eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                        <svg class="success-icon" id="confirm_success" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="<?php echo (empty($confirm_error) && !empty($confirm_password) && ($password === $confirm_password) ? 'display:block;' : 'display:none;'); ?>">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div id="confirm-error" class="error-message" style="<?php echo (empty($confirm_error)) ? 'display:none;' : ''; ?>"><?php echo $confirm_error; ?></div>
                </div>

                <!-- Sign Up Button -->
                <button type="submit" class="signup-button" id="signup-btn">
                    <span id="signup-text">Sign Up</span>
                    <div class="loading" id="loading">
                        <div class="spinner"></div>
                        Creating Account...
                    </div>
                </button>
            </form>

            <!-- Divider -->
            <div class="divider">
                <span class="divider-text">or</span>
            </div>

            <!-- Login Link -->
            <div class="login-link">
                Already have an account? <a href="Login.php">Login</a>
            </div>
        </div>
    </div>

<script>
    // Form elements
    const signupForm = document.getElementById('signup-form');
    const employeeInput = document.getElementById('employee_number');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const signupBtn = document.getElementById('signup-btn');
    const signupText = document.getElementById('signup-text');
    const loading = document.getElementById('loading');
    const passwordToggle = document.getElementById('password-toggle');
    const confirmPasswordToggle = document.getElementById('confirm-password-toggle');
    const passwordEyeIcon = document.getElementById('password-eye-icon');
    const confirmPasswordEyeIcon = document.getElementById('confirm-password-eye-icon');

    // Employee number input validation for format XX-XXXXX
    employeeInput.addEventListener('blur', function(e) {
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
        
        // Update the value
        e.target.value = value;
        
        // Clear error styling when user types
        if (e.target.classList.contains('error')) {
            e.target.classList.remove('error');
            clearError('employee');
        }
        
        // Show success icon if valid format
        if (validateEmployeeNumberFormat(value)) {
            document.getElementById('employee_success').style.display = 'block';
        } else {
            document.getElementById('employee_success').style.display = 'none';
        }
    });

    // Also handle input for real-time feedback but don't format aggressively
    employeeInput.addEventListener('input', function(e) {
        // Clear error styling when user types
        if (e.target.classList.contains('error')) {
            e.target.classList.remove('error');
            clearError('employee');
        }
        
        // Show success icon if valid format
        if (validateEmployeeNumberFormat(e.target.value)) {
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
        // Clear error styling when user types
        if (this.classList.contains('error')) {
            this.classList.remove('error');
            clearError('password');
        }
        validateConfirmPassword();
    });

    confirmPasswordInput.addEventListener('input', function() {
        // Clear error styling when user types
        if (this.classList.contains('error')) {
            this.classList.remove('error');
            clearError('confirm');
        }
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

    passwordToggle.addEventListener('click', () => togglePasswordVisibility('password', 'password-toggle', 'password-eye-icon'));
    confirmPasswordToggle.addEventListener('click', () => togglePasswordVisibility('confirm_password', 'confirm-password-toggle', 'confirm-password-eye-icon'));

    // Form validation - simplified to not block user input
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
        const inputElement = document.getElementById(field === 'employee' ? 'employee_number' : field === 'confirm' ? 'confirm_password' : 'password');
        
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
        const inputElement = document.getElementById(field === 'employee' ? 'employee_number' : field === 'confirm' ? 'confirm_password' : 'password');
        
        errorElement.style.display = 'none';
        inputElement.classList.remove('error');
    }

    // Form submission - simplified to allow normal submission
    signupForm.addEventListener('submit', function(e) {
        // Always allow form submission, let PHP handle validation
        console.log('Form submitted!');
        
        // Show loading state
        signupBtn.disabled = true;
        signupText.style.display = 'none';
        loading.style.display = 'flex';
        
        // Let the form submit normally to PHP
    });
</script>
</body>
</html>