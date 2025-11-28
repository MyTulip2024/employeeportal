<?php
// Database setup script
$host = 'localhost';
$dbname = 'employee_managements';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to database successfully.<br>";
    
    // Create employees table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS employees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_no VARCHAR(10) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        department VARCHAR(50),
        position VARCHAR(50),
        hire_date DATE,
        profile_picture VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    echo "Employees table created/verified.<br>";
    
    // Create users table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_no VARCHAR(10) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_no) REFERENCES employees(employee_no)
    )";
    $conn->exec($sql);
    echo "Users table created/verified.<br>";
    
    // Create payroll_records table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS payroll_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_no VARCHAR(10) NOT NULL,
        employee_name VARCHAR(100) NOT NULL,
        department_name VARCHAR(50),
        basic_salary DECIMAL(10,2) DEFAULT 0.00,
        overtime_pay DECIMAL(10,2) DEFAULT 0.00,
        allowances DECIMAL(10,2) DEFAULT 0.00,
        sss DECIMAL(10,2) DEFAULT 0.00,
        pagibig DECIMAL(10,2) DEFAULT 0.00,
        philhealth DECIMAL(10,2) DEFAULT 0.00,
        gross_pay DECIMAL(10,2) DEFAULT 0.00,
        total_deductions DECIMAL(10,2) DEFAULT 0.00,
        net_salary DECIMAL(10,2) DEFAULT 0.00,
        date_issued DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_no) REFERENCES employees(employee_no)
    )";
    $conn->exec($sql);
    echo "Payroll records table created/verified.<br>";
    
    // Create attendance table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        date DATE NOT NULL,
        time_in TIME,
        time_out TIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES employees(id)
    )";
    $conn->exec($sql);
    echo "Attendance table created/verified.<br>";
    
    // Insert sample employee if none exist
    $stmt = $conn->prepare("SELECT COUNT(*) FROM employees");
    $stmt->execute();
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        // Insert sample employee
        $sql = "INSERT INTO employees (employee_no, name, email, department, position) 
                VALUES ('22-06554', 'John Doe', 'john.doe@company.com', 'IT', 'Software Developer')";
        $conn->exec($sql);
        echo "Sample employee created.<br>";
        
        // Get the employee ID for attendance records
        $stmt = $conn->prepare("SELECT id FROM employees WHERE employee_no = '22-06554'");
        $stmt->execute();
        $employee_id = $stmt->fetchColumn();
        
        // Insert sample user
        $hashed_password = password_hash('password123', PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (employee_no, password) VALUES ('22-06554', ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$hashed_password]);
        echo "Sample user created with password: password123<br>";
        
        // Insert sample payroll record
        $sql = "INSERT INTO payroll_records (employee_no, employee_name, department_name, basic_salary, 
                overtime_pay, allowances, sss, pagibig, philhealth, gross_pay, total_deductions, net_salary, date_issued) 
                VALUES ('22-06554', 'John Doe', 'IT', 25000.00, 5000.00, 2000.00, 1200.00, 100.00, 375.00, 32000.00, 1675.00, 30325.00, CURDATE())";
        $conn->exec($sql);
        echo "Sample payroll record created.<br>";
        
        // Insert sample attendance records for the current month
        $current_year = date('Y');
        $current_month_num = date('n');
        
        // Insert attendance records for the current month (assuming 22 working days)
        for ($day = 1; $day <= 22; $day++) {
            $date = sprintf('%04d-%02d-%02d', $current_year, $current_month_num, $day);
            $time_in = '08:00:00';
            $time_out = '17:00:00';
            
            $sql = "INSERT INTO attendance (employee_id, date, time_in, time_out) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$employee_id, $date, $time_in, $time_out]);
        }
        echo "Sample attendance records created.<br>";
    }
    
    echo "<br>Database setup completed successfully!<br>";
    echo "<a href='Login.php'>Go to Login</a>";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 