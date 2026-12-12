<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_rainfall_totals_use_only_complete_contiguous_hours_even_across_midnight(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-29 00:15', 'Asia/Amman'));
        Http::fake(['https://api.open-meteo.com/*' => Http::response([
            'latitude' => 31.9, 'longitude' => 35.9,
            'current' => ['time' => '2026-11-29T00:15'],
            'hourly' => [
                'time' => ['2026-11-28T22:00', '2026-11-28T23:00', '2026-11-29T00:00', '2026-11-29T01:00'],
                'precipitation' => [1.1, 2.2, 3.3, 30],
            ],
        ])]);

        $coordinates = '?latitude=31.9&longitude=35.9';
        $this->getJson('/api/weather'.$coordinates)->assertOk()
            ->assertJsonMissingPath('recent_precipitation')->assertJsonMissingPath('hourly_precipitation_mm');
        $this->getJson('/api/rainfall'.$coordinates)->assertUnauthorized();
        $this->actingAs(User::factory()->citizen()->create())
            ->getJson('/api/rainfall'.$coordinates)->assertForbidden();
        $this->get('/map')->assertOk()->assertDontSee('data-rainfall-endpoint', false);
        $this->get('/admin/rainfall')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/rainfall')->assertOk()->assertSee('data-rainfall-endpoint', false);
        $this->getJson('/api/rainfall'.$coordinates)->assertOk()
            ->assertJsonPath('recent_precipitation.hour_1_mm', 3.3)
            ->assertJsonPath('recent_precipitation.hours_3_mm', 6.6)
            ->assertJsonPath('recent_precipitation.estimated', true)
            ->assertJsonPath('recent_precipitation.period_ends_at', '2026-11-29T00:00:00+03:00')
            ->assertJsonPath('model', 'NOAA GFS')
            ->assertJsonMissingPath('model_estimates')
            ->assertJsonPath('upcoming_precipitation', null);

        $company = Company::factory()->for(User::factory()->create(['role' => 'company']))->create();
        $this->actingAs($company->user)->getJson('/api/rainfall'.$coordinates)->assertForbidden();
        $plan = SubscriptionPlan::create(['slug' => 'monitor', 'name' => 'Monitor', 'price' => 19]);
        $company->subscriptions()->create(['subscription_plan_id' => $plan->id, 'status' => 'active', 'ends_at' => now()->addMonth()]);
        $this->get('/company/routes')->assertOk()->assertSee('data-rainfall-endpoint', false);
        $this->getJson('/api/rainfall'.$coordinates)->assertOk()->assertJsonPath('recent_precipitation.hours_3_mm', 6.6);
        Http::assertSent(fn ($request) => ($request['models'] ?? null) === 'gfs_seamless');
    }

    public function test_forecast_uses_three_full_future_hours_and_moves_forward_on_cached_data(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-29 22:35', 'Asia/Amman'));
        $this->actingAs(User::factory()->admin()->create());
        Http::fake(['https://api.open-meteo.com/*' => Http::sequence()
            ->push([
                'current' => ['time' => '2026-11-29T22:30'],
                'hourly' => [
                    'time' => ['2026-11-29T22:00', '2026-11-29T23:00', '2026-11-30T00:00', '2026-11-30T01:00', '2026-11-30T02:00', '2026-11-30T03:00'],
                    'precipitation' => [1, 30, 1.1, 2.2, 3.3, 4.4],
                ],
            ])->push([], 503)]);
        $endpoint = '/api/rainfall?latitude=31.9&longitude=35.9';

        $this->getJson($endpoint)->assertOk()
            ->assertJsonPath('upcoming_precipitation.period_starts_at', '2026-11-29T23:00:00+03:00')
            ->assertJsonPath('upcoming_precipitation.period_ends_at', '2026-11-30T02:00:00+03:00')
            ->assertJsonPath('upcoming_precipitation.hours_3_mm', 6.6);

        $this->travel(27)->minutes();
        $this->getJson($endpoint)->assertOk()->assertJsonPath('stale', true)
            ->assertJsonPath('upcoming_precipitation.period_starts_at', '2026-11-30T00:00:00+03:00')
            ->assertJsonPath('upcoming_precipitation.hours_3_mm', 9.9);
        Http::assertSent(fn ($request) => (int) $request['forecast_days'] === 2);
    }

    public function test_weather_matches_the_current_hour_and_preserves_last_update_on_outage(): void
    {
        $endpoint = '/api/weather?latitude=31.95&longitude=35.91';
        Http::fake(['https://api.open-meteo.com/*' => Http::sequence()
            ->push([
                'timezone' => 'Asia/Amman',
                'current' => ['time' => '2026-11-28T10:15', 'temperature_2m' => 18, 'weather_code' => 61],
                'hourly' => ['time' => ['2026-11-28T10:00', '2026-11-28T11:00'], 'precipitation_probability' => [75, 20]],
            ])
            ->push([], 503)]);

        $this->getJson($endpoint)->assertOk()->assertJsonPath('precipitation_probability', 75)->assertJsonPath('stale', false);
        $this->travel(13)->minutes();
        $this->getJson($endpoint)->assertOk()->assertJsonPath('stale', true)->assertJsonPath('updated_at', '2026-11-28T10:15');
        Http::assertSentCount(2);
    }

    public function test_weather_rejects_invalid_coordinates_and_handles_unavailable_data(): void
    {
        Http::fake(['https://api.open-meteo.com/*' => Http::response(['unexpected' => true])]);
        $this->getJson('/api/weather?latitude=0&longitude=0')->assertUnprocessable();
        $this->getJson('/api/weather?latitude=29.55&longitude=35.03')->assertStatus(503)->assertJsonPath('available', false);
        Http::assertSentCount(1);
    }
}
