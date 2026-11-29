<x-app-layout>
    <section class="citizen-page company-page">
        <div class="citizen-heading"><div><span class="eyebrow">التقارير والإغلاقات</span><h1>مخاطر مناطقك</h1><p>يعرض النظام البلاغات العامة المعتمدة والإغلاقات المسجلة ضمن المناطق المحفوظة.</p></div><a class="text-link" href="{{ route('company.dashboard') }}">← لوحة الشركة</a></div>
        <form class="citizen-card company-filters" method="GET"><label>الخطر<select name="risk_level"><option value="">كل المستويات</option>@foreach(['low'=>'منخفض','medium'=>'متوسط','high'=>'مرتفع','critical'=>'حرج'] as $value=>$label)<option value="{{ $value }}" @selected(request('risk_level')===$value)>{{ $label }}</option>@endforeach</select></label><label>من تاريخ<input type="date" name="from" value="{{ request('from') }}"></label><label>إلى تاريخ<input type="date" name="to" value="{{ request('to') }}"></label><button class="button button-small">تطبيق</button></form>
        <h2 class="company-section-title">البلاغات</h2><div class="report-grid">@forelse($reports as $report)<article class="report-card"><div class="report-card-body"><div class="report-tags"><span class="risk-tag risk-{{ $report->risk_level }}">{{ $report->risk_level }}</span><span class="source-tag">{{ $report->area_name }}</span></div><h2><a href="{{ route('reports.show', $report->public_id) }}">{{ $report->title }}</a></h2><p>{{ Str::limit($report->description, 140) }}</p><div class="report-card-meta"><span>{{ $report->status === 'resolved' ? 'انتهى الخطر' : 'نشط' }}</span><time>{{ $report->created_at->format('Y-m-d H:i') }}</time></div></div></article>@empty<div class="citizen-card empty-state">لا توجد بلاغات لهذه الفلاتر. أضف منطقة عمل أولاً.</div>@endforelse</div><div class="pagination-wrap">{{ $reports->links() }}</div>
        <h2 class="company-section-title">إغلاقات الطرق السارية</h2>
        <div class="company-list">
            @forelse($closures as $closure)
                <article><strong>{{ $closure->title }}</strong><span>{{ $closure->area_name }}</span><time>{{ ($closure->starts_at ?? $closure->created_at)->format('Y-m-d') }}</time><x-closure-source :closure="$closure" /></article>
            @empty
                <div class="citizen-card empty-state">لا توجد إغلاقات سارية في مناطقك.</div>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $closures->links() }}</div>
        @if($hasOperations)
            <p><a class="button button-small" href="{{ route('company.operations') }}">سجل الإغلاقات والملخص التشغيلي</a></p>
        @endif
    </section>
</x-app-layout>
