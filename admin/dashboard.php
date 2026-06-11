<?php
require_once '../includes/functions.php';
requireLogin();

// Check if user is admin
if ($_SESSION['user_type'] != 'admin') {
    header("Location: ../user/dashboard.php");
    exit();
}

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_farmers = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type='farmer'")->fetch_assoc()['count'];
$total_alerts = $conn->query("SELECT COUNT(*) as count FROM alerts")->fetch_assoc()['count'];
$recent_weather = $conn->query("SELECT * FROM weather_data ORDER BY timestamp DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Tabiri Weather System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <a href="../index.php" class="navbar-brand">
            <i class="fas fa-cloud-sun"></i> Tabiri Weather (Admin)
        </a>
        <ul class="navbar-nav">
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <li><a href="manage_users.php">Manage Users</a></li>
            <li><a href="reports.php">Reports</a></li>
            <li><a href="../logout.php">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <h2>Admin Dashboard</h2>
        
        <!-- Statistics Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin: 2rem 0;">
            <div class="weather-card" style="text-align: center;">
                <i class="fas fa-users" style="font-size: 2rem; color: var(--primary-color);"></i>
                <h3><?php echo $total_users; ?></h3>
                <p>Total Users</p>
            </div>
            <div class="weather-card" style="text-align: center;">
                <i class="fas fa-seedling" style="font-size: 2rem; color: var(--primary-color);"></i>
                <h3><?php echo $total_farmers; ?></h3>
                <p>Registered Farmers</p>
            </div>
            <div class="weather-card" style="text-align: center;">
                <i class="fas fa-bell" style="font-size: 2rem; color: var(--accent-color);"></i>
                <h3><?php echo $total_alerts; ?></h3>
                <p>Total Alerts</p>
            </div>
        </div>

        <!-- Recent Weather Data -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-cloud-sun"></i> Recent Weather Data
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Location</th>
                            <th>Temperature</th>
                            <th>Humidity</th>
                            <th>Wind Speed</th>
                            <th>Conditions</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($weather = $recent_weather->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($weather['location']); ?></td>
                                <td><?php echo $weather['temperature']; ?>°C</td>
                                <td><?php echo $weather['humidity']; ?>%</td>
                                <td><?php echo $weather['wind_speed']; ?> m/s</td>
                                <td><?php echo $weather['weather_description']; ?></td>
                                <td><?php echo date('d M H:i', strtotime($weather['timestamp'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>