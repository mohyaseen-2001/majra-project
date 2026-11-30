<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StripeCheckoutService
{
    public static function configured(): bool
    {
        return str_starts_with((string) config('services.stripe.secret'), 'sk_test_')
            && str_starts_with((string) config('services.stripe.webhook_secret'), 'whsec_');
    }

    public function pendingCheckoutUrl(Company $company, SubscriptionPlan $plan): ?string
    {
        $existing = $company->payments()->where('provider', 'stripe')->where('status', 'pending')
            ->whereNotNull('checkout_session_id')->with('subscription')->latest('id')->first();
        if (! $existing) {
            return null;
        }

        try {
            $session = Http::withBasicAuth((string) config('services.stripe.secret'), '')->connectTimeout(4)->timeout(10)
                ->get('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($existing->checkout_session_id))
                ->throw()->json();
        } catch (ConnectionException|RequestException $exception) {
            throw new RuntimeException('تعذّر التحقق من جلسة الدفع السابقة. حاول بعد قليل.', previous: $exception);
        }

        if ($session['status'] === 'open' && (int) $existing->subscription?->subscription_plan_id === $plan->id) {
            return $session['url'];
        }
        if ($session['status'] === 'complete' && ($session['payment_status'] ?? null) === 'paid'
            && $this->confirmReturnedPayment($existing)) {
            return null;
        }
        if ($session['status'] !== 'expired') {
            throw new RuntimeException('أكمل جلسة الدفع السابقة أو انتظر انتهاءها قبل اختيار باقة أخرى.');
        }

        return null;
    }

    public function start(Company $company, SubscriptionPlan $plan): string
    {
        $secret = (string) config('services.stripe.secret');
        if (! self::configured()) {
            throw new RuntimeException('Stripe Test Mode is not configured.');
        }

        $subscription = $company->subscriptions()->create(['subscription_plan_id' => $plan->id, 'status' => 'pending']);
        $payment = $company->payments()->create([
            'subscription_id' => $subscription->id,
            'amount' => $plan->price,
            'currency' => $plan->currency,
            'status' => 'pending',
            'provider' => 'stripe',
        ]);
        $minorUnitAmount = $this->minorUnitAmount((float) $plan->price, $plan->currency);
        $params = [
            'mode' => 'payment',
            'allowed_payment_method_types[0]' => 'card',
            'expires_at' => now()->addMinutes(31)->timestamp,
            'success_url' => route('payment.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('payment.cancel'),
            'client_reference_id' => (string) $company->id,
            'customer_email' => $company->user->email,
            'metadata[company_id]' => (string) $company->id,
            'metadata[subscription_id]' => (string) $subscription->id,
            'line_items[0][quantity]' => 1,
            'line_items[0][price_data][currency]' => strtolower($plan->currency),
            'line_items[0][price_data][unit_amount]' => $minorUnitAmount,
            'line_items[0][price_data][product_data][name]' => 'مَجرى · '.$plan->name,
        ];

        try {
            $session = Http::asForm()->withBasicAuth($secret, '')->connectTimeout(5)->timeout(20)
                ->post('https://api.stripe.com/v1/checkout/sessions', $params)->throw()->json();
            if (empty($session['id']) || empty($session['url'])) {
                throw new RuntimeException('Stripe returned an incomplete Checkout Session.');
            }
            $payment->update(['checkout_session_id' => $session['id']]);

            return $session['url'];
        } catch (\Throwable $exception) {
            $stripeError = $exception instanceof RequestException ? $exception->response : null;
            logger()->warning('Stripe checkout failed', [
                'payment_id' => $payment->id,
                'exception' => $exception::class,
                'stripe_status' => $stripeError?->status(),
                'stripe_error' => $stripeError?->json('error.code'),
            ]);
            $payment->update(['status' => 'failed', 'metadata' => ['error' => 'checkout_session_unavailable']]);
            $subscription->update(['status' => 'failed']);
            $message = $exception instanceof ConnectionException
                ? 'تعذّر الاتصال بخدمة Stripe. حاول الدفع مرة أخرى بعد عودة الاتصال.'
                : 'تعذر إنشاء جلسة الدفع التجريبية. لم يتم تفعيل الاشتراك.';
            throw new RuntimeException($message, previous: $exception);
        }
    }

    public function confirmReturnedPayment(Payment $payment): bool
    {
        if ($payment->status === 'paid') {
            return true;
        }

        if ($payment->status !== 'pending' || ! self::configured()) {
            return false;
        }

        try {
            $session = Http::withBasicAuth((string) config('services.stripe.secret'), '')
                ->connectTimeout(4)->timeout(10)
                ->get('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($payment->checkout_session_id), [
                    'expand' => ['payment_intent.latest_charge'],
                ])->throw()->json();
        } catch (ConnectionException|RequestException) {
            return $payment->refresh()->status === 'paid';
        }

        $intent = $session['payment_intent'] ?? null;
        $chargedAt = $intent['latest_charge']['created'] ?? null;
        if (($session['id'] ?? null) !== $payment->checkout_session_id
            || ($session['livemode'] ?? null) !== false
            || ($session['status'] ?? null) !== 'complete'
            || ($session['payment_status'] ?? null) !== 'paid'
            || ($session['metadata']['company_id'] ?? null) !== (string) $payment->company_id
            || ($session['metadata']['subscription_id'] ?? null) !== (string) $payment->subscription_id
            || ($session['currency'] ?? null) !== strtolower($payment->currency)
            || ($session['amount_total'] ?? null) !== $this->minorUnitAmount((float) $payment->amount, $payment->currency)
            || ($intent['status'] ?? null) !== 'succeeded'
            || ! is_string($intent['id'] ?? null)
            || ! is_int($chargedAt) || $chargedAt <= 0) {
            return $payment->refresh()->status === 'paid';
        }

        $session['payment_intent'] = $intent['id'];
        $this->completePaidSession($session, $chargedAt);

        return $payment->refresh()->status === 'paid';
    }

    private function minorUnitAmount(float $amount, string $currency): int
    {
        return (int) round($amount * ($currency === 'JOD' ? 1000 : 100));
    }

    public function completePaidSession(array $session, ?int $completedAt = null): void
    {
        if (! in_array($session['mode'] ?? null, ['payment', 'subscription'], true) || ($session['payment_status'] ?? null) !== 'paid') {
            return;
        }
        if (! is_string($session['id'] ?? null) || $session['id'] === '') {
            return;
        }

        DB::transaction(function () use ($session, $completedAt): void {
            $payment = Payment::query()->where('checkout_session_id', $session['id'])->lockForUpdate()->first();
            $subscription = $payment?->subscription;
            if (! $payment || $payment->status !== 'pending' || ! $subscription || $subscription->status !== 'pending') {
                return;
            }

            $start = $completedAt ? Carbon::createFromTimestamp($completedAt, config('app.timezone')) : now();
            $end = $subscription->plan->interval === 'year'
                ? $start->copy()->addYearNoOverflow()
                : $start->copy()->addMonthNoOverflow();
            $payment->update([
                'status' => 'paid',
                'payment_intent_id' => is_string($session['payment_intent'] ?? null) ? $session['payment_intent'] : null,
                'paid_at' => $start,
            ]);
            $subscription->update([
                'status' => 'active', 'stripe_customer_id' => $session['customer'] ?? null,
                'stripe_subscription_id' => $session['subscription'] ?? null,
                'starts_at' => $start, 'ends_at' => $end,
            ]);
        });
    }
}
