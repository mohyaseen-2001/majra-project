<?php

namespace App\Services;

use App\Models\CompanyRoute;
use App\Models\Report;
use App\Models\RoadClosure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CompanyRouteMonitor
{
    public const DISTANCE_METERS = 500;

    public function nearby(CompanyRoute $route): Collection
    {
        $points = collect($route->points);
        $reports = $this->withinBounds(Report::query()->publiclyVisible()->where('status', 'approved'), $points);
        $closures = $this->withinBounds(RoadClosure::query()->currentlyActive(), $points);

        return collect()
            ->concat($this->matches($reports, $route, 'report'))
            ->concat($this->matches($closures, $route, 'closure'))
            ->sortBy('distance_meters')->values();
    }

    private function withinBounds(Builder $query, Collection $points): Builder
    {
        // A generous bounding box reduces the candidates before checking distance to each segment.
        return $query->whereBetween('latitude', [$points->min('lat') - .01, $points->max('lat') + .01])
            ->whereBetween('longitude', [$points->min('lng') - .01, $points->max('lng') + .01]);
    }

    private function matches(Builder $query, CompanyRoute $route, string $type): iterable
    {
        foreach ($query->lazyById() as $hazard) {
            $distance = $this->distance((float) $hazard->latitude, (float) $hazard->longitude, $route->points);
            if ($distance <= self::DISTANCE_METERS) {
                yield ['type' => $type, 'hazard' => $hazard, 'distance_meters' => (int) round($distance)];
            }
        }
    }

    private function distance(float $latitude, float $longitude, array $points): float
    {
        $metersPerLongitude = 111_195 * cos(deg2rad($latitude));
        $closest = INF;
        for ($index = 1; $index < count($points); $index++) {
            $start = $points[$index - 1];
            $end = $points[$index];
            $x = ($start['lng'] - $longitude) * $metersPerLongitude;
            $y = ($start['lat'] - $latitude) * 111_195;
            $dx = ($end['lng'] - $start['lng']) * $metersPerLongitude;
            $dy = ($end['lat'] - $start['lat']) * 111_195;
            $lengthSquared = $dx ** 2 + $dy ** 2;
            $ratio = $lengthSquared > 0 ? max(0, min(1, -($x * $dx + $y * $dy) / $lengthSquared)) : 0;
            $closest = min($closest, hypot($x + $ratio * $dx, $y + $ratio * $dy));
        }

        return $closest;
    }
}
