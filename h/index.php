<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HabitHub | Track Your Success</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-ENjdO4Dr2bkBIFxQpeoA6DQD1K2kQ1Q1hZlK3Q9z1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    .welcome-section .btn {
    padding: 0.75rem 2rem;
    font-size: 1.1rem;
    background-color: var(--white-color);
    color: #ffffff;
}
.btn-primary {
    background: linear-gradient(181deg, #1e34b9, #dde3eb);
}
  body {
    background: url('assets/img/2.webp') no-repeat center center fixed;
    background-size: cover;
  }
</style>
</head>

<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="main-container">
        <div class="dashboard">
            <section class="welcome-section">
                <h1>Welcome to HabitHub</h1>
                <p>Your personal habit tracking solution for building a better you.</p>
                <a href="login.php" class="btn btn-primary">Get Started</a>
            </section>
            
            <section class="features">
                <div class="feature-card">
                    <i class="fas fa-list-check"></i>
                    <h3>Daily Tasks</h3>
                    <p>Track your daily habits and build consistency</p>
                </div>
                
                <div class="feature-card">
                    <i class="fas fa-calendar-week"></i>
                    <h3>Weekly Goals</h3>
                    <p>Set and achieve your weekly targets</p>
                </div>
                
                <div class="feature-card">
                    <i class="fas fa-mountain"></i>
                    <h3>Long-term Goals</h3>
                    <p>Never lose sight of what matters most</p>
                </div>
            </section>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="assets/js/script.js"></script>
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-qQ1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q1Q" crossorigin="anonymous"></script>
</body>
</html> 