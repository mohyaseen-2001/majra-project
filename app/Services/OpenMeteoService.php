<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Carbon;

class OpenMeteoService
{
    public function current(float $latitude, float $longitude, ?string $model = null): array
    {
        $key = sprintf('majra:weather:%s:%s', round($latitude, 2), round($longitude, 2));
        if ($model !== null) {
            $key .= ':'.$model;
        }
        $cached = Cache::get($key);
        if (is_array($cached) && array_key_exists('hourly_precipitation_mm', $cached)) {
            return $cached + ['stale' => false];
        }

        try {
            $response = Http::acceptJson()->connectTimeout(4)->timeout(8)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,relative_humidity_2m,precipitation,rain,showers,weather_code,wind_speed_10m',
                'hourly' => 'precipitation_probability,precipitation',
                'forecast_days' => 2,
                'past_days' => 1,
                'timezone' => 'Asia/Amman',
            ] + ($model === null ? [] : ['models' => $model]))->throw()->json();

            if (! is_array($response['current'] ?? null) || ! is_string($response['current']['time'] ?? null)) {
                throw new \UnexpectedValueException('Open-Meteo response is missing current conditions.');
            }

            $hourly = $this->hourlyPrecipitation($response);
            $payload = [
                'available' => true,
                'source' => 'Open-Meteo',
                'updated_at' => $response['current']['time'] ?? now()->toIso8601String(),
                'timezone' => $response['timezone'] ?? 'Asia/Amman',
                'current' => $response['current'] ?? [],
                'precipitation_probability' => $this->currentHourProbability($response),
                'recent_precipitation' => $this->recentPrecipitation($response, $hourly),
                'hourly_precipitation_mm' => $hourly,
                'stale' => false,
            ];
            Cache::put($key, $payload, now()->addMinutes(12));
            Cache::put($key.':last', $payload, now()->addDays(3));

            return $payload;
        } catch (\Throwable) {
            $last = Cache::get($key.':last');
            if (is_array($last)) {
                return ['stale' => true] + $last;
            }

            return ['available' => false, 'source' => 'Open-Meteo', 'message' => 'بيانات الطقس غير متاحة حالياً.', 'updated_at' => null, 'stale' => false];
        }
    }

    public function conditionLabel(?int $code): string
    {
        return match ($code) {
            0 => 'سماء صافية', 1, 2 => 'غائم جزئياً', 3 => 'غائم', 45, 48 => 'ضباب',
            51, 53, 55, 56, 57 => 'رذاذ', 61, 63, 65, 66, 67 => 'أمطار',
            71, 73, 75, 77 => 'تساقط ثلجي', 80, 81, 82 => 'زخات مطر', 85, 86 => 'زخات ثلج',
            95, 96, 99 => 'عواصف رعدية', default => 'حالة متغيرة',
        };
    }

    private function currentHourProbability(array $response): ?int
    {
        $times = $response['hourly']['time'] ?? [];
        $values = $response['hourly']['precipitation_probability'] ?? [];
        $currentTime = $response['current']['time'] ?? null;
        if (! $currentTime || ! count($times)) {
            return null;
        }

        $forecastHour = substr($currentTime, 0, 13).':00';
        $index = array_search($forecastHour, $times, true);

        return $index === false || ! isset($values[$index]) ? null : (int) $values[$index];
    }

    public function upcomingPrecipitation(array $weather): ?array
    {
        $now = now('Asia/Amman');
        $start = $now->copy()->startOfHour();
        if ($now->gt($start)) {
            $start->addHour();
        }
        $end = $start->copy()->addHours(3);
        // Open-Meteo records each total at the end of the preceding hour.
        $total = $this->threeHourTotal($weather['hourly_precipitation_mm'] ?? [], $end);
        if ($total === null) {
            return null;
        }

        return [
            'hours_3_mm' => $total,
            'period_starts_at' => $start->toIso8601String(),
            'period_ends_at' => $end->toIso8601String(),
        ];
    }

    private function hourlyPrecipitation(array $response): array
    {
        $times = $response['hourly']['time'] ?? [];
        $values = $response['hourly']['precipitation'] ?? [];
        $byHour = [];
        foreach ($times as $index => $time) {
            $value = $values[$index] ?? null;
            if (is_string($time) && is_numeric($value) && (float) $value >= 0) {
                $byHour[$time] = (float) $value;
            }
        }

        return $byHour;
    }

    private function threeHourTotal(array $byHour, Carbon $end): ?float
    {
        $three = [];
        for ($offset = 0; $offset < 3; $offset++) {
            $three[] = $byHour[$end->copy()->subHours($offset)->format('Y-m-d\TH:i')] ?? null;
        }

        return in_array(null, $three, true) ? null : round(array_sum($three), 1);
    }

    private function recentPrecipitation(array $response, array $byHour): array
    {
        $timezone = 'Asia/Amman';
        $providerTime = Carbon::parse($response['current']['time'], $timezone);
        $end = $providerTime->min(now($timezone))->startOfHour();

        return [
            'hour_1_mm' => $byHour[$end->format('Y-m-d\TH:i')] ?? null,
            'hours_3_mm' => $this->threeHourTotal($byHour, $end),
            'period_starts_at' => $end->copy()->subHours(3)->toIso8601String(),
            'period_ends_at' => $end->toIso8601String(),
            'estimated' => true,
            'grid_latitude' => is_numeric($response['latitude'] ?? null) ? (float) $response['latitude'] : null,
            'grid_longitude' => is_numeric($response['longitude'] ?? null) ? (float) $response['longitude'] : null,
        ];
    }
}
