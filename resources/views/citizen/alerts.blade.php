<x-app-layout>
    <section class="citizen-page">
        <div class="citizen-heading">
            <div><h1>التنبيهات</h1><p>{{ $alerts->total() }} {{ $showAlertHistory ? 'تنبيه منتهٍ' : 'تنبيه سارٍ' }}</p></div>
            <a class="text-link" href="{{ route('map', array_filter(['area' => $area])) }}">خريطة المخاطر ←</a>
        </div>
        @if($area !== '')
            <p>{{ $area }} · <a class="text-link" href="{{ route('alerts.index', ['alert_view' => $showAlertHistory ? 'history' : 'current']) }}">عرض كل المناطق</a></p>
        @endif
        <nav class="alert-tabs" aria-label="نوع التنبيهات">
            <a href="{{ route('alerts.index', array_filter(['area' => $area])) }}" @if(!$showAlertHistory) aria-current="page" @endif>السارية</a>
            <a href="{{ route('alerts.index', array_filter(['area' => $area, 'alert_view' => 'history'])) }}" @if($showAlertHistory) aria-current="page" @endif>السجل</a>
        </nav>
        <div class="alert-grid">
            @forelse($alerts as $alert)
                <article class="citizen-card">
                    <div class="alert-card-top">
                        <span class="severity-tag severity-{{ $alert->severity }}">{{ $alert->severity === 'critical' ? 'طارئ' : ($alert->severity === 'warning' ? 'تحذير' : 'معلومة') }}</span>
                        <small>{{ $alert->source === 'demo' ? 'عرض تجريبي' : 'مَجرى' }}</small>
                    </div>
                    <h2>{{ $alert->title }}</h2>
                    <p>{{ $alert->message }}</p>
                    <div class="alert-meta"><small>{{ $alert->area_name ?: 'الأردن' }}</small>
                        @if($alert->published_at)
                            <small><time dir="ltr" datetime="{{ $alert->published_at->toIso8601String() }}">{{ $alert->published_at->timezone('Asia/Amman')->format('d/m/Y H:i') }}</time></small>
                        @endif
                    </div>
                </article>
            @empty
                <p class="citizen-card empty-state">{{ $showAlertHistory ? 'لا توجد تنبيهات منتهية في السجل.' : 'لا توجد تنبيهات نشطة الآن.' }}</p>
            @endforelse
        </div>
        <x-atlas-pagination :pages="$alerts" />
    </section>
</x-app-layout>
