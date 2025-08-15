<?php
require_once 'includes/config.php';

// Require user to be logged in
requireLogin();

// Get user info
$user_id = $_SESSION['user_id'];

// Initialize variables
$goal_id = $title = $description = '';
$priority = 'medium';
$week_number = intval(date('W'));
$year = intval(date('Y'));
$errors = [];
$success_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $action = $_POST['action'];
    $goal_id = $_POST['goal_id'] ?? 0;
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $priority = in_array($_POST['priority'] ?? '', ['low','medium','high']) ? $_POST['priority'] : 'medium';
    $week_number = intval($_POST['week_number'] ?? date('W'));
    $year = intval($_POST['year'] ?? date('Y'));
    
    // Debug form data
    error_log("Weekly Goals - Adding new goal:");
    error_log("User ID: " . $user_id);
    error_log("Title: " . $title);
    error_log("Week Number: " . $week_number);
    error_log("Year: " . $year);
    
    // Validate form data
    if (empty($title)) {
        $errors[] = 'Goal title is required';
    }
    
    if (!in_array($priority, ['low', 'medium', 'high'])) {
        $priority = 'medium';
    }
    
    // If no errors, process the form
    if (empty($errors)) {
        if ($action === 'add') {
            // Add new goal
            $sql = "INSERT INTO weekly_goals (user_id, title, description, priority, week_number, year) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "isssii", $user_id, $title, $description, $priority, $week_number, $year);
            
            // Debug SQL parameters
            error_log("Adding goal - SQL parameters:");
            error_log("User ID: $user_id");
            error_log("Week: $week_number");
            error_log("Year: $year");
            
            if (mysqli_stmt_execute($stmt)) {
                error_log("Goal added successfully - ID: " . mysqli_insert_id($conn));
                $success_message = 'Goal added successfully';
                // Clear form data
                $title = '';
                $description = '';
                $priority = 'medium';
            } else {
                error_log("Error adding goal: " . mysqli_error($conn));
                $errors[] = 'Error adding goal: ' . mysqli_error($conn);
            }
        } elseif ($action === 'edit') {
            // Update existing goal
            $sql = "UPDATE weekly_goals SET title = ?, description = ?, priority = ?, week_number = ?, year = ? WHERE id = ? AND user_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssiiii", $title, $description, $priority, $week_number, $year, $goal_id, $user_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $success_message = 'Goal updated successfully';
            } else {
                $errors[] = 'Error updating goal: ' . mysqli_error($conn);
            }
        } elseif ($action === 'delete') {
            // Delete goal
            $sql = "DELETE FROM weekly_goals WHERE id = ? AND user_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ii", $goal_id, $user_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $success_message = 'Goal deleted successfully';
            } else {
                $errors[] = 'Error deleting goal: ' . mysqli_error($conn);
            }
        }
    }
}

// Check if editing a goal
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $goal_id = intval($_GET['id']);
    
    // Get goal data
    $sql = "SELECT * FROM weekly_goals WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $goal_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($goal = mysqli_fetch_assoc($result)) {
        $title = $goal['title'];
        $description = $goal['description'];
        $priority = $goal['priority'];
        $week_number = $goal['week_number'];
        $year = $goal['year'];
    } else {
        $errors[] = 'Goal not found or you do not have permission to edit it';
    }
}

// Get weeks for dropdown
$weeks = [];
for ($i = 1; $i <= 52; $i++) {
    $weeks[$i] = "Week " . $i;
}

// Get all goals for the current week by default
$current_week = intval($_GET['week'] ?? date('W'));
$current_year = intval($_GET['year'] ?? date('Y'));

$sql = "SELECT * FROM weekly_goals WHERE user_id = ? AND week_number = ? AND year = ? ORDER BY status ASC, priority DESC, created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iii", $user_id, $current_week, $current_year);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$goals = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weekly Goals - <?php echo SITE_NAME; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-ENjdO4Dr2bkBIFxQpeoA6DQD1K2kQ1Q1hZlK3Q9z1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
      <style>
  body {
    background: url('assets/img/2.webp') no-repeat center center fixed;
    background-size: cover;
  }
</style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="main-container">
        <div class="task-container">
            <div class="task-header">
                <h1><i class="fas fa-calendar-week"></i> Weekly Goals</h1>
                <?php if (!isset($_GET['action']) || $_GET['action'] !== 'add'): ?>
                    <a href="weekly-goals.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Goal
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
                <!-- Goal Form -->
                <div class="task-form-container">
                    <h2><?php echo $goal_id ? 'Edit Goal' : 'Add New Goal'; ?></h2>
                    
                    <form action="weekly-goals.php" method="POST" class="task-form needs-validation">
                        <input type="hidden" name="action" value="<?php echo $goal_id ? 'edit' : 'add'; ?>">
                        <?php if ($goal_id): ?>
                            <input type="hidden" name="goal_id" value="<?php echo $goal_id; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="title">Goal Title</label>
                            <input type="text" id="title" name="title" class="form-control" value="<?php echo $title; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description (Optional)</label>
                            <textarea id="description" name="description" class="form-control" rows="3"><?php echo $description; ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="week_number">Week</label>
                                <select id="week_number" name="week_number" class="form-control">
                                    <?php for ($i = 1; $i <= 52; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $week_number == $i ? 'selected' : ''; ?>>
                                            Week <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="year">Year</label>
                                <select id="year" name="year" class="form-control">
                                    <?php for ($i = date('Y') - 1; $i <= date('Y') + 1; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $year == $i ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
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
                                <?php echo $goal_id ? 'Update Goal' : 'Add Goal'; ?>
                            </button>
                            
                            <a href="weekly-goals.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <!-- Week Selector -->
                <div class="week-selector">
                    <form action="weekly-goals.php" method="GET" class="week-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="week">Week</label>
                                <select id="week" name="week" class="form-control" onchange="this.form.submit()">
                                    <?php for ($i = 1; $i <= 52; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $current_week == $i ? 'selected' : ''; ?>>
                                            Week <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="year">Year</label>
                                <select id="year" name="year" class="form-control" onchange="this.form.submit()">
                                    <?php for ($i = date('Y') - 1; $i <= date('Y') + 1; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $current_year == $i ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Goal List -->
                <div class="task-list-container">
                    <?php if (empty($goals)): ?>
                        <div class="no-tasks">
                            <p>You don't have any weekly goals for Week <?php echo $current_week; ?>, <?php echo $current_year; ?>.</p>
                            <a href="weekly-goals.php?action=add" class="btn btn-primary">Add Your First Goal</a>
                        </div>
                    <?php else: ?>
                        <div class="tasks-filter">
                            <button class="btn btn-sm active" data-filter="all">All</button>
                            <button class="btn btn-sm" data-filter="active">Active</button>
                            <button class="btn btn-sm" data-filter="completed">Completed</button>
                        </div>
                        
                        <ul class="tasks-list">
                            <?php foreach ($goals as $goal): ?>
                                <li class="task-item <?php echo $goal['status'] ? 'completed' : 'active'; ?>">
                                    <div class="task-item-content">
                                        <label class="checkbox-container">
                                            <input type="checkbox" class="task-checkbox" data-task-id="<?php echo $goal['id']; ?>" data-task-type="weekly" <?php echo $goal['status'] ? 'checked' : ''; ?>>
                                            <span class="checkmark"></span>
                                        </label>
                                        
                                        <div class="task-details">
                                            <h3 class="task-title"><?php echo htmlspecialchars($goal['title']); ?></h3>
                                            <?php if (!empty($goal['description'])): ?>
                                                <p class="task-description"><?php echo htmlspecialchars($goal['description']); ?></p>
                                            <?php endif; ?>
                                            <div class="task-meta">
                                                <span class="task-priority <?php echo $goal['priority']; ?>"><?php echo ucfirst($goal['priority']); ?></span>
                                                <span class="task-date">Week <?php echo $goal['week_number']; ?>, <?php echo $goal['year']; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="task-actions">
                                        <a href="weekly-goals.php?action=edit&id=<?php echo $goal['id']; ?>" class="btn-action btn-edit" title="Edit Goal">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <form action="weekly-goals.php" method="POST" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this goal?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="goal_id" value="<?php echo $goal['id']; ?>">
                                            <button type="submit" class="btn-action btn-delete" title="Delete Goal">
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
    <script src="assets/js/week-dates.js"></script>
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