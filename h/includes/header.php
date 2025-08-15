<?php
// Get current page filename
$current_page = basename($_SERVER['PHP_SELF']);

// Make sure SITE_NAME is defined with a fallback
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'HabitHub');
}

// Make sure isLoggedIn function exists
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        // Start session if not already started
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['user_id']);
    }
}
?>
<header class="main-header">
    <div class="container">
        <div class="logo">
            <a href="index.php">
                <i class="fas fa-check-circle"></i>
                <?php echo SITE_NAME; ?>
            </a>
        </div>
        
        <nav class="main-nav">
            <?php if (isLoggedIn()): ?>
                <ul class="nav-list">
                    <li class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                        <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    </li>
                    <li class="nav-item <?php echo $current_page == 'daily-tasks.php' ? 'active' : ''; ?>">
                        <a href="daily-tasks.php"><i class="fas fa-tasks"></i> Daily Tasks</a>
                    </li>
                    <li class="nav-item <?php echo $current_page == 'weekly-goals.php' ? 'active' : ''; ?>">
                        <a href="weekly-goals.php"><i class="fas fa-calendar-week"></i> Weekly Goals</a>
                    </li>
                    <li class="nav-item <?php echo $current_page == 'long-term-goals.php' ? 'active' : ''; ?>">
                        <a href="long-term-goals.php"><i class="fas fa-mountain"></i> Long-term Goals</a>
                    </li>
                </ul>
                
                <div class="user-menu">
                    <div class="user-menu-toggle">
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <ul class="user-menu-dropdown">
                        <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            <?php else: ?>
                <ul class="nav-list">
                    <li class="nav-item <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                        <a href="index.php">Home</a>
                    </li>
                    <li class="nav-item <?php echo $current_page == 'login.php' ? 'active' : ''; ?>">
                        <a href="login.php">Login</a>
                    </li>
                    <li class="nav-item <?php echo $current_page == 'register.php' ? 'active' : ''; ?>">
                        <a href="register.php">Register</a>
                    </li>
                </ul>
            <?php endif; ?>
        </nav>
        
        <button class="mobile-menu-toggle">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </button>
    </div>
</header> 