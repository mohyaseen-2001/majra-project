<x-app-layout>
    <section class="citizen-page company-page">
        <div class="citizen-heading"><div><span class="eyebrow">الباقات والفوترة</span><h1>اشتراك الشركة</h1><p>الدفع تجريبي وما رح ينخصم منك مبلغ حقيقي. تتفعّل الباقة تلقائيًا بعد تأكيد الدفع.</p></div><a class="text-link" href="{{ route('company.dashboard') }}">← لوحة الشركة</a></div>
        @if(session('error') || session('info'))<div class="company-notice">{{ session('error') ?? session('info') }}</div>@endif
        @if($subscription)<section class="citizen-card current-plan"><span class="eyebrow">آخر اشتراك</span><h2>{{ $subscription->plan->name }}</h2><p>الحالة: {{ ['active'=>'نشط','pending'=>'بانتظار الدفع','failed'=>'تعذر الدفع','cancelled'=>'ملغي','expired'=>'منتهي'][$subscription->ends_at?->isPast() && $subscription->status === 'active' ? 'expired' : $subscription->status] ?? $subscription->status }}</p>
            @if($subscription->starts_at)<p>بداية الاشتراك <time datetime="{{ $subscription->starts_at->toIso8601String() }}">{{ $subscription->starts_at->timezone('Asia/Amman')->format('Y-m-d H:i') }}</time></p>@endif
            @if($subscription->ends_at)<p>نهاية الاشتراك <time datetime="{{ $subscription->ends_at->toIso8601String() }}">{{ $subscription->ends_at->timezone('Asia/Amman')->format('Y-m-d H:i') }}</time></p>@endif
        </section>@endif
        @if($activeSubscription)<p class="company-notice">يمكنك اختيار باقة جديدة بعد انتهاء اشتراكك الحالي.</p>@endif
        <div class="plan-grid">
            @foreach($plans as $plan)
                <article class="citizen-card plan-card">
                    <span class="eyebrow">{{ (float) $plan->price === 0.0 ? 'مجاني' : ($stripeReady ? 'دفع تجريبي' : 'الدفع غير متاح حاليًا') }}</span>
                    <h2>{{ $plan->name }}</h2>
                    <div class="plan-price">{{ number_format((float) $plan->price, 2) }} <small>{{ $plan->currency }} / {{ $plan->interval === 'year' ? 'سنة' : 'شهر' }}</small></div>
                    <ul>@foreach(($plan->features ?? []) as $feature)<li>{{ $feature }}</li>@endforeach</ul>
                    @include('company.plan-details')
                    @if($activeSubscription && $activeSubscription->subscription_plan_id === $plan->id)
                        <span class="source-tag">باقتك الحالية</span>
                    @elseif((float) $plan->price === 0.0)
                        <span class="source-tag">المزايا العامة متاحة</span>
                    @elseif($activeSubscription)
                        <span class="source-tag">متاحة بعد انتهاء اشتراكك</span>
                    @else
                        <form method="POST" action="{{ route('company.checkout') }}">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <button class="button button-small" @disabled(!$stripeReady)>{{ $stripeReady ? 'المتابعة للدفع التجريبي' : 'الدفع غير متاح حاليًا' }}</button>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>
        <h2 class="company-section-title" id="company-payments">سجل الدفعات</h2><div class="company-list">@forelse($payments as $payment)<article><strong>{{ number_format((float)$payment->amount, 2) }} {{ $payment->currency }}</strong><span>{{ $payment->status === 'paid' ? 'مدفوع' : ($payment->status === 'failed' ? 'فشل' : 'بانتظار الدفع') }}</span><time>{{ $payment->created_at->format('Y-m-d H:i') }}</time></article>@empty<div class="citizen-card empty-state">لا توجد دفعات بعد.</div>@endforelse</div>
        <x-atlas-pagination :pages="$payments" anchor="company-payments" />
    </section>
</x-app-layout>
