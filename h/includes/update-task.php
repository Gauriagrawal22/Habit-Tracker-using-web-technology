<?php
require_once 'config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get user ID
$user_id = $_SESSION['user_id'];

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get task data
$task_id = isset($_POST['task_id']) ? intval($_POST['task_id']) : 0;
$status = isset($_POST['status']) ? intval($_POST['status']) : 0;
$task_type = isset($_POST['task_type']) ? sanitize($_POST['task_type']) : 'daily';

// Validate task ID
if ($task_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid task ID']);
    exit;
}

// Update task status based on type
switch ($task_type) {
    case 'weekly':
        $table = 'weekly_goals';
        break;
    case 'long_term':
        $table = 'long_term_goals';
        break;
    case 'daily':
    default:
        $table = 'daily_tasks';
        break;
}

// Check if task belongs to the user
$check_sql = "SELECT id FROM $table WHERE id = ? AND user_id = ?";
$check_stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "ii", $task_id, $user_id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) == 0) {
    echo json_encode(['success' => false, 'message' => 'Task not found or unauthorized']);
    exit;
}

// Update task status
$update_sql = "UPDATE $table SET status = ? WHERE id = ? AND user_id = ?";
$update_stmt = mysqli_prepare($conn, $update_sql);
mysqli_stmt_bind_param($update_stmt, "iii", $status, $task_id, $user_id);

if (mysqli_stmt_execute($update_stmt)) {
    // If task is completed, log it
    if ($status == 1) {
        $log_sql = "INSERT INTO habit_logs (user_id, task_id, task_type, completed_date) VALUES (?, ?, ?, CURDATE())";
        $log_stmt = mysqli_prepare($conn, $log_sql);
        
        // Determine task type for logging
        $log_task_type = ($task_type == 'long_term') ? 'long_term' : (($task_type == 'weekly') ? 'weekly' : 'daily');
        
        mysqli_stmt_bind_param($log_stmt, "iis", $user_id, $task_id, $log_task_type);
        mysqli_stmt_execute($log_stmt);
    }
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating task: ' . mysqli_error($conn)]);
}
?> 