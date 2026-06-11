<?php
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tabiri Weather System - Empowering Farmers</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">
            <i class="fas fa-cloud-sun"></i> Tabiri Weather
        </a>
        <ul class="navbar-nav">
            <li><a href="index.php" class="active">Home</a></li>
            <li><a href="#features">Features</a></li>
            <li><a href="#about">About</a></li>
            <?php if (isLoggedIn()): ?>
                <li><a href="user/dashboard.php">Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- Hero Section -->
    <section style="background: linear-gradient(rgba(46, 125, 50, 0.9), rgba(46, 125, 50, 0.9)), url('https://images.unsplash.com/photo-1500937386664-56d1dfef3854?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80'); background-size: cover; color: white; text-align: center; padding: 100px 20px;">
        <div class="container">
            <h1 style="font-size: 3rem; margin-bottom: 1rem;">Welcome to Tabiri Weather System</h1>
            <p style="font-size: 1.2rem; margin-bottom: 2rem;">Empowering Rongai farmers with accurate weather forecasts and tailored agricultural advice</p>
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-secondary" style="margin-right: 1rem;">Get Started</a>
                <a href="login.php" class="btn">Login</a>
            <?php else: ?>
                <a href="user/dashboard.php" class="btn">Go to Dashboard</a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="container">
        <h2 style="text-align: center; margin-bottom: 2rem; color: var(--primary-color);">Our Features</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
            <div class="card" style="text-align: center;">
                <i class="fas fa-cloud-sun-rain" style="font-size: 3rem; color: var(--primary-color); margin-bottom: 1rem;"></i>
                <h3>Real-Time Weather</h3>
                <p>Get accurate, up-to-date weather information for your location</p>
            </div>
            <div class="card" style="text-align: center;">
                <i class="fas fa-seedling" style="font-size: 3rem; color: var(--primary-color); margin-bottom: 1rem;"></i>
                <h3>Crop Advice</h3>
                <p>Receive tailored recommendations for your crops based on weather conditions</p>
            </div>
            <div class="card" style="text-align: center;">
                <i class="fas fa-horse" style="font-size: 3rem; color: var(--primary-color); margin-bottom: 1rem;"></i>
                <h3>Livestock Management</h3>
                <p>Get alerts and advice for protecting your livestock</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 Tabiri Weather System. All rights reserved.</p>
    </footer>
</body>
</html>