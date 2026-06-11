<?php
require_once 'config.php';

class WeatherAPI {
    private $apiKey;
    private $apiUrl;
    
    public function __construct() {
        $this->apiKey = OPENWEATHER_API_KEY;
        $this->apiUrl = OPENWEATHER_API_URL;
    }
    
    // Get weather data for a location
    public function getWeatherData($location, $countryCode = 'KE') {
        $url = $this->apiUrl . "?q=" . urlencode($location) . "," . $countryCode . "&appid=" . $this->apiKey . "&units=metric";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 200) {
            return json_decode($response, true);
        } else {
            return ['error' => 'Unable to fetch weather data'];
        }
    }
    
    // Get agricultural advice based on weather
    public function getAgriculturalAdvice($weatherData) {
        global $conn;
        
        $temp = $weatherData['main']['temp'];
        $humidity = $weatherData['main']['humidity'];
        $weatherMain = strtolower($weatherData['weather'][0]['main']);
        $windSpeed = $weatherData['wind']['speed'];
        
        // Determine weather condition
        if ($weatherMain == 'rain' || $weatherMain == 'drizzle') {
            $condition = 'rainy';
        } elseif ($windSpeed > 10) {
            $condition = 'windy';
        } elseif ($weatherMain == 'clouds') {
            $condition = 'cloudy';
        } else {
            $condition = 'sunny';
        }
        
        // Get advice from database
        $stmt = $conn->prepare("SELECT * FROM agricultural_advice WHERE weather_condition = ?");
        $stmt->bind_param("s", $condition);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $advice = [
            'crop_advice' => [],
            'livestock_advice' => '',
            'condition' => $condition,
            'temperature' => $temp,
            'humidity' => $humidity
        ];
        
        while ($row = $result->fetch_assoc()) {
            $advice['crop_advice'][] = [
                'crop_type' => $row['crop_type'],
                'advice' => $row['advice_text']
            ];
            $advice['livestock_advice'] = $row['livestock_advice'];
        }
        
        // Add temperature-specific advice
        if ($temp > 30) {
            $advice['crop_advice'][] = [
                'crop_type' => 'general',
                'advice' => 'High temperature alert! Increase irrigation frequency and provide shade for sensitive crops.'
            ];
            $advice['livestock_advice'] .= ' Ensure livestock have access to shade and plenty of water. Consider early morning/evening grazing.';
        } elseif ($temp < 15) {
            $advice['crop_advice'][] = [
                'crop_type' => 'general',
                'advice' => 'Cool conditions. Delay planting of heat-sensitive crops.'
            ];
        }
        
        return $advice;
    }
    
    // Save weather data to database
    public function saveWeatherData($location, $data) {
        global $conn;
        
        $stmt = $conn->prepare("INSERT INTO weather_data (location, temperature, humidity, wind_speed, weather_description) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sddds", 
            $location,
            $data['main']['temp'],
            $data['main']['humidity'],
            $data['wind']['speed'],
            $data['weather'][0]['description']
        );
        
        return $stmt->execute();
    }
}
?>