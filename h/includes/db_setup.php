<?php
require_once 'config.php';

// Create users table
$users_sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $users_sql)) {
    echo "Users table created successfully<br>";
} else {
    echo "Error creating users table: " . mysqli_error($conn) . "<br>";
}

// Create daily_tasks table
$daily_tasks_sql = "CREATE TABLE IF NOT EXISTS daily_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    priority VARCHAR(20) DEFAULT 'medium',
    status TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

if (mysqli_query($conn, $daily_tasks_sql)) {
    echo "Daily tasks table created successfully<br>";
} else {
    echo "Error creating daily tasks table: " . mysqli_error($conn) . "<br>";
}

// Create weekly_goals table
$weekly_goals_sql = "CREATE TABLE IF NOT EXISTS weekly_goals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    priority VARCHAR(20) DEFAULT 'medium',
    status TINYINT DEFAULT 0,
    week_number INT NOT NULL,
    year INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_user_week (user_id, week_number),
    INDEX idx_user_week_year (user_id, week_number, year)
)";

if (mysqli_query($conn, $weekly_goals_sql)) {
    echo "Weekly goals table created successfully<br>";
} else {
    echo "Error creating weekly goals table: " . mysqli_error($conn) . "<br>";
}

// Add some default weekly goals for testing if none exist
$check_goals = "SELECT COUNT(*) as count FROM weekly_goals";
$result = mysqli_query($conn, $check_goals);
$row = mysqli_fetch_assoc($result);

if ($row['count'] == 0) {
    $current_week = date('W');
    $current_year = date('Y');
    
    $default_goals = [
        ['Exercise 3 times this week', 'Stay healthy and active', 'high'],
        ['Read for 30 minutes daily', 'Improve knowledge and focus', 'medium'],
        ['Complete project milestone', 'Make progress on main project', 'high']
    ];
    
    $insert_goal_sql = "INSERT INTO weekly_goals (user_id, title, description, priority, week_number, year) VALUES (?, ?, ?, ?, ?, ?)";
    $insert_stmt = mysqli_prepare($conn, $insert_goal_sql);
    
    foreach ($default_goals as $goal) {
        mysqli_stmt_bind_param($insert_stmt, "isssii", $user_id, $goal[0], $goal[1], $goal[2], $current_week, $current_year);
        mysqli_stmt_execute($insert_stmt);
    }
    
    echo "Default weekly goals added successfully<br>";
}

// Create long_term_goals table
$long_term_goals_sql = "CREATE TABLE IF NOT EXISTS long_term_goals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    target_date DATE NOT NULL,
    progress INT DEFAULT 0,
    status VARCHAR(20) DEFAULT 'not_started',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

if (mysqli_query($conn, $long_term_goals_sql)) {
    echo "Long-term goals table created successfully<br>";
} else {
    echo "Error creating long-term goals table: " . mysqli_error($conn) . "<br>";
}

// Create habit_logs table
$habit_logs_sql = "CREATE TABLE IF NOT EXISTS habit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    task_id INT,
    task_type VARCHAR(20) NOT NULL,
    completed_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

if (mysqli_query($conn, $habit_logs_sql)) {
    echo "Habit logs table created successfully<br>";
} else {
    echo "Error creating habit logs table: " . mysqli_error($conn) . "<br>";
}

// Create daily_quotes table
$daily_quotes_sql = "CREATE TABLE IF NOT EXISTS daily_quotes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quote TEXT NOT NULL,
    author VARCHAR(100),
    category VARCHAR(50) DEFAULT 'motivation',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $daily_quotes_sql)) {
    echo "Daily quotes table created successfully<br>";
} else {
    echo "Error creating daily quotes table: " . mysqli_error($conn) . "<br>";
}

// Insert some default motivational quotes
$quotes = [
    ["Success is not final, failure is not fatal: it is the courage to continue that counts.", "Winston Churchill"],
    ["The only way to do great work is to love what you do.", "Steve Jobs"],
    ["Believe you can and you're halfway there.", "Theodore Roosevelt"],
    ["Your time is limited, don't waste it living someone else's life.", "Steve Jobs"],
    ["Everything you've ever wanted is on the other side of fear.", "George Addair"],
    ["Success is walking from failure to failure with no loss of enthusiasm.", "Winston Churchill"],
    ["The future depends on what you do today.", "Mahatma Gandhi"],
    ["Don't watch the clock; do what it does. Keep going.", "Sam Levenson"],
    ["The only limit to our realization of tomorrow will be our doubts of today.", "Franklin D. Roosevelt"],
    ["The way to get started is to quit talking and begin doing.", "Walt Disney"]
];

$insert_quote_sql = "INSERT IGNORE INTO daily_quotes (quote, author) VALUES (?, ?)";
$insert_stmt = mysqli_prepare($conn, $insert_quote_sql);

foreach ($quotes as $quote) {
    mysqli_stmt_bind_param($insert_stmt, "ss", $quote[0], $quote[1]);
    mysqli_stmt_execute($insert_stmt);
}

echo "<p>Database setup completed. <a href='../index.php'>Return to homepage</a></p>";
?> 