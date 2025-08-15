<?php
// DB connection
$conn = new mysqli("localhost", "root", "", "habit");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get users with incomplete tasks
$date = date("Y-m-d");
$sql = "SELECT users.email, tasks.task_name FROM users 
        JOIN tasks ON users.id = tasks.user_id 
        WHERE tasks.status = 'incomplete' AND tasks.date = '$date'";

$result = $conn->query($sql);
$emails = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $emails[$row['email']][] = $row['task_name'];
    }
}

// Send email
foreach ($emails as $email => $tasks) {
    $taskList = implode(", ", $tasks);
    $subject = "Habit Tracker Reminder - Tasks Pending";
    $message = "Hello,\n\nYou have the following tasks incomplete for today:\n$taskList\n\nPlease complete them before bedtime!";
    $headers = "From: no-reply@yourdomain.com";

    mail($email, $subject, $message, $headers);
}

$conn->close();
?>
