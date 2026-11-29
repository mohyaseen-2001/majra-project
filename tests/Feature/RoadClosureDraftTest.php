<?php

namespace Tests\Feature;

use App\Models\RoadClosure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RoadClosureDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_admin_can_extract_a_reviewable_draft_without_publishing(): void
    {
        config(['services.gemini.key' => 'fake-key']);
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'steps' => [['type' => 'model_output', 'content' => [[
                'type' => 'text', 'text' => json_encode([
                    'title' => 'طريق الرامة', 'diversion' => 'شارع غير مذكور',
                    'vehicle_restrictions' => 'يمنع مرور الشاحنات', 'announced_timing' => 'الساعة العاشرة',
                ]),
            ]]]],
        ])]);
        $endpoint = '/api/admin/road-closure-drafts';
        $data = [
            'announcement' => 'إغلاق طريق الرامة الساعة العاشرة. يمنع مرور الشاحنات.',
            'source_url' => 'https://example.test/official-notice',
        ];

        $this->postJson($endpoint, $data)->assertUnauthorized();
        $this->actingAs(User::factory()->citizen()->create())->postJson($endpoint, $data)->assertForbidden();
        Http::assertNothingSent();
        $this->actingAs(User::factory()->admin()->create())->postJson($endpoint, $data)
            ->assertOk()->assertJsonPath('data.title', 'طريق الرامة')
            ->assertJsonPath('data.announced_timing', 'الساعة العاشرة')
            ->assertJsonPath('data.diversion', '')
            ->assertJsonPath('data.vehicle_restrictions', 'يمنع مرور الشاحنات')
            ->assertJsonPath('data.source_url', $data['source_url']);
        $this->assertDatabaseCount('road_closures', 0);
    }

    public function test_the_saved_source_and_restrictions_appear_on_the_map(): void
    {
        $this->actingAs(User::factory()->admin()->create())->postJson('/api/admin/road-closures', [
            'title' => 'إغلاق للتجربة', 'area_name' => 'عمّان', 'status' => 'active',
            'latitude' => 31.95, 'longitude' => 35.91, 'source_name' => 'الأشغال العامة',
            'source_url' => 'https://example.test/official-notice', 'vehicle_restrictions' => 'الشاحنات ممنوعة',
            'source_verified_at' => now()->subHour()->toIso8601String(),
        ])->assertCreated()->assertJsonPath('data.source_name', 'الأشغال العامة');
        $this->assertNotNull(RoadClosure::firstOrFail()->source_verified_at);
        $this->actingAs(User::factory()->citizen()->create())->get('/map')
            ->assertOk()->assertSee('الشاحنات ممنوعة')->assertSee('https://example.test/official-notice');
    }
}
