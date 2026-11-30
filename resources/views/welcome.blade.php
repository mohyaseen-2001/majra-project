<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07111e">
    <meta name="description" content="مَجرى — منصة أردنية لرصد مخاطر السيول والطرق المتأثرة.">
    <title>مَجرى | اعرف الخطر قبل ما يصير بطريقك</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('layouts.appearance')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="majra-site atlas-home">
    <div class="site-noise" aria-hidden="true"></div>
    @include('layouts.public-header')

    <main>
        <section class="hero-section" aria-labelledby="hero-title">
            <div class="hero-copy">
                <div class="eyebrow atlas-identity"><x-jordan-flag /> منصة أردنية للإنذار المبكر</div>
                <h1 id="hero-title">اعرف الخطر<br><em>قبل ما يصير بطريقك</em></h1>
                <p class="hero-lede">صورة أوضح عن السيول وإغلاقات الطرق — تجمع البلاغات والتنبيهات في مكان واحد، لتوصل المعلومة للناس وقت ما تفرق.</p>
                <div class="hero-actions">
                    @if(auth()->guest() || auth()->user()->hasRole('citizen'))
                        <a class="button" href="{{ route('map') }}">خريطة التنبيهات <span aria-hidden="true">←</span></a>
                        <a class="button atlas-secondary" href="{{ route('reports.create') }}">بلّغ عن خطر</a>
                    @else
                        <a class="button" href="{{ route('dashboard') }}">لوحة المتابعة <span aria-hidden="true">←</span></a>
                        <a class="text-link" href="#how-it-works">اكتشف الفكرة <span aria-hidden="true">↓</span></a>
                    @endif
                </div>
                <div class="hero-note"><span class="note-icon" aria-hidden="true">⌖</span><span>ما بنتتبع موقعك بالخلفية.<br><b>موقعك إلك — بتشاركه بإذنك.</b></span></div>
            </div>

            <div class="radar-wrap" aria-label="تصور بصري لغرفة عمليات مَجرى">
                <div class="radar-glow"></div>
                <div class="radar-card">
                    <div class="radar-topline"><span class="panel-kicker">أطلس مَجرى</span><x-jordan-flag /></div>
                    <div class="map-scene" id="map-preview" data-atlas-motion>
                        <div class="contour contour-one"></div><div class="contour contour-two"></div><div class="contour contour-three"></div>
                        <img class="atlas-outline" src="{{ asset('images/jordan-atlas.svg') }}" width="546" height="540" alt="حدود الأردن">
                        <span class="map-caption">معاينة توضيحية</span>
                    </div>
                    <div class="radar-footer">
                        <div><span class="footer-label">حدود الخريطة</span><a class="text-link" href="https://www.geoboundaries.org/">geoBoundaries</a> · <a class="text-link" href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></div>
                    </div>
                </div>
                <div class="radar-coordinate">الأردن <span>خريطة عامة</span></div>
            </div>
        </section>

        <section class="atlas-live" aria-labelledby="atlas-live-title">
            <header class="card-heading">
                <div><h2 id="atlas-live-title">التنبيهات السارية</h2></div>
                @if(auth()->guest() || auth()->user()->hasRole('citizen'))
                    <a class="text-link" href="{{ route('map') }}#current-alerts">عرض الكل</a>
                @endif
            </header>
            <div class="atlas-live-grid">
                @if($activeAlerts === null)
                    <p class="empty-state">تعذّر جلب التنبيهات الآن. حدّث الصفحة للمحاولة مرة أخرى.</p>
                @else
                @forelse($activeAlerts as $alert)
                    <article class="citizen-card atlas-alert">
                        <span class="severity-tag severity-{{ $alert->severity }}">{{ ['critical' => 'طارئ', 'warning' => 'تحذير'][$alert->severity] ?? 'معلومة' }}</span>
                        <h3>{{ $alert->title }}</h3>
                        <p>{{ $alert->area_name ?: 'الأردن' }} · {{ $alert->source === 'demo' ? 'عرض تجريبي' : 'مَجرى' }}</p>
                        @if($alert->published_at)<time datetime="{{ $alert->published_at->toIso8601String() }}">{{ $alert->published_at->timezone('Asia/Amman')->format('d/m/Y H:i') }}</time>@endif
                    </article>
                @empty
                    <p class="empty-state">لا توجد تنبيهات منشورة وسارية الآن.</p>
                @endforelse
                @endif
            </div>
        </section>
        <section class="mission-strip" id="how-it-works">
            <div class="strip-label"><span>01</span><div><small>الفكرة</small><strong>من المعلومة إلى قرار أوضح</strong></div></div>
            <p>بلاغات المواطنين، فحص الصورة بالذكاء الاصطناعي، ومراجعة بشرية — ضمن مسار واحد يوضح مصدر كل معلومة.</p>
            <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" aria-label="مَجرى">←</a>
        </section>

        <section class="roles-section" id="for-who">
            <div class="section-heading"><div><span class="eyebrow">منظومة واحدة، أدوار واضحة</span><h2>كل طرف يضيف <em>صورة أوضح</em></h2></div><span class="section-index">02 / 04</span></div>
            <div class="role-grid">
                <article class="role-card role-citizen"><span class="role-number">01 / المواطن</span><span class="role-icon" aria-hidden="true">⌖</span><h3>بلّغ. تابع. خليك بأمان.</h3><p>شارك موقع الخطر وصورته، تابع حالة بلاغك، واطّلع على دليل السلامة.</p><span class="role-line"></span></article>
                <article class="role-card role-ai"><span class="role-number">02 / التحقق</span><span class="role-icon" aria-hidden="true">◉</span><h3>تحقق يساعد المراجعة</h3><p>يحلّل مَجرى الصورة وينشر البلاغات الواضحة، ويُحيل الحالات الملتبسة إلى فريق المراجعة.</p><span class="role-line"></span></article>
                <article class="role-card role-ops"><span class="role-number">03 / العمليات</span><span class="role-icon" aria-hidden="true">⌘</span><h3>معلومة موثّقة، قرار أسرع</h3><p>الأدمن يراجع البلاغات ويدير التنبيهات وإغلاقات الطرق من لوحة واحدة.</p><span class="role-line"></span></article>
                <article class="role-card role-company"><span class="role-number">04 / الشركات</span><span class="role-icon" aria-hidden="true">▤</span><h3>راقب مناطق عملك</h3><p>مساحات متابعة وتقارير مخاطر تساعد فرق التشغيل على الاستعداد.</p><span class="role-line"></span></article>
            </div>
        </section>
    </main>

    <footer class="site-footer"><a class="brand" href="{{ route('home') }}">@include('layouts.brand-mark')<span>مَجرى<small>Orange Coding Academy · مشروع تخرج</small></span></a><span>المعلومة الموثوقة تصنع فرقاً.</span><span>الأردن · <span id="year">{{ date('Y') }}</span></span></footer>
</body>
</html>
