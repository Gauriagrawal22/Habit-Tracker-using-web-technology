<?php
require_once 'includes/config.php';

// Require user to be logged in
requireLogin();

// Get user info
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get daily tasks statistics
$daily_tasks_stats = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total, SUM(status = 1) as completed 
     FROM daily_tasks WHERE user_id = $user_id"));

// Get weekly goals statistics
$weekly_goals_stats = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total, SUM(status = 1) as completed 
     FROM weekly_goals WHERE user_id = $user_id"));

// Get long-term goals statistics
$long_term_goals_stats = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total, SUM(status = 'completed') as completed 
     FROM long_term_goals WHERE user_id = $user_id"));

// Ensure we have valid numbers for the chart
$daily_tasks_stats['total'] = intval($daily_tasks_stats['total']);
$daily_tasks_stats['completed'] = intval($daily_tasks_stats['completed']);

$weekly_goals_stats['total'] = intval($weekly_goals_stats['total']);
$weekly_goals_stats['completed'] = intval($weekly_goals_stats['completed']);

$long_term_goals_stats['total'] = intval($long_term_goals_stats['total']);
$long_term_goals_stats['completed'] = intval($long_term_goals_stats['completed']);

// Get daily tasks
$daily_tasks_sql = "SELECT * FROM daily_tasks WHERE user_id = ? ORDER BY priority DESC, created_at DESC LIMIT 5";
$daily_tasks_stmt = mysqli_prepare($conn, $daily_tasks_sql);
mysqli_stmt_bind_param($daily_tasks_stmt, "i", $user_id);
mysqli_stmt_execute($daily_tasks_stmt);
$daily_tasks_result = mysqli_stmt_get_result($daily_tasks_stmt);
$daily_tasks = mysqli_fetch_all($daily_tasks_result, MYSQLI_ASSOC);

// Get weekly goals
$current_week = intval(date('W'));
$current_year = intval(date('Y'));

// Debug current week and year
error_log("Dashboard - Loading weekly goals:");
error_log("User ID: " . $user_id);
error_log("Current Week: " . $current_week);
error_log("Current Year: " . $current_year);

// Get weekly goals with a more lenient query
$weekly_goals_sql = "SELECT * FROM weekly_goals 
    WHERE user_id = ? 
    AND week_number = ?
    ORDER BY created_at DESC 
    LIMIT 5";

$weekly_goals_stmt = mysqli_prepare($conn, $weekly_goals_sql);
mysqli_stmt_bind_param($weekly_goals_stmt, "ii", $user_id, $current_week);

// Debug SQL query
error_log("Weekly Goals SQL: " . $weekly_goals_sql);
error_log("Parameters - User ID: $user_id, Week: $current_week");

mysqli_stmt_execute($weekly_goals_stmt);
$weekly_goals_result = mysqli_stmt_get_result($weekly_goals_stmt);
$weekly_goals = mysqli_fetch_all($weekly_goals_result, MYSQLI_ASSOC);

// Debug results
error_log("Weekly Goals Found: " . count($weekly_goals));
foreach ($weekly_goals as $goal) {
    error_log("Goal Found - Title: " . $goal['title'] . 
              ", Week: " . $goal['week_number'] . 
              ", Year: " . $goal['year'] . 
              ", Status: " . $goal['status']);
}

// If no goals found for current week, try getting any recent goals
if (empty($weekly_goals)) {
    error_log("No goals found for current week, trying recent goals");
    
    $recent_goals_sql = "SELECT * FROM weekly_goals 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 5";
        
    $recent_goals_stmt = mysqli_prepare($conn, $recent_goals_sql);
    mysqli_stmt_bind_param($recent_goals_stmt, "i", $user_id);
    mysqli_stmt_execute($recent_goals_stmt);
    $weekly_goals_result = mysqli_stmt_get_result($recent_goals_stmt);
    $weekly_goals = mysqli_fetch_all($weekly_goals_result, MYSQLI_ASSOC);
    
    error_log("Recent Goals Found: " . count($weekly_goals));
}

// Get upcoming long-term goals
$long_term_goals_sql = "SELECT * FROM long_term_goals WHERE user_id = ? AND status != 'completed' ORDER BY target_date ASC LIMIT 3";
$long_term_goals_stmt = mysqli_prepare($conn, $long_term_goals_sql);
mysqli_stmt_bind_param($long_term_goals_stmt, "i", $user_id);
mysqli_stmt_execute($long_term_goals_stmt);
$long_term_goals_result = mysqli_stmt_get_result($long_term_goals_stmt);
$long_term_goals = mysqli_fetch_all($long_term_goals_result, MYSQLI_ASSOC);

// Calculate streak
$streak_sql = "SELECT DATEDIFF(MAX(completed_date), MIN(completed_date)) as days_diff, 
               COUNT(DISTINCT completed_date) as days_completed 
               FROM habit_logs 
               WHERE user_id = ? AND completed_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$streak_stmt = mysqli_prepare($conn, $streak_sql);
mysqli_stmt_bind_param($streak_stmt, "i", $user_id);
mysqli_stmt_execute($streak_stmt);
$streak_result = mysqli_stmt_get_result($streak_stmt);
$streak_data = mysqli_fetch_assoc($streak_result);

$streak = 0;
if ($streak_data && $streak_data['days_completed'] > 0) {
    $days_diff = $streak_data['days_diff'];
    $days_completed = $streak_data['days_completed'];
    
    // Perfect streak if every day has an entry
    if ($days_diff + 1 == $days_completed) {
        $streak = $days_completed;
    } else {
        // Count consecutive days from today backwards
        $streak_check_sql = "SELECT completed_date FROM habit_logs 
                           WHERE user_id = ? AND completed_date <= CURDATE() 
                           GROUP BY completed_date 
                           ORDER BY completed_date DESC";
        $streak_check_stmt = mysqli_prepare($conn, $streak_check_sql);
        mysqli_stmt_bind_param($streak_check_stmt, "i", $user_id);
        mysqli_stmt_execute($streak_check_stmt);
        $streak_check_result = mysqli_stmt_get_result($streak_check_stmt);
        
        $streak = 0;
        $last_date = date('Y-m-d');
        
        while ($row = mysqli_fetch_assoc($streak_check_result)) {
            $current_date = $row['completed_date'];
            $date_diff = (strtotime($last_date) - strtotime($current_date)) / (60 * 60 * 24);
            
            if ($date_diff <= 1) {
                $streak++;
                $last_date = $current_date;
            } else {
                break;
            }
        }
    }
}

// Get daily quote
$daily_quote = ['quote' => 'Start each day with a positive thought.', 'author' => 'Anonymous']; // Default quote
$quote_sql = "SELECT quote, author FROM daily_quotes ORDER BY RAND() LIMIT 1";
if ($quote_result = mysqli_query($conn, $quote_sql)) {
    if ($quote = mysqli_fetch_assoc($quote_result)) {
        $daily_quote = $quote;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-ENjdO4Dr2bkBIFxQpeoA6DQD1K2kQ1Q1hZlK3Q9z1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.2/main.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.2/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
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
        <div class="dashboard-container">
            <div class="welcome-banner">
                <div class="welcome-content">
                    <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
                    <p>Your current streak: <span class="streak-count"><?php echo $streak; ?> days</span></p>
                </div>
            </div>
            <div class="mcard"><section class="dashboard-card quote-card">
                    <div class="card-header">
                        <h2><i class="fas fa-quote-left"></i> Daily Motivation</h2>
                    </div>
                    
                    <div class="card-body">
                        <div class="quote-container">
                            <blockquote class="quote-text">
                                <?php echo htmlspecialchars($daily_quote['quote']); ?>
                            </blockquote>
                            <?php if (!empty($daily_quote['author'])): ?>
                                <cite class="quote-author">- <?php echo htmlspecialchars($daily_quote['author']); ?></cite>
                            <?php endif; ?>
                        </div>
                    </div>
                </section></div>
            
            <div class="dashboard-grid">
                <section class="dashboard-card daily-tasks-card">
                    <div class="card-header">
                        <h2><i class="fas fa-list-check"></i> Daily Tasks</h2>
                        <a href="daily-tasks.php" class="btn btn-sm">View All</a>
                    </div>
                    
                    <div class="card-body">
                        <?php if (empty($daily_tasks)): ?>
                            <p class="no-items">You have no daily tasks yet. <a href="daily-tasks.php?action=add">Add one now</a>.</p>
                        <?php else: ?>
                            <ul class="task-list">
                                <?php foreach ($daily_tasks as $task): ?>
                                    <li class="task-item <?php echo $task['status'] ? 'completed' : ''; ?>">
                                        <label class="checkbox-container">
                                            <input type="checkbox" class="task-checkbox" data-task-id="<?php echo $task['id']; ?>" <?php echo $task['status'] ? 'checked' : ''; ?>>
                                            <span class="checkmark"></span>
                                        </label>
                                        <span class="task-title"><?php echo htmlspecialchars($task['title']); ?></span>
                                        <span class="task-priority <?php echo $task['priority']; ?>"><?php echo ucfirst($task['priority']); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            
                            <a href="daily-tasks.php?action=add" class="btn btn-primary btn-add">
                                <i class="fas fa-plus"></i> Add Task
                            </a>
                        <?php endif; ?>
                    </div>
                </section>
                
                <section class="dashboard-card weekly-goals-card">
                    <div class="card-header">
                        <h2><i class="fas fa-calendar-week"></i> Weekly Goals</h2>
                        <a href="weekly-goals.php" class="btn btn-sm">View All</a>
                    </div>
                    
                    <div class="card-body">
                        <?php if (empty($weekly_goals)): ?>
                            <p class="no-items">You have no weekly goals yet. <a href="weekly-goals.php?action=add">Add one now</a>.</p>
                        <?php else: ?>
                            <ul class="goal-list">
                                <?php foreach ($weekly_goals as $goal): ?>
                                    <li class="goal-item <?php echo $goal['status'] ? 'completed' : ''; ?>">
                                        <label class="checkbox-container">
                                            <input type="checkbox" class="task-checkbox" data-task-id="<?php echo $goal['id']; ?>" data-task-type="weekly" <?php echo $goal['status'] ? 'checked' : ''; ?>>
                                            <span class="checkmark"></span>
                                        </label>
                                        <span class="goal-title"><?php echo htmlspecialchars($goal['title']); ?></span>
                                        <span class="goal-priority <?php echo $goal['priority']; ?>"><?php echo ucfirst($goal['priority']); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            
                            <a href="weekly-goals.php?action=add" class="btn btn-primary btn-add">
                                <i class="fas fa-plus"></i> Add Goal
                            </a>
                        <?php endif; ?>
                    </div>
                </section>
                
                <section class="dashboard-card long-term-goals-card">
                    <div class="card-header">
                        <h2><i class="fas fa-mountain"></i> Long-term Goals</h2>
                        <a href="long-term-goals.php" class="btn btn-sm">View All</a>
                    </div>
                    
                    <div class="card-body">
                        <?php if (empty($long_term_goals)): ?>
                            <p class="no-items">You have no long-term goals yet. <a href="long-term-goals.php?action=add">Add one now</a>.</p>
                        <?php else: ?>
                            <ul class="long-term-list">
                                <?php foreach ($long_term_goals as $goal): ?>
                                    <li class="long-term-item">
                                        <div class="goal-details">
                                            <h3><?php echo htmlspecialchars($goal['title']); ?></h3>
                                            <p class="goal-date">
                                                <i class="fas fa-calendar"></i>
                                                <?php echo date('M d, Y', strtotime($goal['target_date'])); ?>
                                            </p>
                                        </div>
                                        
                                        <div class="goal-progress">
                                            <div class="progress-bar">
                                                <div class="progress" style="width: <?php echo $goal['progress']; ?>%"></div>
                                            </div>
                                            <span class="progress-text"><?php echo $goal['progress']; ?>%</span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            
                            <a href="long-term-goals.php?action=add" class="btn btn-primary btn-add">
                                <i class="fas fa-plus"></i> Add Goal
                            </a>
                        <?php endif; ?>
                    </div>
                </section>
                
                <section class="dashboard-card progress-card">
                    <div class="card-header">
                        <h2><i class="fas fa-chart-pie"></i> Completion Status</h2>
                    </div>
                    
                    <div class="card-body">
                        <div class="chart-container" style="position: relative; height: 300px; width: 100%;">
                            <canvas id="habitProgressChart"></canvas>
                        </div>
                    </div>
                </section>
                
                <section class="dashboard-card calendar-card">
                    <div class="card-header">
                        <h2><i class="fas fa-calendar-alt"></i> Calendar</h2>
                    </div>
                    
                    <div class="card-body">
                        <div id="calendar"></div>
                    </div>
                </section>

    
            </div>
        </div>
          
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="assets/js/script.js"></script>
    <script src="assets/js/goal-chart.js"></script>
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-qQ1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q" crossorigin="anonymous"></script>
    <style>
        .mcard{
               width: 1167px;
    display: flex
;
    justify-content: space-evenly;
    margin: 10px auto;
    margin-top: 15px;
    margin-bottom: 30px;
    flex-direction: column;
        }
        .quote-card {
            background: linear-gradient(135deg, #6B8DD6 0%, #8E37D7 100%);
            color: white;
        }

        .quote-card .card-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
                padding: 1rem 1.5rem;
    background-color: var(--light-color);
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    display: flex
;
    justify-content: center;
    align-items: center;
        }

        .quote-card .card-header h2 {
            color: black;
        }

        .quote-container {
            padding: 1.5rem;
            text-align: center;
        }

        .quote-text {
            font-size: 1.7rem;
            line-height: 1.6;
            margin-bottom: 1rem;
            font-style: italic;
            position: relative;
            padding: 0 1rem;
        }

        .quote-text::before,
        .quote-text::after {
            content: '"';
            font-size: 1.5em;
            line-height: 0;
            position: relative;
        }

        .quote-author {
            display: block;
            font-size: 1.6rem;
            margin-top: 1rem;
            opacity: 0.9;
        }

        /* Update grid layout to accommodate the new card */
        .dashboard-grid {
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        @media (min-width: 1200px) {
            .calendar-card,
            .quote-card {
                grid-column: span 1;
            }
        }
    </style>
    <script>
        // Initialize the completion chart with the statistics
        document.addEventListener('DOMContentLoaded', function() {
            // Debug log to check if data is being passed correctly
            console.log('Initializing chart with data:', {
                daily: <?php echo json_encode($daily_tasks_stats); ?>,
                weekly: <?php echo json_encode($weekly_goals_stats); ?>,
                longTerm: <?php echo json_encode($long_term_goals_stats); ?>
            });
            
            try {
                const chart = initGoalChart(
                    <?php echo json_encode($daily_tasks_stats); ?>,
                    <?php echo json_encode($weekly_goals_stats); ?>,
                    <?php echo json_encode($long_term_goals_stats); ?>
                );
                console.log('Chart initialized successfully');
            } catch (error) {
                console.error('Error initializing chart:', error);
            }
        });
    </script>
</body>
</html> 