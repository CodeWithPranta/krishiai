<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Throwable;

class GetWeatherTool implements Tool
{
    /**
     * Whether the model actually checked live weather.
     */
    public bool $wasSearched = false;

    /**
     * WMO weather interpretation codes used by Open-Meteo.
     *
     * @var array<int, string>
     */
    private const CONDITIONS = [
        0 => 'clear sky',
        1 => 'mainly clear',
        2 => 'partly cloudy',
        3 => 'overcast',
        45 => 'fog',
        48 => 'depositing rime fog',
        51 => 'light drizzle',
        53 => 'moderate drizzle',
        55 => 'dense drizzle',
        61 => 'slight rain',
        63 => 'moderate rain',
        65 => 'heavy rain',
        66 => 'freezing rain',
        67 => 'heavy freezing rain',
        71 => 'slight snow',
        73 => 'moderate snow',
        75 => 'heavy snow',
        77 => 'snow grains',
        80 => 'slight rain showers',
        81 => 'moderate rain showers',
        82 => 'violent rain showers',
        85 => 'snow showers',
        86 => 'heavy snow showers',
        95 => 'thunderstorm',
        96 => 'thunderstorm with hail',
        99 => 'thunderstorm with heavy hail',
    ];

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Get the current weather and a three day forecast for a place. Returns temperature, humidity, rain, wind and daily min/max. Use it whenever the farmer asks about weather or before advising to spray, irrigate, dry crops or harvest.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $this->wasSearched = true;

        $location = $request['location'] ?? null;

        if (! is_string($location) || mb_strlen(trim($location)) < 2) {
            return 'No location was provided. Ask which village, upazila or district the farmer is in.';
        }

        $location = trim($location);

        try {
            $place = Http::timeout(10)->get('https://geocoding-api.open-meteo.com/v1/search', [
                'name' => $location,
                'count' => 1,
                'language' => 'en',
                'format' => 'json',
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return 'The weather service could not be reached. Tell the farmer you cannot check live weather right now.';
        }

        $match = $place->json('results.0');

        if (! is_array($match)) {
            return 'Could not find a place named "'.$location.'". Ask for a nearby district or upazila name.';
        }

        try {
            $weather = Http::timeout(10)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $match['latitude'],
                'longitude' => $match['longitude'],
                'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,precipitation,weather_code,wind_speed_10m',
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
                'timezone' => 'auto',
                'forecast_days' => 3,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return 'The weather service could not be reached. Tell the farmer you cannot check live weather right now.';
        }

        $current = $weather->json('current');

        if (! is_array($current)) {
            return 'The weather service returned no data. Tell the farmer you cannot check live weather right now.';
        }

        $daily = collect($weather->json('daily.time') ?? [])
            ->take(3)
            ->map(fn (string $date, int $index): array => [
                'date' => $date,
                'condition' => self::CONDITIONS[$weather->json('daily.weather_code.'.$index) ?? -1] ?? 'unknown',
                'max_c' => $weather->json('daily.temperature_2m_max.'.$index),
                'min_c' => $weather->json('daily.temperature_2m_min.'.$index),
                'rain_chance_percent' => $weather->json('daily.precipitation_probability_max.'.$index),
            ])
            ->values()
            ->all();

        return (string) json_encode([
            'place' => trim(implode(', ', array_filter([
                $match['name'] ?? null,
                $match['admin1'] ?? null,
                $match['country'] ?? null,
            ]))),
            'current' => [
                'condition' => self::CONDITIONS[$current['weather_code'] ?? -1] ?? 'unknown',
                'temperature_c' => $current['temperature_2m'] ?? null,
                'feels_like_c' => $current['apparent_temperature'] ?? null,
                'humidity_percent' => $current['relative_humidity_2m'] ?? null,
                'precipitation_mm' => $current['precipitation'] ?? null,
                'wind_kmh' => $current['wind_speed_10m'] ?? null,
            ],
            'daily' => $daily,
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'location' => $schema->string()->required()->description('Village, upazila, district or city, for example Dumuria, Khulna or Savar, Dhaka.'),
        ];
    }
}
