<?php
class WeatherService {
    private $apiKey;

    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
    }

    public function getWeather($city) {
        $url = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($city) .
               "&appid=" . $this->apiKey . "&units=metric";

        $response = @file_get_contents($url);
        if (!$response) {
            return ['error' => 'Failed to fetch weather data'];
        }

        $data = json_decode($response, true);
        if ($data['cod'] != 200) {
            return ['error' => $data['message']];
        }

        return $data;
    }
}
?>