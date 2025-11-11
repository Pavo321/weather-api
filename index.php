<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require 'WeatherService.php';
$apiKey = require 'config.php';  
$weatherService = new WeatherService($apiKey);
$result = null;

function calculateFeelsLike($temp, $humidity) {
    return round(-8.784695 + 1.61139411 * $temp + 2.338549 * $humidity / 100
           - 0.14611605 * $temp * $humidity / 100, 1);
}

function calculateDayDuration($sunrise, $sunset) {
    return round(($sunset - $sunrise) / 3600, 2); 
}

function comfortIndex($temp, $humidity) {
    return max(0, min(100, 100 - abs($temp - 25) * 2 - ($humidity - 50) * 0.5));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $city = trim($_POST['city']);
    if ($city !== '') {
        $result = $weatherService->getWeather($city);
        if (!isset($result['error'])) {
            $_SESSION['history'][] = ucfirst(strtolower($city));
            $_SESSION['history'] = array_slice($_SESSION['history'], -3);
        }
    } else {
        $result = ['error' => 'Please enter a city name'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Weather App</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Weather App</h1>
    <form method="POST" class="search-box">
        <input type="text" name="city" placeholder="Enter city name" required>
        <button type="submit">Search</button>
    </form>

    <?php if ($result): ?>
        <?php if (isset($result['error'])): ?>
            <div class="error-message"><?= htmlspecialchars($result['error']) ?></div>
        <?php else: ?>
            <?php
            $temp = $result['main']['temp'];
            $humidity = $result['main']['humidity'];
            $sunrise = $result['sys']['sunrise'];
            $sunset = $result['sys']['sunset'];

            $feelsLike = calculateFeelsLike($temp, $humidity);
            $dayDuration = calculateDayDuration($sunrise, $sunset);
            $comfort = comfortIndex($temp, $humidity);
            ?>
            <div class="weather-container">
                <div class="city-name"><?= htmlspecialchars($result['name']) ?></div>
                <div class="weather-icon-container">
                    <img class="weather-icon" 
                         src="https://openweathermap.org/img/wn/<?= $result['weather'][0]['icon'] ?>@2x.png" 
                         alt="Weather Icon">
                </div>
                <div class="temperature"><?= round($temp) ?>°C</div>
                <div class="description"><?= htmlspecialchars($result['weather'][0]['description']) ?></div>

                <div class="weather-details">
                    <div class="detail-box">
                        <div class="detail-label">Feels Like</div>
                        <div class="detail-value"><?= $feelsLike ?>°C</div>
                    </div>
                    <div class="detail-box">
                        <div class="detail-label">Humidity</div>
                        <div class="detail-value"><?= $humidity ?>%</div>
                    </div>
                    <div class="detail-box">
                        <div class="detail-label">Wind</div>
                        <div class="detail-value"><?= $result['wind']['speed'] ?> m/s</div>
                    </div>
                    <div class="detail-box">
                        <div class="detail-label">Day Duration</div>
                        <div class="detail-value"><?= $dayDuration ?> hrs</div>
                    </div>
                    <div class="detail-box">
                        <div class="detail-label">Comfort Index</div>
                        <div class="detail-value"><?= round($comfort) ?>/100</div>
                    </div>
                </div>
            </div>

            <?php if (!empty($_SESSION['history'])): ?>
                <div class="recent-searches">
                    <h3>Recent Searches:</h3>
                    <ul>
                        <?php foreach ($_SESSION['history'] as $cityName): ?>
                            <li><?= htmlspecialchars($cityName) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
