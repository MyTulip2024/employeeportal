<?php
header('Content-Type: application/json');
if (!isset($_GET['employee_number'])) {
    echo json_encode(['notifications' => [], 'unread_count' => 0]);
    exit;
}
$employee_number = $_GET['employee_number'];
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "employee_managements";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['notifications' => [], 'unread_count' => 0]);
    exit;
}
$notifications = [];
$unread_count = 0;
$stmt = $conn->prepare("SELECT week_period, created_at FROM payroll_records WHERE employee_no = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("s", $employee_number);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $notifications[] = [
        'message' => 'Your payslip for ' . htmlspecialchars($row['week_period']) . ' is now available for download.',
        'time' => date('M d, Y', strtotime($row['created_at'])),
        'type' => 'info',
        'unread' => true
    ];
    $unread_count++;
}
echo json_encode(['notifications' => $notifications, 'unread_count' => $unread_count]);
?> 