<x-app-layout>
    <section class="citizen-page company-page">
        <div class="citizen-heading">
            <div><h1>متابعة المسارات</h1><p>احفظ طريقًا معتادًا وشوف البلاغات المنشورة والإغلاقات السارية ضمن {{ $distance }} متر منه.</p></div>
            <a class="text-link" href="{{ route('company.dashboard') }}">لوحة الشركة</a>
        </div>

        @if(session('success'))<p class="company-notice" role="status">{{ session('success') }}</p>@endif
        @if($errors->any())<p class="company-notice" role="alert">تعذّر حفظ التغيير. أدخل اسمًا صالحًا وارسم مسارًا من نقطتين مختلفتين على الأقل داخل الأردن.</p>@endif

        @if($routes->total() || $search !== '')
            <section class="citizen-card atlas-saved-routes" id="saved-routes">
            <form class="citizen-card company-filters" method="GET" action="{{ route('company.routes') }}">
                <label>ابحث في المسارات المحفوظة
                    <input type="search" name="search" value="{{ $search }}" maxlength="120">
                </label>
                <button class="button button-small" type="submit">بحث</button>
                @if($search !== '')<a class="text-link" href="{{ route('company.routes') }}">مسح البحث</a>@endif
            </form>
            <nav class="atlas-map-controls" aria-label="المسارات المحفوظة">
                @forelse($routes as $companyRoute)
                    <a class="button button-small atlas-secondary" href="{{ request()->fullUrlWithQuery(['route' => $companyRoute->id]) }}#company-route-map" @if($companyRoute->is($selected)) aria-current="page" @endif>{{ $companyRoute->name }}</a>
                @empty
                    <p class="empty-state">لا توجد مسارات مطابقة.</p>
                @endforelse
            </nav>
            <x-atlas-pagination :pages="$routes" anchor="saved-routes" />
            </section>
        @endif
        <div id="company-route-map" class="leaflet-map" aria-label="خريطة مسارات الشركة"></div>
        <x-rainfall-controls />

        <details class="citizen-card route-editor" @if(!$selected || $errors->has('points') || $errors->has('points_json') || $errors->has('name')) open @endif>
            <summary>رسم مسار جديد</summary>
            <p>اضغط نقاط الطريق بالترتيب على الخريطة أو أضف إحداثيات كل نقطة يدويًا. الخط الفيروزي يمثّل المسار الجديد.</p>
            <form method="POST" action="{{ route('company.routes.store') }}" class="company-form" id="company-route-form">
                @csrf
                <div class="form-grid">
                    <label class="form-field"><span>اسم المسار</span><input name="name" required maxlength="120" value="{{ old('name') }}" placeholder="مثال: مستودع سحاب إلى فرع ماركا"></label>
                    <label class="form-field"><span>خط عرض النقطة</span><input type="number" step="any" min="29" max="33.5" id="route-lat"></label>
                    <label class="form-field"><span>خط طول النقطة</span><input type="number" step="any" min="34.8" max="39.4" id="route-lng"></label>
                </div>
                <input type="hidden" name="points_json" id="route-points" value="{{ old('points_json') }}">
                <p id="route-points-status" role="status"></p>
                <div class="route-actions">
                    <button type="button" class="text-link" id="route-add-point">أضف النقطة</button>
                    <button type="button" class="text-link" id="route-undo">تراجع عن آخر نقطة</button>
                    <button type="submit" class="button button-small" id="route-save" disabled>حفظ المسار</button>
                </div>
            </form>
        </details>

        @if($selected)
            <div class="citizen-card route-editor">
                <h2>{{ $selected->name }}</h2>
                <p>راجع موقع الخطر على الخريطة لتعرف إن كان على الطريق الذي تسلكه.</p>
                <div class="route-actions">
                    <form method="POST" action="{{ route('company.routes.notifications', $selected) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="enabled" value="{{ $selected->notify_since ? 0 : 1 }}">
                        <button class="button button-small" type="submit">{{ $selected->notify_since ? 'إيقاف إشعارات البريد' : 'تفعيل إشعارات البريد' }}</button>
                    </form>
                    <form method="POST" action="{{ route('company.routes.destroy', $selected) }}" onsubmit="return confirm('حذف المسار؟')">
                        @csrf @method('DELETE')
                        <button class="text-link" type="submit">حذف المسار</button>
                    </form>
                </div>
                <p>عند تفعيلها، تصل إشعارات الإغلاقات الجديدة والبلاغات عالية الخطورة أو الحرجة إلى بريد حساب الشركة.</p>
            </div>

            <h2 class="company-section-title">المخاطر القريبة من المسار</h2>
            <div class="company-list">
                @forelse($matches as $match)
                    @php($hazard = $match['hazard'])
                    <article id="hazard-{{ $match['type'] }}-{{ $hazard->id }}">
                        <strong>{{ $hazard->title }}</strong>
                        <span>{{ $hazard->area_name }}</span>
                        <span>يبعد نحو {{ $match['distance_meters'] }} م عن المسار</span>
                        @if($match['type'] === 'report')
                            <a class="text-link" href="{{ route('reports.show', $hazard->public_id) }}">تفاصيل البلاغ</a>
                        @else
                            <span>إغلاق سارٍ</span><x-closure-source :closure="$hazard" />
                        @endif
                    </article>
                @empty
                    <div class="citizen-card empty-state">لا توجد بلاغات منشورة أو إغلاقات سارية قرب المسار حاليًا.</div>
                @endforelse
            </div>
        @endif
    </section>
    @vite('resources/js/company-routes.js')
    <script>
        window.majraRouteMap = {{ Illuminate\Support\Js::from([
            'points' => $selected?->points ?? [],
            'hazards' => $matches->map(fn ($match) => [
                'lat' => (float) $match['hazard']->latitude, 'lng' => (float) $match['hazard']->longitude,
                'title' => $match['hazard']->title, 'type' => $match['type'],
            ])->values(),
        ]) }};
    </script>
</x-app-layout>
