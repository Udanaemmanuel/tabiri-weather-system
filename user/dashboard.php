<?php
require_once '../includes/functions.php';
require_once '../includes/weather_api.php';
requireLogin();

$user = getUserById($_SESSION['user_id']);
$weatherAPI = new WeatherAPI();
$location = isset($_GET['location']) ? $_GET['location'] : ($user['location'] ?? 'Rongai');

// Get weather data
$weatherData = $weatherAPI->getWeatherData($location);

// Initialize advice variable
$advice = null;

// Get agricultural advice if weather data is available
if ($weatherData && !isset($weatherData['error'])) {
    $advice = $weatherAPI->getAgriculturalAdvice($weatherData);
    $weatherAPI->saveWeatherData($location, $weatherData);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Dashboard - Tabiri Weather System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <a href="../index.php" class="navbar-brand">
            <i class="fas fa-cloud-sun"></i> Tabiri Weather
        </a>
        <ul class="navbar-nav">
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <li><a href="profile.php">Profile</a></li>
            <li><a href="alerts.php">Alerts</a></li>
            <li><a href="../logout.php">Logout</a></li>
        </ul>
        <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
    </nav>

    <div class="container">
        <?php displayMessage(); ?>

        <!-- Location Search -->
        <div class="card">
            <form method="GET" action="" style="display: flex; gap: 1rem;">
                <input type="text" name="location" class="form-control" 
                       placeholder="Enter location (e.g., Rongai, Nairobi)" 
                       value="<?php echo htmlspecialchars($location); ?>"
                       style="flex: 1;">
                <button type="submit" class="btn">
                    <i class="fas fa-search"></i> Update Weather
                </button>
            </form>
        </div>

        <?php if (isset($weatherData['error'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> 
                Error fetching weather data: <?php echo $weatherData['error']; ?>
                <br><small>Please check your location or try again later.</small>
            </div>
        <?php else: ?>
            <!-- Weather Dashboard -->
            <div class="weather-dashboard">
                <!-- Current Weather Card -->
                <div class="weather-card">
                    <div class="weather-icon">
                        <?php
                        $weatherMain = strtolower($weatherData['weather'][0]['main']);
                        $icon = 'sun';
                        if (strpos($weatherMain, 'rain') !== false) $icon = 'cloud-rain';
                        elseif (strpos($weatherMain, 'cloud') !== false) $icon = 'cloud';
                        elseif (strpos($weatherMain, 'clear') !== false) $icon = 'sun';
                        elseif (strpos($weatherMain, 'wind') !== false) $icon = 'wind';
                        ?>
                        <i class="fas fa-<?php echo $icon; ?>"></i>
                    </div>
                    <h3><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($location); ?></h3>
                    <div class="temperature">
                        <?php echo round($weatherData['main']['temp']); ?>°C
                    </div>
                    <p style="color: var(--text-light); margin-bottom: 1rem;">
                        <?php echo ucfirst($weatherData['weather'][0]['description']); ?>
                    </p>
                    <div class="weather-detail">
                        <span><i class="fas fa-droplet"></i> Humidity</span>
                        <span><strong><?php echo $weatherData['main']['humidity']; ?>%</strong></span>
                    </div>
                    <div class="weather-detail">
                        <span><i class="fas fa-wind"></i> Wind Speed</span>
                        <span><strong><?php echo $weatherData['wind']['speed']; ?> m/s</strong></span>
                    </div>
                    <div class="weather-detail">
                        <span><i class="fas fa-temperature-high"></i> Feels Like</span>
                        <span><strong><?php echo round($weatherData['main']['feels_like']); ?>°C</strong></span>
                    </div>
                </div>

                <!-- Agricultural Advice Card -->
                <div class="weather-card">
                    <h3><i class="fas fa-seedling"></i> Agricultural Advice</h3>
                    
                    <?php if ($advice): ?>
                        <!-- Crop Advice -->
                        <div class="crop-advice">
                            <h4 style="color: var(--primary-color); margin-bottom: 0.5rem;">
                                <i class="fas fa-leaf"></i> Crop Farming
                            </h4>
                            <?php if (!empty($advice['crop_advice'])): ?>
                                <?php foreach($advice['crop_advice'] as $cropAdvice): ?>
                                    <div style="margin-bottom: 0.5rem; padding: 0.5rem; background: rgba(46, 125, 50, 0.1); border-radius: 5px;">
                                        <strong><?php echo ucfirst($cropAdvice['crop_type']); ?>:</strong>
                                        <p style="margin: 0.25rem 0 0 0; color: var(--text-dark);">
                                            <?php echo $cropAdvice['advice']; ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>No specific crop advice for current conditions.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Livestock Advice -->
                        <div class="livestock-advice" style="margin-top: 1rem;">
                            <h4 style="color: var(--accent-color); margin-bottom: 0.5rem;">
                                <i class="fas fa-horse"></i> Livestock Management
                            </h4>
                            <p style="margin: 0;"><?php echo $advice['livestock_advice']; ?></p>
                        </div>

                        <!-- Weather Summary -->
                        <div style="margin-top: 1rem; padding: 0.5rem; background: #f5f5f5; border-radius: 5px;">
                            <small>
                                <i class="fas fa-info-circle"></i> 
                                Conditions: <?php echo ucfirst($advice['condition']); ?>, 
                                Temperature: <?php echo $advice['temperature']; ?>°C, 
                                Humidity: <?php echo $advice['humidity']; ?>%
                            </small>
                        </div>
                    <?php else: ?>
                        <p>Unable to generate agricultural advice at this time.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 2rem;">
                <a href="alerts.php" class="btn" style="text-align: center; background: var(--accent-color);">
                    <i class="fas fa-bell"></i> View Alerts
                </a>
                <a href="profile.php" class="btn btn-secondary" style="text-align: center;">
                    <i class="fas fa-user"></i> Update Profile
                </a>
                <button onclick="window.location.reload()" class="btn" style="text-align: center; background: var(--primary-color);">
                    <i class="fas fa-sync-alt"></i> Refresh Data
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 Tabiri Weather System. Empowering Rongai farmers with accurate weather data.</p>
    </footer>
</body>
</html>