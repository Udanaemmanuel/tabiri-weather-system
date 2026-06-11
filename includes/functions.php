<?php
require_once 'db_connect.php';

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Redirect to login if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit();
    }
}

// Redirect if already logged in
function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        header('Location: ' . SITE_URL . '/user/dashboard.php');
        exit();
    }
}

// Get user by ID
function getUserById($user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Display success/error messages
function displayMessage() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
        echo $_SESSION['success'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        unset($_SESSION['success']);
    }
    
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
        echo $_SESSION['error'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        unset($_SESSION['error']);
    }
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}
// Function to check and create alerts (add to existing functions.php)
function checkAndCreateAlerts($user_id, $weatherData) {
    if (!isset($weatherData['error'])) {
        $temp = $weatherData['main']['temp'];
        $humidity = $weatherData['main']['humidity'];
        $windSpeed = $weatherData['wind']['speed'];
        $weatherMain = strtolower($weatherData['weather'][0]['main']);
        
        // Temperature alerts
        if ($temp > 35) {
            createAlert($user_id, 'danger', "🔥 Extreme heat alert! Temperature is {$temp}°C. Ensure adequate irrigation for crops and provide shade for livestock.");
        } elseif ($temp < 10) {
            createAlert($user_id, 'warning', "❄️ Low temperature alert! Temperature is {$temp}°C. Protect sensitive crops from frost.");
        }
        
        // Rain alerts
        if (strpos($weatherMain, 'rain') !== false) {
            createAlert($user_id, 'warning', "🌧️ Heavy rain expected. Ensure proper drainage to prevent waterlogging in crop fields. Move livestock to higher ground.");
        }
        
        // Wind alerts
        if ($windSpeed > 15) {
            createAlert($user_id, 'warning', "💨 Strong winds detected ({$windSpeed} m/s). Secure livestock enclosures and provide windbreaks for young crops.");
        }
        
        // Humidity alerts
        if ($humidity > 80) {
            createAlert($user_id, 'info', "💧 High humidity ({$humidity}%). Monitor crops for fungal diseases like blight and powdery mildew.");
        } elseif ($humidity < 20) {
            createAlert($user_id, 'warning', "🏜️ Low humidity ({$humidity}%). Increase irrigation frequency. Livestock may need additional water sources.");
        }
    }
}

function createAlert($user_id, $type, $message) {
    global $conn;
    
    // Check for duplicate in last 6 hours
    $check = $conn->prepare("SELECT alert_id FROM alerts WHERE user_id = ? AND message = ? AND created_at > DATE_SUB(NOW(), INTERVAL 6 HOUR)");
    $check->bind_param("is", $user_id, $message);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows == 0) {
        $stmt = $conn->prepare("INSERT INTO alerts (user_id, alert_type, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $type, $message);
        $stmt->execute();
    }
}
?>