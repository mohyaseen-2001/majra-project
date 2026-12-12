<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Report;
use App\Models\RoadClosure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SafetyAssistantTest extends TestCase
{
    public function test_hospital_chat_accepts_a_typed_location_reply(): void
    {
        $this->postJson('/api/safety-assistant', ['question' => 'وين أقرب مستشفى؟'])
            ->assertOk()->assertJsonPath('awaiting_hospital_location', true);

        $response = $this->postJson('/api/safety-assistant', [
            'question' => 'عمّان',
            'hospital_location_reply' => true,
        ])->assertOk()->assertJsonMissingPath('map_url');

        $answer = $response->json('answer');
        $this->assertStringContainsString('المسافة بخط مستقيم', $answer);
        $this->assertSame(3, preg_match_all('/^\d\. /m', $answer));
    }

    public function test_hospital_chat_recognizes_prince_hasan_suburb_and_explains_missing_streets(): void
    {
        $response = $this->postJson('/api/safety-assistant', [
            'question' => 'في منطقة ضاحية الامير حسن',
            'hospital_location_reply' => true,
        ])->assertOk()->assertJsonMissingPath('awaiting_hospital_location');
        $this->assertStringContainsString('ضاحية الأمير حسن، عمّان', $response->json('answer'));
        $this->assertSame(3, preg_match_all('/^\d\. /m', $response->json('answer')));

        $response = $this->postJson('/api/safety-assistant', [
            'question' => 'شارع النقب',
            'hospital_location_reply' => true,
        ])->assertOk()->assertJsonPath('awaiting_hospital_location', true);
        $this->assertStringContainsString('ما قدرت أحدد موقع هالشارع', $response->json('answer'));
    }

    use RefreshDatabase;

    public function test_the_assistant_appears_once_on_public_and_citizen_pages(): void
    {
        $this->withoutVite();
        foreach (['/', '/about', '/safety', '/contact', '/pricing', '/checkout', '/login', '/register', '/forgot-password'] as $page) {
            $response = $this->get($page)->assertOk();
            $this->assertSame(1, substr_count($response->getContent(), 'data-safety-assistant'), $page);
        }

        $this->actingAs(User::factory()->citizen()->create());
        $report = Report::factory()->create(['status' => 'approved']);
        foreach (['/dashboard', '/map', '/feed', '/reports/create', "/reports/{$report->public_id}", '/profile'] as $page) {
            $response = $this->get($page)->assertOk();
            $this->assertSame(1, substr_count($response->getContent(), 'data-safety-assistant'), $page);
        }

        $this->actingAs(User::factory()->company()->create())->get('/profile')
            ->assertOk()->assertDontSee('data-safety-assistant', false);
        $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard')
            ->assertOk()->assertDontSee('data-safety-assistant', false);
    }

    public function test_road_status_returns_current_public_records_for_the_named_area(): void
    {
        Http::preventStrayRequests();
        $location = ['area_name' => 'عمّان - وادي السير', 'latitude' => 31.95, 'longitude' => 35.85];
        RoadClosure::create($location + ['title' => 'إغلاق الجسر', 'status' => 'active']);
        RoadClosure::create($location + ['title' => 'إغلاق منتهٍ', 'status' => 'active', 'ends_at' => now()->subHour()]);
        Alert::create(['area_name' => 'عمّان', 'title' => 'تنبيه الأمطار', 'message' => 'رسالة اختبار', 'is_active' => true, 'published_at' => now()->subHour()]);
        Alert::create(['area_name' => 'الزرقاء', 'title' => 'تنبيه خارج المنطقة', 'message' => 'رسالة اختبار', 'is_active' => true, 'published_at' => now()->subHour()]);
        Report::factory()->create($location + ['title' => 'بلاغ منشور', 'status' => 'approved']);
        Report::factory()->create($location + ['title' => 'بلاغ خاص', 'status' => 'pending']);
        Report::factory()->create($location + ['title' => 'بلاغ منتهٍ', 'status' => 'approved', 'expires_at' => now()->subHour()]);
        Report::factory()->create($location + ['title' => 'بلاغ محلول', 'status' => 'resolved']);

        $this->postJson('/api/safety-assistant', ['question' => 'شو وضع الطرق بعمان؟'])
            ->assertOk()->assertJsonMissingPath('map_url')->assertJsonMissing(['answer' => 'إغلاق الجسر']);

        $this->actingAs(User::factory()->create());
        $response = $this->postJson('/api/safety-assistant', ['question' => 'شو وضع الطرق بعمان هسه؟'])->assertOk();
        $answer = $response->json('answer');
        foreach (['إغلاق الجسر', 'تنبيه الأمطار', 'بلاغ منشور'] as $title) {
            $this->assertStringContainsString($title, $answer);
        }
        foreach (['إغلاق منتهٍ', 'تنبيه خارج المنطقة', 'بلاغ خاص', 'بلاغ منتهٍ', 'بلاغ محلول'] as $title) {
            $this->assertStringNotContainsString($title, $answer);
        }
        $response->assertJsonPath('map_url', route('map', ['area' => 'عمان'], false));

        $this->withoutVite()->get($response->json('map_url'))
            ->assertOk()->assertSee('عرض السجلات في عمان')->assertSee('إغلاق الجسر')
            ->assertDontSee('تنبيه خارج المنطقة');
        Http::assertNothingSent();
    }

    public function test_road_status_asks_for_an_area_and_handles_no_records(): void
    {
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/safety-assistant', ['question' => 'شو وضع الطرق بمنطقتي؟'])
            ->assertOk()->assertJsonMissingPath('map_url');
        $this->postJson('/api/safety-assistant', ['question' => 'What roads are closed in Sahab?'])
            ->assertOk()
            ->assertJsonPath('answer', 'Majra has no current closures, alerts or published reports matching Sahab. This does not confirm that roads are open.')
            ->assertJsonPath('map_url', '/map?area=Sahab');
        Http::assertNothingSent();
    }

    public function test_english_report_question_works_without_gemini(): void
    {
        Http::preventStrayRequests();

        $this->postJson('/api/safety-assistant', ['question' => 'How do I submit a report?'])
            ->assertOk()->assertJsonPath('answer', 'لإرسال بلاغ، سجّل الدخول كمواطن، افتح «أرسل بلاغاً»، أضف صورة التقطتها من مكان آمن، وحدد الموقع والوصف. يُحال البلاغ للمراجعة عند تعذّر حسم فحص الصورة، ولا يُتتبع موقعك في الخلفية.');

        Http::assertNothingSent();
    }

    public function test_gemini_routes_an_unrecognized_question_to_the_reviewed_answer(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => 'hospital']]]],
        ])]);

        $this->postJson('/api/safety-assistant', ['question' => 'Where can I find urgent care?'])
            ->assertOk()->assertJsonPath('awaiting_hospital_location', true);
    }
    public function test_emergency_question_returns_official_emergency_guidance(): void
    {
        $this->postJson('/api/safety-assistant', ['question' => 'أنا عالق في المياه'])
            ->assertOk()
            ->assertJsonPath('urgent', true)
            ->assertJsonFragment(['answer' => 'إذا كان هناك خطر مباشر، ابتعد إلى مكان آمن واتصل برقم الطوارئ الموحد 911 فوراً. لا تدخل المياه ولا تحاول إنقاذ أحد بنفسك إذا كان ذلك يعرّضك للخطر.']);
    }

    public function test_map_color_question_does_not_trigger_emergency_answer(): void
    {
        $this->postJson('/api/safety-assistant', ['question' => 'ما معنى ألوان مستوى الخطر في الخريطة؟'])
            ->assertOk()
            ->assertJsonMissingPath('urgent');
    }

    public function test_emergency_numbers_question_returns_the_listed_numbers(): void
    {
        $this->postJson('/api/safety-assistant', ['question' => 'ما رقم الطوارئ؟'])
            ->assertOk()
            ->assertJsonFragment(['answer' => 'رقم الطوارئ الموحد في الأردن 911. تذكر بوابة الأردن أيضاً الإسعاف 193 والإطفاء 199. عند خطر مباشر اتصل بـ911 واتبع تعليمات المستجيب.']);
    }
}
