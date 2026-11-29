<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Report;
use App\Models\RoadClosure;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CompanyRouteMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_subscribed_company_can_open_and_manage_its_saved_route(): void
    {
        $this->get('/company/routes')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->citizen()->create())->get('/company/routes')->assertForbidden();
        $company = $this->paidCompany();
        $this->actingAs($company->user)->post('/company/routes', [
            'name' => 'Warehouse route',
            'points_json' => json_encode([['lat' => 31.9, 'lng' => 35.9], ['lat' => 31.9, 'lng' => 35.96]]),
        ])->assertRedirect();
        $saved = $company->routes()->firstOrFail();
        $this->closure('Near route', 31.902);
        $this->closure('Outside route', 31.95);
        $this->closure('Ended route closure', 31.901, ['ends_at' => now()->subHour()]);
        $this->get('/company/routes?route='.$saved->id)->assertOk()
            ->assertSee('Near route')->assertDontSee('Outside route')->assertDontSee('Ended route closure');

        $other = $this->paidCompany();
        $this->actingAs($other->user)->get('/company/routes?route='.$saved->id)->assertNotFound();
        $this->patch(route('company.routes.notifications', $saved), ['enabled' => 1])->assertNotFound();
        $other->subscriptions()->update(['ends_at' => now()->subMinute()]);
        $this->get('/company/routes')->assertRedirect(route('company.subscription'));
    }

    public function test_scheduler_sends_only_new_relevant_hazards_once_per_opted_in_route(): void
    {
        $company = $this->paidCompany();
        $route = $company->routes()->create([
            'name' => 'Warehouse route',
            'points' => [['lat' => 31.9, 'lng' => 35.9], ['lat' => 31.9, 'lng' => 35.96]],
        ]);
        $this->closure('Existing closure', 31.901, ['created_at' => now()->subHour()]);
        $this->actingAs($company->user)->patch(route('company.routes.notifications', $route), ['enabled' => 1])->assertRedirect();
        $this->travel(1)->minutes();
        $this->closure('New near closure', 31.901);
        $this->closure('New distant closure', 31.95);
        Report::factory()->create(['status' => 'approved', 'risk_level' => 'high', 'latitude' => 31.902, 'longitude' => 35.93]);
        Report::factory()->create(['status' => 'approved', 'risk_level' => 'low', 'latitude' => 31.902, 'longitude' => 35.93]);

        $this->artisan('company-routes:notify')->expectsOutput('Dispatched 2 route notifications.')->assertSuccessful();
        $this->artisan('company-routes:notify')->expectsOutput('Dispatched 0 route notifications.')->assertSuccessful();
        $this->assertDatabaseCount('company_route_notices', 2);
        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $this->assertStringContainsString('/company/routes?route='.$route->id, $messages->first()->getOriginalMessage()->getTextBody());
    }

    private function paidCompany(): Company
    {
        $company = Company::factory()->for(User::factory()->create(['role' => 'company']))->create();
        $plan = SubscriptionPlan::firstOrCreate(['slug' => 'monitor'], ['name' => 'Monitor', 'price' => 19]);
        $company->subscriptions()->create(['subscription_plan_id' => $plan->id, 'status' => 'active', 'ends_at' => now()->addMonth()]);

        return $company;
    }

    private function closure(string $title, float $latitude, array $overrides = []): void
    {
        $closure = new RoadClosure([
            'title' => $title, 'area_name' => 'Amman', 'status' => 'active',
            'latitude' => $latitude, 'longitude' => 35.93,
        ]);
        $closure->forceFill($overrides)->save();
    }
}
