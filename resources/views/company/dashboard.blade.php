<x-app-layout>
    <section class="citizen-page company-page">
        <div class="citizen-heading"><div><span class="eyebrow atlas-identity"><x-jordan-flag /> غرفة متابعة المؤسسات</span><h1>أهلاً، {{ $company->name }}</h1><p>ملخص المخاطر والإغلاقات في مناطق العمل التي اخترتها.</p></div><a class="button" href="{{ route('company.areas') }}">إدارة المناطق</a></div>
        <div class="ops-stats"><div class="ops-stat"><span>مناطق المتابعة</span><strong>{{ $areaCount }}</strong></div><div class="ops-stat"><span>إغلاقات نشطة في مناطقك</span><strong>{{ $closureCount }}</strong></div><div class="ops-stat"><span>الباقة</span><strong>{{ $activeSubscription?->plan?->name ?? 'مجانية / غير مفعلة' }}</strong></div></div>
        @if(session('success') || session('error') || session('info'))<div class="company-notice">{{ session('success') ?? session('error') ?? session('info') }}</div>@endif
        @if($activeSubscription?->ends_at)
            <p class="company-notice">نهاية الاشتراك <time datetime="{{ $activeSubscription->ends_at->toIso8601String() }}">{{ $activeSubscription->ends_at->timezone('Asia/Amman')->format('Y-m-d H:i') }}</time></p>
        @endif
        @if($monitoring)
        <p><a class="button button-small" href="{{ route('company.routes') }}">متابعة المسارات</a></p>
        <section class="ops-panel">
            <h2>تنبيهات مناطق المتابعة</h2>
            <div class="company-list">
                @forelse($alerts as $alert)
                    <article><span class="severity-tag severity-{{ $alert->severity }}">{{ ['critical' => 'طارئ', 'warning' => 'تحذير'][$alert->severity] ?? 'معلومة' }}</span><strong>{{ $alert->title }}</strong><span>{{ $alert->area_name }} · {{ $alert->source === 'demo' ? 'عرض تجريبي' : 'مَجرى' }}</span><p>{{ $alert->message }}</p>@if($alert->published_at)<time datetime="{{ $alert->published_at->toIso8601String() }}">{{ $alert->published_at->timezone('Asia/Amman')->format('d/m/Y H:i') }}</time>@endif</article>
                @empty
                    <p>لا توجد تنبيهات نشطة في مناطق المتابعة.</p>
                @endforelse
            </div>
        </section>
        <section class="ops-panel"><div class="citizen-heading"><div><h2>أحدث البلاغات في مناطقك</h2><p>تظهر هنا البلاغات المعتمدة آلياً أو من فريق مَجرى.</p></div><a class="text-link" href="{{ route('company.reports') }}">كل التقارير ←</a></div>
            <div class="company-list">@forelse($reports as $report)<a href="{{ route('reports.show', $report->public_id) }}"><span class="risk-tag risk-{{ $report->risk_level }}">{{ $report->risk_level }}</span><strong>{{ $report->title }}</strong><span>{{ $report->area_name }}</span><time>{{ $report->created_at->diffForHumans() }}</time></a>@empty<p>اختر مناطق متابعة من صفحة المناطق لعرض البلاغات المرتبطة بها.</p>@endforelse</div>
        </section>
        @else
            <p class="company-notice">اختر اشتراكاً مدفوعاً لتفعيل متابعة المناطق والتنبيهات.</p>
        @endif
        <div class="company-shortcuts"><a class="citizen-card" href="{{ route('company.reports') }}"><span class="eyebrow">الرصد</span><h2>البلاغات والإغلاقات</h2><p>فلترة حسب مستوى الخطر والتاريخ.</p></a><a class="citizen-card" href="{{ route('company.subscription') }}"><span class="eyebrow">الخدمات</span><h2>الباقات والفوترة</h2><p>إدارة الاشتراك التجريبي وسجل الدفعات.</p></a></div>
        @if($hasOperations)
            <p><a class="button button-small" href="{{ route('company.operations') }}">سجل الإغلاقات والملخص التشغيلي</a></p>
        @endif
    </section>
</x-app-layout>
