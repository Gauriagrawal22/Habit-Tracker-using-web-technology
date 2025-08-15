<?php
// Include config and functions (make sure path is correct)
require_once 'includes/config.php';

// Database connection
$conn = new mysqli("localhost", "root", "", "h");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get today's date in Y-m-d format
$today = date("Y-m-d");

// Fetch users with incomplete daily tasks (status = 0) created today
$sql = "SELECT u.email, dt.title 
        FROM users u
        JOIN daily_tasks dt ON u.id = dt.user_id
        WHERE dt.status = 0 AND DATE(dt.created_at) = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();

$emails = [];

while ($row = $result->fetch_assoc()) {
    $emails[$row['email']][] = $row['title'];
}

if (empty($emails)) {
    echo "No pending tasks found for today.<br>";
} else {
    echo "Found " . count($emails) . " users with pending tasks.<br>";
    // Send reminder emails
    foreach ($emails as $email => $tasks) {
        $taskList = implode(", ", $tasks);
        $subject = "⏰ Daily Habit Reminder - Pending Tasks";
        $message = $message = "🌟 Hey there!<br><br>You've got some tasks waiting for you today:<br>✅ " 
        . str_replace(", ", "<br>✅ ", $taskList) 
        . "<br><br>Keep the momentum going! You're doing great 💪🔥<br>Let's crush those habits and make today count! 🚀";

        if (sendMailPHPMailer($email, $subject, $message)) {
            echo "Reminder sent to $email<br>";
        } else {
            echo "Failed to send reminder to $email<br>";
        }
    }
}

$conn->close();
