<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\SubscriptionPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StripeActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_return_confirms_only_the_company_own_paid_session_once(): void
    {
        config(['services.stripe.secret' => 'sk_test_demo', 'services.stripe.webhook_secret' => 'whsec_demo']);
        $company = Company::factory()->create();
        $company->user->update(['role' => 'company']);
        $other = Company::factory()->create();
        $other->user->update(['role' => 'company']);
        $plan = SubscriptionPlan::create(['slug' => 'return', 'name' => 'Return', 'currency' => 'USD', 'price' => 39]);
        $subscription = $company->subscriptions()->create(['subscription_plan_id' => $plan->id, 'status' => 'pending']);
        $payment = $company->payments()->create([
            'subscription_id' => $subscription->id, 'amount' => 39, 'currency' => 'USD',
            'provider' => 'stripe', 'status' => 'pending', 'checkout_session_id' => 'cs_test_return',
        ]);
        $returnUrl = route('payment.success', ['session_id' => $payment->checkout_session_id]);
        $chargedAt = now()->subMinutes(5)->startOfSecond();
        $verified = [
            'id' => $payment->checkout_session_id, 'mode' => 'payment', 'livemode' => false,
            'status' => 'complete', 'payment_status' => 'paid', 'currency' => 'usd', 'amount_total' => 3900,
            'metadata' => ['company_id' => (string) $company->id, 'subscription_id' => (string) $subscription->id],
            'payment_intent' => ['id' => 'pi_demo', 'status' => 'succeeded', 'latest_charge' => ['created' => $chargedAt->timestamp]],
        ];

        Http::preventStrayRequests();
        Http::fake(['https://api.stripe.com/v1/checkout/sessions/cs_test_return*' => Http::sequence()
            ->push(array_replace($verified, ['status' => 'open', 'payment_status' => 'unpaid']))
            ->push(array_replace($verified, ['amount_total' => 100]))
            ->push($verified)]);

        $this->get($returnUrl)->assertOk();
        $this->actingAs($other->user)->get($returnUrl)->assertOk();
        Http::assertNothingSent();

        $this->actingAs($company->user)->get($returnUrl)->assertOk();
        $this->get($returnUrl)->assertOk();
        $this->assertSame('pending', $payment->refresh()->status);
        $this->assertSame('pending', $subscription->refresh()->status);

        $this->get($returnUrl)->assertRedirect(route('company.subscription'))->assertSessionHas('success');
        $this->assertSame('paid', $payment->refresh()->status);
        $this->assertSame($chargedAt->timestamp, $payment->paid_at->timestamp);
        $this->assertSame('active', $subscription->refresh()->status);
        $this->assertSame($chargedAt->copy()->addMonthNoOverflow()->timestamp, $subscription->ends_at->timestamp);

        $this->get($returnUrl)->assertRedirect(route('company.subscription'));
        Http::assertSentCount(3);
        $this->assertSame($chargedAt->timestamp, $payment->refresh()->paid_at->timestamp);
    }

    public function test_checkout_creates_one_card_session_and_reuses_it_until_expiration(): void
    {
        config(['services.stripe.secret' => 'sk_test_demo', 'services.stripe.webhook_secret' => 'whsec_demo']);
        $company = Company::factory()->create();
        $company->user->update(['role' => 'company']);
        $plan = SubscriptionPlan::create(['slug' => 'paid', 'name' => 'Paid', 'currency' => 'USD', 'price' => 19]);
        $other = SubscriptionPlan::create(['slug' => 'other', 'name' => 'Other', 'currency' => 'USD', 'price' => 39]);
        $free = SubscriptionPlan::create(['slug' => 'free', 'name' => 'Free', 'currency' => 'USD', 'price' => 0]);
        $url = 'https://checkout.stripe.com/demo-session';
        $session = ['id' => 'cs_test_demo', 'url' => $url, 'status' => 'open'];

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_demo' => Http::response($session),
            'https://api.stripe.com/v1/checkout/sessions' => Http::response($session),
        ]);

        $this->actingAs($company->user)->post(route('company.checkout'), ['plan_id' => $plan->id])->assertRedirect($url);
        $this->post(route('company.checkout'), ['plan_id' => $plan->id])->assertRedirect($url);
        $this->post(route('company.checkout'), ['plan_id' => $other->id])
            ->assertRedirect(route('company.subscription'))->assertSessionHas('error');
        $this->post(route('company.checkout'), ['plan_id' => $free->id])
            ->assertRedirect(route('company.subscription'))->assertSessionHas('error');

        Http::assertSent(function (Request $request): bool {
            parse_str($request->body(), $body);

            return $request->method() === 'POST'
                && ($body['mode'] ?? null) === 'payment' && ($body['allowed_payment_method_types'][0] ?? null) === 'card';
        });
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertDatabaseHas('payments', ['checkout_session_id' => 'cs_test_demo', 'amount' => 19, 'status' => 'pending']);
    }

    public function test_only_a_signed_paid_session_activates_the_subscription_once(): void
    {
        config(['services.stripe.secret' => 'sk_test_demo', 'services.stripe.webhook_secret' => 'whsec_demo']);
        $company = Company::factory()->create();
        $plan = SubscriptionPlan::create(['slug' => 'demo', 'name' => 'Demo', 'currency' => 'USD', 'price' => 19]);
        $subscription = $company->subscriptions()->create(['subscription_plan_id' => $plan->id, 'status' => 'pending']);
        $payment = $company->payments()->create([
            'subscription_id' => $subscription->id, 'amount' => 19, 'currency' => 'USD',
            'provider' => 'stripe', 'status' => 'pending', 'checkout_session_id' => 'cs_test_demo',
        ]);

        $body = [
            'type' => 'checkout.session.completed',
            'created' => strtotime('2026-01-31 12:00:00 UTC'),
            'data' => ['object' => ['id' => 'cs_test_demo', 'mode' => 'payment', 'payment_status' => 'paid']],
        ];
        $this->postJson('/api/stripe/webhook', $body)->assertStatus(400);
        $this->assertSame('pending', $subscription->fresh()->status);

        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.json_encode($body), 'whsec_demo');
        $headers = ['Stripe-Signature' => "t=$timestamp,v1=$signature"];
        $this->postJson('/api/stripe/webhook', $body, $headers)->assertNoContent();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertSame('2026-01-31 12:00:00', $subscription->fresh()->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-02-28 12:00:00', $subscription->fresh()->ends_at->utc()->format('Y-m-d H:i:s'));

        $startsAt = $subscription->fresh()->starts_at;
        $this->travel(10)->seconds();
        $this->postJson('/api/stripe/webhook', $body, $headers)->assertNoContent();
        $this->assertEquals($startsAt, $subscription->fresh()->starts_at);
    }

    public function test_company_cannot_start_checkout_during_a_paid_period(): void
    {
        $company = Company::factory()->create();
        $company->user->update(['role' => 'company']);
        $plan = SubscriptionPlan::create(['slug' => 'paid', 'name' => 'Paid', 'currency' => 'USD', 'price' => 19]);
        $other = SubscriptionPlan::create(['slug' => 'other', 'name' => 'Other', 'currency' => 'USD', 'price' => 39]);
        $subscription = $company->subscriptions()->create([
            'subscription_plan_id' => $plan->id, 'status' => 'active',
            'starts_at' => now(), 'ends_at' => now()->addMonthNoOverflow(),
        ]);
        Http::preventStrayRequests();

        $this->actingAs($company->user)->post(route('company.checkout'), ['plan_id' => $plan->id])
            ->assertRedirect(route('company.subscription'))->assertSessionHas('info');
        $this->post(route('company.checkout'), ['plan_id' => $other->id])
            ->assertRedirect(route('company.subscription'))->assertSessionHas('info');
        $this->get(route('company.subscription'))->assertOk()
            ->assertSee($subscription->ends_at->timezone('Asia/Amman')->format('Y-m-d H:i'))
            ->assertSee('باقتك الحالية')->assertSee('متاحة بعد انتهاء اشتراكك')
            ->assertDontSee('action="'.route('company.checkout').'"', false);
        Http::assertNothingSent();
    }

    public function test_an_explicit_free_subscription_blocks_checkout_until_it_ends(): void
    {
        config(['services.stripe.secret' => 'sk_test_demo', 'services.stripe.webhook_secret' => 'whsec_demo']);
        $company = Company::factory()->create();
        $company->user->update(['role' => 'company']);
        $free = SubscriptionPlan::create(['slug' => 'free', 'name' => 'Free', 'currency' => 'USD', 'price' => 0]);
        $paid = SubscriptionPlan::create(['slug' => 'paid', 'name' => 'Paid', 'currency' => 'USD', 'price' => 19]);
        $stripeUrl = 'https://checkout.stripe.com/demo-session';
        Http::fake(['https://api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_demo', 'url' => $stripeUrl])]);

        $this->actingAs($company->user)->post(route('company.checkout'), ['plan_id' => $free->id])
            ->assertRedirect(route('company.subscription'))->assertSessionHas('success');
        $subscription = $company->subscriptions()->sole();
        $this->assertEquals($subscription->starts_at->copy()->addMonthNoOverflow(), $subscription->ends_at);

        $this->post(route('company.checkout'), ['plan_id' => $paid->id])
            ->assertRedirect(route('company.subscription'))->assertSessionHas('info');
        Http::assertNothingSent();

        $this->travelTo($subscription->ends_at);
        $this->get(route('company.subscription'))->assertOk()
            ->assertSee('action="'.route('company.checkout').'"', false);
        $this->post(route('company.checkout'), ['plan_id' => $paid->id])->assertRedirect($stripeUrl);
        Http::assertSentCount(1);
    }

    public function test_checkout_recovers_a_paid_pending_session_before_allowing_another_plan(): void
    {
        config(['services.stripe.secret' => 'sk_test_demo', 'services.stripe.webhook_secret' => 'whsec_demo']);
        $company = Company::factory()->create();
        $company->user->update(['role' => 'company']);
        $plan = SubscriptionPlan::create(['slug' => 'paid', 'name' => 'Paid', 'currency' => 'USD', 'price' => 39]);
        $other = SubscriptionPlan::create(['slug' => 'other', 'name' => 'Other', 'currency' => 'USD', 'price' => 49]);
        $subscription = $company->subscriptions()->create(['subscription_plan_id' => $plan->id, 'status' => 'pending']);
        $payment = $company->payments()->create([
            'subscription_id' => $subscription->id, 'amount' => 39, 'currency' => 'USD',
            'provider' => 'stripe', 'status' => 'pending', 'checkout_session_id' => 'cs_test_previous',
        ]);
        $payment->forceFill(['created_at' => now()->subDays(2)])->save();

        Http::preventStrayRequests();
        Http::fake(['https://api.stripe.com/v1/checkout/sessions/cs_test_previous*' => Http::response([
            'id' => $payment->checkout_session_id, 'mode' => 'payment', 'livemode' => false,
            'status' => 'complete', 'payment_status' => 'paid', 'currency' => 'usd', 'amount_total' => 3900,
            'metadata' => ['company_id' => (string) $company->id, 'subscription_id' => (string) $subscription->id],
            'payment_intent' => ['id' => 'pi_demo', 'status' => 'succeeded', 'latest_charge' => ['created' => now()->subDays(2)->timestamp]],
        ])]);

        $this->actingAs($company->user)->post(route('company.checkout'), ['plan_id' => $other->id])
            ->assertRedirect(route('company.subscription'))->assertSessionHas('info');
        $this->assertSame('paid', $payment->refresh()->status);
        $this->assertSame('active', $subscription->refresh()->status);
        $this->assertDatabaseCount('payments', 1);
        Http::assertSentCount(2);
    }
}
