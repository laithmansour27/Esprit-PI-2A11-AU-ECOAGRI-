<?php

require_once __DIR__ . '/impl/WeatherServiceImpl.php';

class WeatherService
{
    public static function forRegion(string $region = 'Béja'): array
    {
        return weather_service_for_region($region);
    }
}
