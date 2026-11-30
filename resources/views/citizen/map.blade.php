<x-app-layout>
    <section class="citizen-page atlas-citizen-map">
        <div class="citizen-heading">
            <div><span class="eyebrow"><span class="live-dot"></span> رصد مَجرى</span><h1>خريطة المخاطر</h1><p>بلاغات موثّقة وإغلاقات وتنبيهات في مكان واحد. موقعك لا يُتابع في الخلفية.</p></div>
            <a class="button" href="{{ route('reports.create') }}">＋ أرسل بلاغاً</a>
        </div>
        @if ($area !== '')
            <p>عرض السجلات في {{ $area }} · <a class="text-link" href="{{ route('map') }}">عرض كل المناطق</a></p>
        @endif
        <div class="map-legend" aria-label="مفتاح الخريطة">
            <span><i class="legend-dot danger"></i> خطر مرتفع</span><span><i class="legend-dot caution"></i> تنبيه</span><span><i class="legend-dot closure"></i> إغلاق طريق</span><span class="map-count">{{ $reports->count() }} بلاغاً موثّقاً</span>
        </div>
        <div class="atlas-map-controls" aria-label="طبقات الخريطة">
            <button type="button" data-atlas-kind="report" aria-pressed="true">البلاغات</button>
            <button type="button" data-atlas-kind="closure" aria-pressed="true">إغلاقات الطرق</button>
            <a class="text-link" href="{{ route('feed') }}">كل البلاغات</a>
        </div>
        <div class="atlas-map-shell">
            <div id="majra-map" class="leaflet-map" role="region" aria-label="خريطة الأردن والبلاغات"></div>
            <aside class="citizen-card atlas-map-panel">
                <section data-map-detail aria-live="polite" hidden></section>
                <section id="current-alerts"><div class="card-heading"><span class="card-icon" aria-hidden="true">!</span><div><h2>{{ $showAlertHistory ? 'سجل التنبيهات' : 'التنبيهات الحالية' }}</h2><p>{{ $alerts->total() }} <span>{{ $showAlertHistory ? 'تنبيه منتهٍ' : 'تنبيه سارٍ' }}</span></p></div></div>
                <nav class="atlas-map-controls" aria-label="نوع التنبيهات">
                    <a class="text-link" href="{{ request()->fullUrlWithQuery(['alert_view' => 'current', 'alerts_page' => null]) }}#current-alerts" @if(!$showAlertHistory) aria-current="page" @endif>السارية</a>
                    <a class="text-link" href="{{ request()->fullUrlWithQuery(['alert_view' => 'history', 'alerts_page' => null]) }}#current-alerts" @if($showAlertHistory) aria-current="page" @endif>السجل</a>
                </nav>
                @forelse($alerts as $alert)
                    <article class="mini-alert" data-atlas-row><span class="severity-tag severity-{{ $alert->severity }}">{{ $alert->severity === 'critical' ? 'طارئ' : ($alert->severity === 'warning' ? 'تحذير' : 'معلومة') }}</span><div><strong>{{ $alert->title }}</strong><p>{{ $alert->message }}</p><small>{{ $alert->area_name ?: 'الأردن' }} · {{ $alert->source === 'demo' ? 'عرض تجريبي' : 'مَجرى' }}</small>
                        @if($alert->published_at)<small><time datetime="{{ $alert->published_at->toIso8601String() }}">{{ $alert->published_at->timezone('Asia/Amman')->format('d/m/Y H:i') }}</time></small>@endif
                    </div></article>
                @empty
                    <p class="empty-state">{{ $showAlertHistory ? 'لا توجد تنبيهات منتهية في السجل.' : 'لا توجد تنبيهات نشطة الآن.' }}</p>
                @endforelse
                <x-atlas-pagination :pages="$alerts" anchor="current-alerts" />
                </section>
                <section id="current-closures"><div class="card-heading"><span class="card-icon blue" aria-hidden="true">↗</span><div><h2>إغلاقات الطرق</h2><p>{{ $closures->total() }} <span>إغلاق ساري</span></p></div></div>
                @forelse($closures as $closure)
                    <article class="closure-row" data-atlas-row><strong>{{ $closure->title }}</strong><span>{{ $closure->area_name }}</span><small>{{ $closure->ends_at ? 'حتى '.$closure->ends_at->timezone('Asia/Amman')->format('H:i') : 'حتى إشعار آخر' }}</small><x-closure-source :closure="$closure" />
                        @if($closure->latitude !== null && $closure->longitude !== null)<button type="button" data-map-focus="{{ $closure->id }}" data-latitude="{{ $closure->latitude }}" data-longitude="{{ $closure->longitude }}" data-title="{{ $closure->title }}" data-area="{{ $closure->area_name }}" data-source="{{ $closure->source_name ?: 'مَجرى' }}" data-updated="{{ $closure->updated_at?->timezone('Asia/Amman')->format('d/m/Y H:i') }}">عرض على الخريطة</button>@endif
                    </article>
                @empty
                    <p class="empty-state">لا توجد إغلاقات مسجلة حالياً.</p>
                @endforelse
                <x-atlas-pagination :pages="$closures" anchor="current-closures" />
                </section>
            </aside>
        </div>
        <div class="map-data-strip"><article class="weather-card"><span class="weather-symbol">☂</span><div><small>طقس عمّان · <span id="weather-source">Open-Meteo</span></small><strong id="weather-main">جارٍ جلب آخر تحديث…</strong><span id="weather-extra">إذا تعذّر المصدر ستظهر آخر بيانات محفوظة.</span></div><button type="button" id="weather-refresh">تحديث</button></article><article class="hospital-card"><div><strong>مستشفيات قريبة</strong><small id="hospital-status" role="status" aria-live="polite">مواقع من OpenStreetMap. حالة التشغيل قد تتغيّر.</small><small id="hospital-source" hidden><a class="text-link" href="https://data.humdata.org/dataset/hotosm_jor_health_facilities" target="_blank" rel="noopener noreferrer">OpenStreetMap / HOT</a> · <time></time></small><small id="location-status" role="status" aria-live="polite"></small><a id="hospital-fallback" class="text-link" href="https://www.google.com/maps/search/?api=1&amp;query=hospitals" target="_blank" rel="noopener noreferrer" hidden>ابحث عن المستشفيات في خرائط Google</a></div><button type="button" class="button button-small" id="hospitals-load">اعرض حول مركز الخريطة</button></article></div>
    </section>

    @vite('resources/js/maps.js')
    <script type="module">
        const L = window.L;
        const majraReports = {{ Illuminate\Support\Js::from($reports->map(fn ($report) => ['lat' => (float) $report->latitude, 'lng' => (float) $report->longitude, 'title' => $report->title, 'area' => $report->area_name, 'risk' => $report->risk_level, 'source' => $report->source === 'demo' ? 'عرض تجريبي' : ($report->isAutomaticallyPublished() ? 'بلاغ مواطن · فحص آلي' : 'مَجرى'), 'updated' => $report->updated_at?->timezone('Asia/Amman')->format('d/m/Y H:i'), 'url' => route('reports.show', $report->public_id)])) }};
        const majraClosures = {{ Illuminate\Support\Js::from($mapClosures->map(fn ($closure) => ['id' => $closure->id, 'lat' => (float) $closure->latitude, 'lng' => (float) $closure->longitude, 'title' => $closure->title, 'area' => $closure->area_name, 'source' => $closure->source_name ?: 'مَجرى', 'updated' => $closure->updated_at?->timezone('Asia/Amman')->format('d/m/Y H:i')])) }};
        const { createJordanMap, alertCluster, withinJordan } = window.majraMaps;
        const map = createJordanMap('majra-map');
        const grouped = alertCluster(map);
        const detail = document.querySelector('[data-map-detail]');
        const closuresById = new Map();
        const marker = (entry, type) => {
            const kind = type === 'closure' ? 'closure' : (['high', 'critical'].includes(entry.risk) ? 'critical' : 'warning');
            const node = document.createElement('div');
            const title = document.createElement('strong'); title.textContent = entry.title; node.append(title);
            const area = document.createElement('div'); area.textContent = entry.area || 'الأردن'; node.append(area);
            const status = document.createElement('div'); status.textContent = type === 'closure' ? 'طريق مغلق' : 'بلاغ منشور'; node.append(status);
            const source = document.createElement('div'); source.textContent = entry.source; node.append(source);
            if (entry.updated) { const updated = document.createElement('small'); updated.textContent = 'آخر تحديث: ' + entry.updated; node.append(updated); }
            if (entry.url) { const link = document.createElement('a'); link.href = entry.url; link.textContent = 'تفاصيل البلاغ'; node.append(link); }
            const pin = L.marker([entry.lat, entry.lng], {
                title: entry.title,
                icon: L.divIcon({ className: 'atlas-pin atlas-pin-' + kind, html: type === 'closure' ? '×' : '!', iconSize: [30, 30] }),
            }).bindPopup(node);
            pin.on('popupopen', () => {
                detail.replaceChildren(node.cloneNode(true));
                detail.hidden = false;
                detail.dispatchEvent(new Event('majra:map-selection'));
            });
            return pin;
        };
        const mapped = (entry) => withinJordan(entry.lat, entry.lng);
        const layers = { report: majraReports.filter(mapped).map((entry) => marker(entry, 'report')), closure: majraClosures.filter(mapped).map((entry) => {
            const pin = marker(entry, 'closure');
            closuresById.set(String(entry.id), pin);
            return pin;
        }) };
        const layerButtons = [...document.querySelectorAll('[data-atlas-kind]')];
        const renderLayers = () => {
            grouped.clearLayers();
            detail.hidden = true;
            grouped.addLayers(layerButtons.filter((button) => button.getAttribute('aria-pressed') === 'true')
                .flatMap((button) => layers[button.dataset.atlasKind]));
        };
        layerButtons.forEach((button) => button.addEventListener('click', () => {
            button.setAttribute('aria-pressed', String(button.getAttribute('aria-pressed') !== 'true'));
            renderLayers();
        }));
        document.querySelectorAll('[data-map-focus]').forEach((button) => {
            const { mapFocus, latitude, longitude, title, area, source, updated } = button.dataset;
            if (!withinJordan(Number(latitude), Number(longitude))) {
                button.hidden = true;
                return;
            }
            button.addEventListener('click', () => {
                if (!closuresById.has(mapFocus)) {
                    const pin = marker({ lat: Number(latitude), lng: Number(longitude), title, area, source, updated }, 'closure');
                    closuresById.set(mapFocus, pin);
                    layers.closure.push(pin);
                }
                const closureToggle = layerButtons.find((item) => item.dataset.atlasKind === 'closure');
                const pin = closuresById.get(mapFocus);
                if (closureToggle.getAttribute('aria-pressed') !== 'true' || !grouped.hasLayer(pin)) {
                    closureToggle.setAttribute('aria-pressed', 'true');
                    renderLayers();
                }
                grouped.zoomToShowLayer(pin, () => pin.openPopup());
                map.getContainer().scrollIntoView({ block: 'nearest' });
            });
        });
        renderLayers();
        const loadWeather = async () => {
            const main = document.getElementById('weather-main'); const extra = document.getElementById('weather-extra');
            try {
                const {data} = await window.axios.get('/api/weather', {params:{latitude:31.9539, longitude:35.9106}});
                const current = data.current || {};
                const updated = new Date(data.updated_at ?? '');
                const updatedLabel = Number.isNaN(updated.valueOf()) ? 'غير معروف'
                    : new Intl.DateTimeFormat(document.documentElement.lang, { timeZone: 'Asia/Amman', dateStyle: 'short', timeStyle: 'short' }).format(updated);
                main.textContent = `${data.condition} · ${current.temperature_2m ?? '—'}°`;
                extra.textContent = `احتمال هطول ${data.precipitation_probability ?? '—'}٪ · رطوبة ${current.relative_humidity_2m ?? '—'}٪ · آخر تحديث ${updatedLabel}${data.stale ? ' · بيانات محفوظة' : ''}`;
                document.getElementById('weather-source').textContent=data.source||'Open-Meteo';
            } catch { main.textContent='الطقس غير متاح حالياً'; extra.textContent='ستظهر آخر بيانات محفوظة عند توفرها.'; }
        };
        document.getElementById('weather-refresh').addEventListener('click',loadWeather); loadWeather();
        const hospitalMarkers = L.layerGroup().addTo(map);
        const hospitalIcon = L.divIcon({ className: 'hospital-pin', html: '+', iconSize: [24, 24] });
        const hospitalSource = document.getElementById('hospital-source');
        document.getElementById('hospitals-load').addEventListener('click',async(event)=>{
            const button=event.currentTarget; button.disabled=true; document.getElementById('hospital-status').textContent='جارٍ البحث حول مركز الخريطة…';
            const center=map.getCenter();
            try {
                document.getElementById('hospital-fallback').hidden = true;
                hospitalSource.hidden = true;
                hospitalMarkers.clearLayers();
                const {data}=await window.axios.get('/api/hospitals',{params:{latitude:center.lat,longitude:center.lng,radius_km:15}});
                const formatDistance = new Intl.NumberFormat(document.documentElement.lang, { style: 'unit', unit: 'kilometer', maximumFractionDigits: 1 });
                const places = data.data.filter((place) => withinJordan(Number(place.latitude), Number(place.longitude)));
                places.forEach((place) => {
                    const popup = document.createElement('div');
                    const name = document.createElement('strong');
                    name.textContent = place.name;
                    const distance = document.createElement('div');
                    distance.textContent = formatDistance.format(place.distance_km);
                    const availability = document.createElement('small');
                    availability.textContent = 'حالة التشغيل غير متحقّق منها';
                    popup.append(name, distance, availability);
                    L.marker([place.latitude, place.longitude], { icon: hospitalIcon, title: place.name })
                        .addTo(hospitalMarkers).bindPopup(popup);
                });
                const status = document.getElementById('hospital-status');
                status.textContent = places.length ? `المستشفيات المعروضة · ${places.length}` : 'ما في مستشفيات مسجّلة ضمن هذا النطاق. جرّب تحريك الخريطة.';
                document.getElementById('hospital-fallback').hidden = places.length > 0;
                const date = hospitalSource.querySelector('time');
                date.dateTime = data.updated_at;
                date.textContent = data.updated_at.slice(0, 10);
                hospitalSource.hidden = false;
            } catch {
                document.getElementById('hospital-status').textContent = 'تعذر جلب المستشفيات. راجع المصادر الرسمية عند الحاجة.';
                document.getElementById('hospital-fallback').hidden = false;
            }
            finally { button.disabled=false; }
        });
        if (navigator.geolocation) {
            const locate = document.createElement('button'); locate.type = 'button'; locate.className = 'map-locate'; locate.textContent = 'موقعي'; locate.setAttribute('aria-label', 'اعرض موقعي مرة واحدة');
            locate.addEventListener('click', () => {
                const status = document.getElementById('location-status');
                locate.disabled = true;
                locate.textContent = 'جارٍ تحديد الموقع…';
                status.textContent = 'انتظر لحظة حتى يحدد المتصفح موقعك.';
                navigator.geolocation.getCurrentPosition(({coords}) => {
                    locate.disabled = false;
                    locate.textContent = 'موقعي';
                    if (!withinJordan(coords.latitude, coords.longitude)) {
                        status.textContent = 'موقعك خارج نطاق خريطة الأردن. يمكنك متابعة الخريطة يدوياً.';
                        return;
                    }
                    map.setView([coords.latitude, coords.longitude], 13);
                    status.textContent = 'تم تحديد موقعك. اضغط «اعرض حول مركز الخريطة» لعرض المستشفيات القريبة.';
                }, (error) => {
                    locate.disabled = false;
                    locate.textContent = 'موقعي';
                    status.textContent = error.code === 1
                        ? 'المتصفح منع الوصول للموقع. اسمح به لهذا الموقع من إعدادات المتصفح ثم أعد المحاولة.'
                        : error.code === 3
                            ? 'انتهت مهلة تحديد الموقع. تأكد من تفعيل خدمات الموقع في الجهاز ثم أعد المحاولة.'
                            : 'تعذر الحصول على موقع الجهاز. تحقق من خدمات الموقع أو تابع باستخدام الخريطة يدويًا.';
                }, {enableHighAccuracy: false, maximumAge: 30000, timeout: 20000});
            });
            document.querySelector('#majra-map').append(locate);
        }
    </script>
</x-app-layout>
