<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Leave empty for XAMPP
define('DB_NAME', 'tabiri_weather');

// OpenWeather API Key (Replace with your actual API key)
define('OPENWEATHER_API_KEY', 'YOUR_API_KEY_HERE');
define('OPENWEATHER_API_URL', 'https://api.openweathermap.org/data/2.5/weather');

// Site configuration
define('SITE_NAME', 'Tabiri Weather System');
define('SITE_URL', 'http://localhost/tabiri-weather-system');

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?> 