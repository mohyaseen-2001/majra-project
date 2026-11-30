<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Services\StripeCheckoutService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CheckoutController extends Controller
{
    public function success(Request $request, StripeCheckoutService $checkout): RedirectResponse|View
    {
        $sessionId = $request->query('session_id');
        $user = $request->user();
        if ($user?->hasRole('company') && is_string($sessionId) && preg_match('/\Acs_test_[a-zA-Z0-9_]{1,240}\z/', $sessionId)) {
            $payment = $user->company?->payments()
                ->where('provider', 'stripe')->where('checkout_session_id', $sessionId)->first();

            if ($payment && $checkout->confirmReturnedPayment($payment)) {
                return redirect()->route('company.subscription')->with('success', 'تم تأكيد الدفع وتفعيل الاشتراك.');
            }
        }

        return view('pages.payment-success');
    }

    public function start(Request $request, StripeCheckoutService $checkout): RedirectResponse
    {
        $data = $request->validate(['plan_id' => ['required', 'integer', 'exists:subscription_plans,id']]);
        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($data['plan_id']);
        $company = $request->user()->company()->firstOrCreate([], ['name' => $request->user()->name, 'status' => 'active']);
        try {
            return Cache::lock('company-checkout:'.$company->id, 45)->block(2, function () use ($checkout, $company, $plan) {
                if ($company->subscriptions()->current()->exists()) {
                    return redirect()->route('company.subscription')->with('info', 'يمكنك اختيار باقة جديدة بعد انتهاء اشتراكك الحالي.');
                }

                $pendingUrl = $checkout->pendingCheckoutUrl($company, $plan);
                // A Stripe confirmation may have activated the subscription during the lookup.
                if ($company->subscriptions()->current()->exists()) {
                    return redirect()->route('company.subscription')->with('info', 'يمكنك اختيار باقة جديدة بعد انتهاء اشتراكك الحالي.');
                }
                if ($pendingUrl) {
                    return redirect()->away($pendingUrl);
                }

                if ((float) $plan->price <= 0) {
                    $start = now();
                    $company->subscriptions()->create([
                        'subscription_plan_id' => $plan->id,
                        'status' => 'active',
                        'starts_at' => $start,
                        'ends_at' => $plan->interval === 'year' ? $start->copy()->addYearNoOverflow() : $start->copy()->addMonthNoOverflow(),
                    ]);

                    return redirect()->route('company.subscription')->with('success', 'تم تفعيل الباقة المجانية.');
                }

                return redirect()->away($checkout->start($company, $plan));
            });
        } catch (LockTimeoutException) {
            return redirect()->route('company.subscription')->with('info', 'هناك طلب دفع قيد الإعداد. حاول بعد قليل.');
        } catch (\RuntimeException $exception) {
            return redirect()->route('company.subscription')->with('error', $exception->getMessage());
        }
    }
}
