<?php
require_once 'includes/config.php';

// Require user to be logged in
requireLogin();

// Get user info
$user_id = $_SESSION['user_id'];

// Initialize variables
$goal_id = $title = $description = '';
$target_date = date('Y-m-d', strtotime('+1 month'));
$progress = 0;
$status = 'not_started';
$errors = [];
$success_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $goal_id = $_POST['goal_id'] ?? 0;
    if (in_array($action, ['add','edit'])) {
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $target_date = $_POST['target_date'] ?? date('Y-m-d', strtotime('+1 month'));
        $progress = intval($_POST['progress'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['not_started','in_progress','completed','abandoned']) ? $_POST['status'] : 'not_started';
        if ($action === 'add' && $title && $target_date) {
            $stmt = mysqli_prepare($conn, "INSERT INTO long_term_goals (user_id, title, description, target_date, progress, status) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isssis", $user_id, $title, $description, $target_date, $progress, $status);
            mysqli_stmt_execute($stmt) ? $success_message = 'Goal added successfully' : $errors[] = mysqli_error($conn);
        } elseif ($action === 'edit' && $goal_id) {
            $stmt = mysqli_prepare($conn, "UPDATE long_term_goals SET title=?, description=?, target_date=?, progress=?, status=? WHERE id=? AND user_id=?");
            mysqli_stmt_bind_param($stmt, "sssisii", $title, $description, $target_date, $progress, $status, $goal_id, $user_id);
            mysqli_stmt_execute($stmt) ? $success_message = 'Goal updated successfully' : $errors[] = mysqli_error($conn);
        }
    } elseif ($action === 'delete' && $goal_id) {
        $stmt = mysqli_prepare($conn, "DELETE FROM long_term_goals WHERE id=? AND user_id=?");
        mysqli_stmt_bind_param($stmt, "ii", $goal_id, $user_id);
        mysqli_stmt_execute($stmt) ? $success_message = 'Goal deleted successfully' : $errors[] = mysqli_error($conn);
    } elseif ($action === 'update_progress' && $goal_id) {
        $progress = intval($_POST['progress']);
        $stmt = mysqli_prepare($conn, "UPDATE long_term_goals SET progress=? WHERE id=? AND user_id=?");
        mysqli_stmt_bind_param($stmt, "iii", $progress, $goal_id, $user_id);
        mysqli_stmt_execute($stmt);
        if ($progress === 100) {
            $stmt2 = mysqli_prepare($conn, "UPDATE long_term_goals SET status='completed' WHERE id=? AND user_id=?");
            mysqli_stmt_bind_param($stmt2, "ii", $goal_id, $user_id);
            mysqli_stmt_execute($stmt2);
        }
        $success_message = 'Progress updated successfully';
    }
}

// Check if editing a goal
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit') {
    $goal_id = intval($_GET['id']);
    $stmt = mysqli_prepare($conn, "SELECT * FROM long_term_goals WHERE id=? AND user_id=?");
    mysqli_stmt_bind_param($stmt, "ii", $goal_id, $user_id);
    mysqli_stmt_execute($stmt);
    $goal = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($goal) extract($goal);
}

// Get all goals
$filter = $_GET['filter'] ?? 'all';

if ($filter === 'active') {
    $stmt = mysqli_prepare($conn, "SELECT * FROM long_term_goals WHERE user_id=? AND status!='completed' AND status!='abandoned' ORDER BY target_date ASC, created_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
} elseif ($filter === 'completed') {
    $stmt = mysqli_prepare($conn, "SELECT * FROM long_term_goals WHERE user_id=? AND status='completed' ORDER BY target_date DESC, created_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
} else {
    $stmt = mysqli_prepare($conn, "SELECT * FROM long_term_goals WHERE user_id=? ORDER BY FIELD(status, 'not_started', 'in_progress', 'completed', 'abandoned'), target_date ASC, created_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
}

mysqli_stmt_execute($stmt);
$goals = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Long-term Goals - <?php echo SITE_NAME; ?></title>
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
                <h1><i class="fas fa-mountain"></i> Long-term Goals</h1>
                <?php if (!isset($_GET['action']) || $_GET['action'] !== 'add'): ?>
                    <a href="long-term-goals.php?action=add" class="btn btn-primary">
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
                    
                    <form action="long-term-goals.php" method="POST" class="task-form needs-validation">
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
                                <label for="target_date">Target Date</label>
                                <input type="date" id="target_date" name="target_date" class="form-control" value="<?php echo $target_date; ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select id="status" name="status" class="form-control">
                                    <option value="not_started" <?php echo $status === 'not_started' ? 'selected' : ''; ?>>Not Started</option>
                                    <option value="in_progress" <?php echo $status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="abandoned" <?php echo $status === 'abandoned' ? 'selected' : ''; ?>>Abandoned</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="progress">Progress (<?php echo $progress; ?>%)</label>
                            <input type="range" id="progress" name="progress" class="form-control" min="0" max="100" step="5" value="<?php echo $progress; ?>">
                            <div class="progress-display">
                                <div class="progress-bar">
                                    <div class="progress" style="width: <?php echo $progress; ?>%"></div>
                                </div>
                                <span class="progress-value"><?php echo $progress; ?>%</span>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $goal_id ? 'Update Goal' : 'Add Goal'; ?>
                            </button>
                            
                            <a href="long-term-goals.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <!-- Goal List -->
                <div class="task-list-container">
                    <?php if (empty($goals)): ?>
                        <div class="no-tasks">
                            <p>You don't have any long-term goals yet.</p>
                            <a href="long-term-goals.php?action=add" class="btn btn-primary">Add Your First Goal</a>
                        </div>
                    <?php else: ?>
                        <div class="goals-filter">
                            <a href="long-term-goals.php?filter=all" class="btn btn-sm <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
                            <a href="long-term-goals.php?filter=active" class="btn btn-sm <?php echo $filter === 'active' ? 'active' : ''; ?>">Active</a>
                            <a href="long-term-goals.php?filter=completed" class="btn btn-sm <?php echo $filter === 'completed' ? 'active' : ''; ?>">Completed</a>
                        </div>
                        
                        <ul class="long-term-goals-list">
                            <?php foreach ($goals as $goal): ?>
                                <li class="longterm-item status-<?php echo $goal['status']; ?>">
                                    <div class="longterm-header">
                                        <h3 class="longterm-title"><?php echo htmlspecialchars($goal['title']); ?></h3>
                                        <div class="longterm-meta">
                                            <span class="longterm-status <?php echo $goal['status']; ?>">
                                                <?php 
                                                    switch($goal['status']) {
                                                        case 'not_started':
                                                            echo '<i class="fas fa-circle"></i> Not Started';
                                                            break;
                                                        case 'in_progress':
                                                            echo '<i class="fas fa-spinner"></i> In Progress';
                                                            break;
                                                        case 'completed':
                                                            echo '<i class="fas fa-check-circle"></i> Completed';
                                                            break;
                                                        case 'abandoned':
                                                            echo '<i class="fas fa-times-circle"></i> Abandoned';
                                                            break;
                                                    }
                                                ?>
                                            </span>
                                            <span class="longterm-date">
                                                <i class="fas fa-calendar"></i>
                                                <?php echo date('M d, Y', strtotime($goal['target_date'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($goal['description'])): ?>
                                        <p class="longterm-description"><?php echo htmlspecialchars($goal['description']); ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="longterm-progress">
                                        <div class="progress-bar">
                                            <div class="progress" style="width: <?php echo $goal['progress']; ?>%"></div>
                                        </div>
                                        <span class="progress-value"><?php echo $goal['progress']; ?>%</span>
                                    </div>
                                    
                                    <?php if ($goal['status'] !== 'completed' && $goal['status'] !== 'abandoned'): ?>
                                        <form action="long-term-goals.php" method="POST" class="update-progress-form">
                                            <input type="hidden" name="action" value="update_progress">
                                            <input type="hidden" name="goal_id" value="<?php echo $goal['id']; ?>">
                                            
                                            <div class="form-group update-progress-group">
                                                <input type="range" name="progress" class="progress-slider" min="0" max="100" step="5" value="<?php echo $goal['progress']; ?>">
                                                <button type="submit" class="btn btn-sm btn-primary">Update Progress</button>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <div class="longterm-actions">
                                        <a href="long-term-goals.php?action=edit&id=<?php echo $goal['id']; ?>" class="btn-action btn-edit" title="Edit Goal">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <form action="long-term-goals.php" method="POST" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this goal?');">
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
    <script>
        // Progress slider functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Form progress slider
            const progressSlider = document.getElementById('progress');
            const progressDisplay = document.querySelector('.progress-display .progress');
            const progressValue = document.querySelector('.progress-value');
            
            if (progressSlider) {
                progressSlider.addEventListener('input', function() {
                    const value = this.value;
                    progressDisplay.style.width = value + '%';
                    progressValue.textContent = value + '%';
                });
            }
            
            // Update progress sliders
            const updateProgressSliders = document.querySelectorAll('.progress-slider');
            
            updateProgressSliders.forEach(slider => {
                slider.addEventListener('input', function() {
                    const value = this.value;
                    const progressBar = this.closest('.longterm-item').querySelector('.longterm-progress .progress');
                    const progressValue = this.closest('.longterm-item').querySelector('.longterm-progress .progress-value');
                    
                    progressBar.style.width = value + '%';
                    progressValue.textContent = value + '%';
                });
            });
        });
    </script>
</body>
</html> 