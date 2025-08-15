<?php
require_once 'includes/config.php';

// Require user to be logged in
requireLogin();

// Get user info
$user_id = $_SESSION['user_id'];

// Initialize variables
$task_id = 0;
$title = '';
$description = '';
$priority = 'medium';
$errors = [];
$success_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $action = sanitize($_POST['action']);
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $priority = sanitize($_POST['priority']);
    
    // Validate form data
    if (empty($title)) {
        $errors[] = 'Task title is required';
    }
    
    if (!in_array($priority, ['low', 'medium', 'high'])) {
        $priority = 'medium';
    }
    
    // If no errors, process the form
    if (empty($errors)) {
        if ($action === 'add') {
            // Add new task
            $sql = "INSERT INTO daily_tasks (user_id, title, description, priority) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "isss", $user_id, $title, $description, $priority);
            
            if (mysqli_stmt_execute($stmt)) {
                $success_message = 'Task added successfully';
                // Clear form data
                $title = '';
                $description = '';
                $priority = 'medium';
            } else {
                $errors[] = 'Error adding task: ' . mysqli_error($conn);
            }
        } elseif ($action === 'edit') {
            // Update existing task
            $task_id = intval($_POST['task_id']);
            
            // Check if task belongs to user
            $check_sql = "SELECT id FROM daily_tasks WHERE id = ? AND user_id = ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, "ii", $task_id, $user_id);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);
            
            if (mysqli_num_rows($check_result) > 0) {
                // Update task
                $sql = "UPDATE daily_tasks SET title = ?, description = ?, priority = ? WHERE id = ? AND user_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "sssii", $title, $description, $priority, $task_id, $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = 'Task updated successfully';
                } else {
                    $errors[] = 'Error updating task: ' . mysqli_error($conn);
                }
            } else {
                $errors[] = 'Task not found or you do not have permission to edit it';
            }
        } elseif ($action === 'delete') {
            // Delete task
            $task_id = intval($_POST['task_id']);
            
            // Check if task belongs to user
            $check_sql = "SELECT id FROM daily_tasks WHERE id = ? AND user_id = ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, "ii", $task_id, $user_id);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);
            
            if (mysqli_num_rows($check_result) > 0) {
                // Delete task
                $sql = "DELETE FROM daily_tasks WHERE id = ? AND user_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ii", $task_id, $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = 'Task deleted successfully';
                } else {
                    $errors[] = 'Error deleting task: ' . mysqli_error($conn);
                }
            } else {
                $errors[] = 'Task not found or you do not have permission to delete it';
            }
        }
    }
}

// Check if editing a task
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $task_id = intval($_GET['id']);
    
    // Get task data
    $sql = "SELECT * FROM daily_tasks WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $task_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($task = mysqli_fetch_assoc($result)) {
        $title = $task['title'];
        $description = $task['description'];
        $priority = $task['priority'];
    } else {
        $errors[] = 'Task not found or you do not have permission to edit it';
    }
}

// Get all tasks
$sql = "SELECT * FROM daily_tasks WHERE user_id = ? ORDER BY status ASC, priority DESC, created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$tasks = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Tasks - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
      <style>
  body {
    background: url('assets/img/2.webp') no-repeat center center fixed;
    background-size: cover;
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="main-container">
        <div class="task-container">
            <div class="task-header">
                <h1><i class="fas fa-list-check"></i> Daily Tasks</h1>
                <?php if (!isset($_GET['action']) || $_GET['action'] !== 'add'): ?>
                    <a href="daily-tasks.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Task
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['action']) && ($_GET['action'] === 'add' || $_GET['action'] === 'edit')): ?>
                <!-- Task Form -->
                <div class="task-form-container">
                    <h2><?php echo $task_id ? 'Edit Task' : 'Add New Task'; ?></h2>
                    
                    <form action="daily-tasks.php" method="POST" class="task-form needs-validation">
                        <input type="hidden" name="action" value="<?php echo $task_id ? 'edit' : 'add'; ?>">
                        <?php if ($task_id): ?>
                            <input type="hidden" name="task_id" value="<?php echo $task_id; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="title">Task Title</label>
                            <input type="text" id="title" name="title" class="form-control" value="<?php echo $title; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description (Optional)</label>
                            <textarea id="description" name="description" class="form-control" rows="3"><?php echo $description; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Priority</label>
                            <div class="priority-selector">
                                <label class="priority-option">
                                    <input type="radio" name="priority" value="low" <?php echo $priority === 'low' ? 'checked' : ''; ?>>
                                    <span class="priority-label low">Low</span>
                                </label>
                                
                                <label class="priority-option">
                                    <input type="radio" name="priority" value="medium" <?php echo $priority === 'medium' ? 'checked' : ''; ?>>
                                    <span class="priority-label medium">Medium</span>
                                </label>
                                
                                <label class="priority-option">
                                    <input type="radio" name="priority" value="high" <?php echo $priority === 'high' ? 'checked' : ''; ?>>
                                    <span class="priority-label high">High</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $task_id ? 'Update Task' : 'Add Task'; ?>
                            </button>
                            
                            <a href="daily-tasks.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <!-- Task List -->
                <div class="task-list-container">
                    <?php if (empty($tasks)): ?>
                        <div class="no-tasks">
                            <p>You don't have any daily tasks yet.</p>
                            <a href="daily-tasks.php?action=add" class="btn btn-primary">Add Your First Task</a>
                        </div>
                    <?php else: ?>
                        <div class="tasks-filter">
                            <button class="btn btn-sm active" data-filter="all">All</button>
                            <button class="btn btn-sm" data-filter="active">Active</button>
                            <button class="btn btn-sm" data-filter="completed">Completed</button>
                        </div>
                        
                        <ul class="tasks-list">
                            <?php foreach ($tasks as $task): ?>
                                <li class="task-item <?php echo $task['status'] ? 'completed' : 'active'; ?>">
                                    <div class="task-item-content">
                                        <label class="checkbox-container">
                                            <input type="checkbox" class="task-checkbox" data-task-id="<?php echo $task['id']; ?>" <?php echo $task['status'] ? 'checked' : ''; ?>>
                                            <span class="checkmark"></span>
                                        </label>
                                        
                                        <div class="task-details">
                                            <h3 class="task-title"><?php echo htmlspecialchars($task['title']); ?></h3>
                                            <?php if (!empty($task['description'])): ?>
                                                <p class="task-description"><?php echo htmlspecialchars($task['description']); ?></p>
                                            <?php endif; ?>
                                            <div class="task-meta">
                                                <span class="task-priority <?php echo $task['priority']; ?>"><?php echo ucfirst($task['priority']); ?></span>
                                                <span class="task-date">Added: <?php echo date('M d, Y', strtotime($task['created_at'])); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="task-actions">
                                        <a href="daily-tasks.php?action=edit&id=<?php echo $task['id']; ?>" class="btn-action btn-edit" title="Edit Task">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <form action="daily-tasks.php" method="POST" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this task?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                            <button type="submit" class="btn-action btn-delete" title="Delete Task">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="assets/js/script.js"></script>
    <script>
        // Task filtering
        document.addEventListener('DOMContentLoaded', function() {
            const filterButtons = document.querySelectorAll('.tasks-filter button');
            const taskItems = document.querySelectorAll('.task-item');
            
            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remove active class from all buttons
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    
                    // Add active class to clicked button
                    this.classList.add('active');
                    
                    const filter = this.getAttribute('data-filter');
                    
                    // Show/hide tasks based on filter
                    taskItems.forEach(item => {
                        if (filter === 'all' || item.classList.contains(filter)) {
                            item.style.display = 'flex';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            });
        });
    </script>
</body>
</html> 