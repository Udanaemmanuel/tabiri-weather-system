<?php
header('Content-Type: application/json');
require_once '../includes/weather_api.php';

$location = isset($_GET['location']) ? $_GET['location'] : 'Rongai';

$weatherAPI = new WeatherAPI();
$data = $weatherAPI->getWeatherData($location);

if (!isset($data['error'])) {
    $advice = $weatherAPI->getAgriculturalAdvice($data);
    $data['agricultural_advice'] = $advice;
}

echo json_encode($data);
?>