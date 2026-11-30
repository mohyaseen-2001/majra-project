@extends('layouts.admin')
@section('title', 'غرفة العمليات')
@section('content')
<section class="admin-welcome">
    <div><span class="eyebrow atlas-identity"><x-jordan-flag /> مركز الرصد · الأردن</span><h1>غرفة العمليات</h1><p>تابع البلاغات والإغلاقات التي تحتاج إجراءً.</p></div>
    <div class="atlas-admin-quick">
        <a class="admin-button primary" href="{{ route('admin.section', ['section' => 'reports', 'status' => 'needs_review']) }}">راجع البلاغات</a>
        <a class="admin-button ghost" href="{{ route('admin.rainfall') }}">متابعة الهطول</a>
    </div>
</section>
<div class="atlas-admin-summary">
    <div class="admin-stat-grid atlas-priority-grid">
        @foreach([['بلاغات تنتظر المراجعة', $stats['pending'], 'reports', 'amber'], ['إغلاقات نشطة', $stats['closures'], 'road-closures', 'violet'], ['تنبيهات نشطة', $stats['alerts'], 'alerts', 'orange']] as [$label, $value, $target, $tone])
            <a class="admin-stat-card tone-{{ $tone }}" href="{{ route('admin.section', ['section' => $target] + ($target === 'reports' ? ['status' => 'needs_review'] : [])) }}"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong><small>عرض التفاصيل <b aria-hidden="true">←</b></small></a>
        @endforeach
    </div>
    <div class="admin-dashboard-grid atlas-admin-outlook">
        <section class="admin-panel">
            <div class="panel-header"><div><h2>خريطة العمليات</h2><p>البلاغات المعتمدة خلال آخر ٢٤ ساعة والإغلاقات السارية.</p></div><a href="{{ route('admin.rainfall') }}">متابعة الهطول ←</a></div>
            <div id="admin-atlas-map" class="atlas-admin-map" role="region" aria-label="خريطة العمليات في الأردن"></div>
        </section>
        <section class="admin-panel">
            <div class="panel-header"><div><h2>بحاجة إلى مراجعة</h2><p>الحالات الأعلى خطراً أولاً.</p></div><a href="{{ route('admin.section', ['section' => 'reports', 'status' => 'needs_review']) }}">كل الحالات ←</a></div>
            <div class="admin-recent-list">
                @forelse($reports as $report)
                    <a href="{{ route('admin.section', ['section' => 'reports', 'status' => 'needs_review', 'record' => $report->id]) }}" class="admin-recent-item">
                        <span class="recent-pulse risk-{{ $report->risk_level }}" aria-hidden="true"></span>
                        <span class="recent-copy"><strong>{{ $report->title }}</strong><small>{{ $report->area_name ?: 'منطقة غير محددة' }}</small></span>
                        <span class="admin-status">{{ ['critical' => 'حرج', 'high' => 'مرتفع', 'medium' => 'متوسط', 'low' => 'منخفض'][$report->risk_level] ?? 'غير محدد' }}</span>
                    </a>
                @empty
                    <p class="empty-state">لا توجد بلاغات تنتظر المراجعة.</p>
                @endforelse
            </div>
        </section>
    </div>
    <section class="admin-panel">
        <div class="panel-header"><div><h2>حركة البلاغات</h2><p>آخر ٧ أيام</p></div></div>
        <div class="chart-wrap"><canvas id="report-chart" aria-label="رسم البلاغات الأسبوعية"></canvas></div>
        <details class="atlas-chart-data"><summary>عرض الأعداد حسب اليوم</summary><ul>@foreach($trend as $item)<li><time>{{ $item->day }}</time> · {{ $item->total }}</li>@endforeach</ul></details>
    </section>
    <div class="admin-stat-grid atlas-priority-grid">
        @foreach([['بلاغات معتمدة', $stats['approved'], 'reports', 'cyan'], ['مواطنون مسجلون', $stats['citizens'], 'users', 'blue'], ['رسائل جديدة', $stats['contacts'], 'contacts', 'green']] as [$label, $value, $target, $tone])
            <a class="admin-stat-card tone-{{ $tone }}" href="{{ route('admin.section', ['section' => $target] + ($target === 'reports' ? ['status' => 'approved'] : [])) }}"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></a>
        @endforeach
    </div>
</div>
<section class="admin-panel service-panel"><div class="panel-header"><div><h2>حالة الخدمات</h2><p>حالة الاتصال والإعدادات المحلية</p></div></div><div class="service-grid">@foreach($services as [$name,$status,$tone])<div><i class="service-{{ $tone }}"></i><span>{{ $name }}<small>{{ $status }}</small></span></div>@endforeach</div></section>
@endsection
@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script><script>
const trendData = {{ Illuminate\Support\Js::from($trend->map(fn($item)=>['day'=>$item->day,'total'=>$item->total])) }};
const themeColor = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
if (window.Chart) new Chart(document.getElementById('report-chart'), {type:'line',data:{labels:trendData.map(item=>item.day),datasets:[{label:'البلاغات',data:trendData.map(item=>item.total),borderColor:themeColor('--theme-accent'),backgroundColor:'rgba(42,145,151,.13)',fill:true,tension:.35,pointRadius:4}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{ticks:{color:themeColor('--theme-muted')},grid:{color:themeColor('--atlas-line')}},y:{beginAtZero:true,ticks:{color:themeColor('--theme-muted'),precision:0},grid:{color:themeColor('--atlas-line')}}}}});
</script>
@vite('resources/js/maps.js')
<script type="module">
    const L = window.L;
    const map = window.majraMaps.createJordanMap('admin-atlas-map');
    const group = window.majraMaps.alertCluster(map);
    const points = {{ Illuminate\Support\Js::from($markers) }};
    group.addLayers(points.filter((point) => window.majraMaps.withinJordan(point.lat, point.lng)).map((point) => {
        const popup = document.createElement(point.url ? 'a' : 'span');
        popup.textContent = point.title;
        if (point.url) popup.href = point.url;
        return L.marker([point.lat, point.lng], { title: point.title, icon: L.divIcon({
            className: 'atlas-pin ' + (point.type === 'closure' ? 'atlas-pin-closure' : ''),
            html: point.type === 'closure' ? '×' : '!', iconSize: [30, 30],
        }) }).bindPopup(popup);
    }));
</script>
@endsection
