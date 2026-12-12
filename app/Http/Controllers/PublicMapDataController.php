<?php

namespace App\Http\Controllers;

use App\Services\HospitalFinderService;
use App\Services\OpenMeteoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicMapDataController extends Controller
{
    private const WEATHER_MODEL = 'gfs_seamless';
    private const WEATHER_MODEL_LABEL = 'NOAA GFS';
    public function weather(Request $request, OpenMeteoService $weather): JsonResponse
    {
        $location = $this->coordinates($request);
        $data = $weather->current((float) $location['latitude'], (float) $location['longitude'], self::WEATHER_MODEL);
        $data['model'] = self::WEATHER_MODEL_LABEL;
        unset($data['recent_precipitation'], $data['hourly_precipitation_mm']);
        if ($data['available'] ?? false) {
            $data['condition'] = $weather->conditionLabel(isset($data['current']['weather_code']) ? (int) $data['current']['weather_code'] : null);
        }

        return response()->json($data, ($data['available'] ?? false) ? 200 : 503);
    }

    public function rainfall(Request $request, OpenMeteoService $weather): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin') || $user->company?->subscriptions()->current()->paidPlan()->exists(), 403);

        $location = $this->coordinates($request);
        $data = $weather->current((float) $location['latitude'], (float) $location['longitude'], self::WEATHER_MODEL);
        $rainfall = $data['recent_precipitation'] ?? null;
        $forecast = $weather->upcomingPrecipitation($data);

        return response()->json([
            'source' => $data['source'],
            'model' => self::WEATHER_MODEL_LABEL,
            'stale' => $data['stale'],
            'recent_precipitation' => $rainfall,
            'upcoming_precipitation' => $forecast,
        ], $rainfall === null && $forecast === null ? 503 : 200);
    }

    private function coordinates(Request $request): array
    {
        return $request->validate([
            'latitude' => ['required', 'numeric', 'between:29,33.5'],
            'longitude' => ['required', 'numeric', 'between:34.8,39.4'],
        ]);
    }

    public function hospitals(Request $request, HospitalFinderService $hospitals): JsonResponse
    {
        $location = $request->validate([
            'latitude' => ['required', 'numeric', 'between:29,33.5'],
            'longitude' => ['required', 'numeric', 'between:34.8,39.4'],
            'radius_km' => ['sometimes', 'integer', 'between:1,25'],
        ]);
        $data = $hospitals->nearby((float) $location['latitude'], (float) $location['longitude'], (int) ($location['radius_km'] ?? 15));

        return response()->json($data, ($data['available'] ?? false) ? 200 : 503);
    }
}
